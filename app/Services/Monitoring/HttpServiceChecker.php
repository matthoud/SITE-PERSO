<?php

namespace App\Services\Monitoring;

use App\Enums\MonitoringType;
use App\Enums\ServiceStatus;
use App\Models\Service;
use App\Models\ServiceCheck;
use App\Models\ServiceDailyStat;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Vérification HTTP intégrée au portail (services en surveillance « http »).
 *
 * - Requête GET côté serveur, délai court, redirections suivies (3 au plus).
 * - Réponse 2xx ou 3xx : opérationnel ; au-delà du seuil de lenteur : dégradé.
 * - Erreur ou autre code : un second essai, puis indisponible.
 * - L'adresse vérifiée (souvent interne) reste en base et dans l'admin :
 *   seuls le statut et le temps de réponse sont publiés.
 */
class HttpServiceChecker
{
    public function check(Service $service): ServiceCheck
    {
        [$status, $responseMs] = $this->probe((string) $service->getAttribute('check_url'));

        if ($status === ServiceStatus::Down) {
            // Un seul échec réseau ne suffit pas à déclarer une panne.
            [$status, $responseMs] = $this->probe((string) $service->getAttribute('check_url'));
        }

        return DB::transaction(function () use ($service, $status, $responseMs): ServiceCheck {
            $check = $service->checks()->create([
                'status' => $status,
                'response_ms' => $responseMs,
                'checked_at' => now(),
            ]);

            $service->forceFill([
                'current_status' => $status,
                'last_response_ms' => $responseMs,
                'last_checked_at' => $check->checked_at,
            ])->save();

            $this->aggregateDay($service, $check->checked_at->toDateString());

            return $check;
        });
    }

    /**
     * Vérifie tous les services en surveillance HTTP.
     *
     * @return array<int, ServiceStatus> statut obtenu par identifiant de service
     */
    public function checkAll(): array
    {
        $results = [];

        Service::query()
            ->where('monitoring', MonitoringType::Http->value)
            ->whereNotNull('check_url')
            ->each(function (Service $service) use (&$results): void {
                $results[$service->id] = $this->check($service)->status;
            });

        return $results;
    }

    /**
     * Recalcule la statistique du jour à partir des mesures brutes.
     * Une maintenance déclarée n'est pas comptée comme une panne.
     */
    public function aggregateDay(Service $service, string $date): void
    {
        $checks = $service->checks()->whereDate('checked_at', $date)->get(['status', 'response_ms']);
        $counted = $checks->reject(fn (ServiceCheck $c): bool => $c->status === ServiceStatus::Maintenance);

        if ($counted->isEmpty()) {
            return;
        }

        $up = $counted->filter(fn (ServiceCheck $c): bool => in_array($c->status, [ServiceStatus::Operational, ServiceStatus::Degraded], true))->count();
        $times = $counted->pluck('response_ms')->filter(fn (mixed $ms): bool => $ms !== null);

        ServiceDailyStat::query()->updateOrCreate(
            ['service_id' => $service->id, 'date' => $date],
            [
                'uptime_percent' => round($up / $counted->count() * 100, 2),
                'avg_response_ms' => $times->isEmpty() ? null : (int) round((float) $times->avg()),
                'checks_count' => $counted->count(),
            ],
        );
    }

    /**
     * @return array{0: ServiceStatus, 1: int|null}
     */
    private function probe(string $url): array
    {
        $timeout = (int) config('portal.monitoring.timeout_seconds');
        $started = hrtime(true);

        try {
            /** @var Response $response */
            $response = Http::withUserAgent('PortailMonitor/1.0')
                ->connectTimeout($timeout)
                ->timeout($timeout)
                ->withOptions(['allow_redirects' => ['max' => 3]])
                ->get($url);
        } catch (ConnectionException) {
            return [ServiceStatus::Down, null];
        } catch (Throwable) {
            return [ServiceStatus::Down, null];
        }

        $ms = (int) round((hrtime(true) - $started) / 1_000_000);

        if ($response->status() >= 400) {
            return [ServiceStatus::Down, $ms];
        }

        return [$ms > (int) config('portal.monitoring.slow_ms') ? ServiceStatus::Degraded : ServiceStatus::Operational, $ms];
    }
}
