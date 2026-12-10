<?php

namespace App\Http\Controllers\Services;

use App\Enums\MonitoringType;
use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceDailyStat;
use App\Models\ServiceIncident;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Vitrine publique des services et de leur disponibilité.
 *
 * Seuls les champs publics sortent d'ici : l'URL de vérification et
 * l'identifiant de moniteur Uptime Kuma restent côté serveur.
 */
class ServiceController extends Controller
{
    /** Nombre de jours de la frise de disponibilité. */
    private const DAYS = 90;

    public function index(): Response
    {
        $services = Service::query()->where('is_public', true)
            ->with(['category:id,name', 'dailyStats' => fn ($q) => $q->where('date', '>=', $this->since())])
            ->ordered()
            ->get();

        $incidents = $this->incidents($services->modelKeys())
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>=', now()->subDays(14)))
            ->get();

        $summaries = $services->map(fn (Service $s): array => $this->summary($s));

        return Inertia::render('services/index', [
            'seo' => [
                'title' => 'Services',
                'description' => 'Les services hébergés sur mon infrastructure et leur état.',
            ],
            'overall' => $this->overall($services->map(fn (Service $s): string => $s->displayStatus()->value)->values()->all()),
            'groups' => $summaries->groupBy(fn (array $s): string => $s['category'] ?? '')
                ->map(fn ($items, string $name): array => ['name' => $name === '' ? null : $name, 'services' => $items->values()->all()])
                ->values()->all(),
            'incidents' => $incidents->map(fn (ServiceIncident $i): array => $this->incident($i, $services->find($i->service_id)))->values()->all(),
        ]);
    }

    public function show(Service $service): Response
    {
        abort_unless($service->is_public, 404);

        $service->load(['category:id,name', 'dailyStats' => fn ($q) => $q->where('date', '>=', $this->since())]);
        $incidents = $this->incidents([$service->id])->where('started_at', '>=', now()->subDays(self::DAYS))->get();

        return Inertia::render('services/show', [
            'seo' => [
                'title' => $service->name.' · Services',
                'description' => $service->description ?? "État et disponibilité du service {$service->name}.",
            ],
            'service' => [
                ...$this->summary($service),
                'uptime' => [
                    'days_30' => $this->uptime($service->dailyStats, 30),
                    'days_90' => $this->uptime($service->dailyStats, self::DAYS),
                ],
                'avg_response_ms' => $this->averageResponse($service->dailyStats),
            ],
            'incidents' => $incidents->map(fn (ServiceIncident $i): array => $this->incident($i, $service))->values()->all(),
        ]);
    }

    private function since(): CarbonImmutable
    {
        return CarbonImmutable::today()->subDays(self::DAYS - 1);
    }

    /**
     * @param  list<int>|array<int, int>  $serviceIds
     * @return Builder<ServiceIncident>
     */
    private function incidents(array $serviceIds)
    {
        return ServiceIncident::query()
            ->whereIn('service_id', $serviceIds)
            ->where('is_public', true)
            ->orderByRaw('ended_at is not null')
            ->orderByDesc('started_at');
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Service $service): array
    {
        $status = $service->displayStatus();
        $measured = $service->monitoring !== MonitoringType::None;

        return [
            'id' => $service->id,
            'name' => $service->name,
            'slug' => $service->slug,
            'description' => $service->description,
            'category' => $service->category?->name,
            'public_url' => $service->public_url,
            'status' => ['value' => $status->value, 'label' => $status->label()],
            // « Statut manuel » ou « Vérifié automatiquement » : jamais le détail technique de la sonde.
            'monitoring' => $measured ? 'auto' : 'manual',
            'last_checked_at' => $measured ? $service->last_checked_at?->toIso8601String() : null,
            'response_ms' => $measured && in_array($status, [ServiceStatus::Operational, ServiceStatus::Degraded], true) ? $service->last_response_ms : null,
            'uptime_90' => $this->uptime($service->dailyStats, self::DAYS),
            'days' => $this->days($service->dailyStats),
            'href' => route('services.show', $service, absolute: false),
        ];
    }

    /**
     * Frise des 90 derniers jours ; un jour sans mesure vaut null.
     *
     * @param  Collection<int, ServiceDailyStat>  $stats
     * @return list<array{date: string, uptime: float|null}>
     */
    private function days(Collection $stats): array
    {
        if ($stats->isEmpty()) {
            return [];
        }

        $byDate = $stats->keyBy(fn (ServiceDailyStat $s): string => $s->date->toDateString());
        $days = [];

        for ($day = $this->since(); $day->lte(CarbonImmutable::today()); $day = $day->addDay()) {
            $stat = $byDate->get($day->toDateString());
            $days[] = ['date' => $day->toDateString(), 'uptime' => $stat === null ? null : (float) $stat->uptime_percent];
        }

        return $days;
    }

    /**
     * Disponibilité moyenne pondérée par le nombre de mesures, sur les N derniers jours.
     *
     * @param  Collection<int, ServiceDailyStat>  $stats
     */
    private function uptime(Collection $stats, int $days): ?float
    {
        $from = CarbonImmutable::today()->subDays($days - 1);
        $recent = $stats->filter(fn (ServiceDailyStat $s): bool => $s->date->gte($from));
        $weight = $recent->sum('checks_count');

        if ($recent->isEmpty()) {
            return null;
        }

        $total = $weight > 0
            ? $recent->sum(fn (ServiceDailyStat $s): float => (float) $s->uptime_percent * $s->checks_count) / $weight
            : $recent->avg(fn (ServiceDailyStat $s): float => (float) $s->uptime_percent);

        return round((float) $total, 2);
    }

    /**
     * @param  Collection<int, ServiceDailyStat>  $stats
     */
    private function averageResponse(Collection $stats): ?int
    {
        $values = $stats->pluck('avg_response_ms')->filter(fn ($v): bool => $v !== null);

        return $values->isEmpty() ? null : (int) round((float) $values->avg());
    }

    /**
     * @param  array<int, string>  $statuses
     * @return array{value: string, label: string}
     */
    private function overall(array $statuses): array
    {
        return match (true) {
            $statuses === [] => ['value' => 'none', 'label' => 'Aucun service publié'],
            in_array('down', $statuses, true) => ['value' => 'down', 'label' => 'Un ou plusieurs services sont indisponibles'],
            in_array('degraded', $statuses, true) => ['value' => 'degraded', 'label' => 'Certains services sont perturbés'],
            in_array('maintenance', $statuses, true) => ['value' => 'maintenance', 'label' => 'Maintenance en cours'],
            array_unique($statuses) === ['operational'] => ['value' => 'operational', 'label' => 'Tous les services sont opérationnels'],
            default => ['value' => 'unknown', 'label' => 'État partiellement connu'],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function incident(ServiceIncident $incident, ?Service $service): array
    {
        return [
            'id' => $incident->id,
            'title' => $incident->title,
            'note' => $incident->note,
            'status' => ['value' => $incident->status->value, 'label' => $incident->status->label()],
            'started_at' => $incident->started_at->toIso8601String(),
            'ended_at' => $incident->ended_at?->toIso8601String(),
            'service' => $service === null ? null : ['name' => $service->name, 'href' => route('services.show', $service, absolute: false)],
        ];
    }
}
