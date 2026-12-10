<?php

namespace Tests\Feature\Portal;

use App\Enums\MonitoringType;
use App\Enums\ServiceStatus;
use App\Models\Service;
use App\Support\DemoData;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function service(string $name, array $attributes = []): Service
    {
        return Service::query()->create([
            'name' => $name,
            'monitoring' => MonitoringType::Http,
            'check_url' => 'http://10.0.0.12:8080/health',
            'kuma_monitor_id' => 7,
            'current_status' => ServiceStatus::Operational,
            'last_response_ms' => 120,
            'last_checked_at' => now()->subMinute(),
            'is_public' => true,
            ...$attributes,
        ]);
    }

    public function test_the_list_shows_public_services_without_internal_details(): void
    {
        $this->service('Application', ['public_url' => 'https://app.exemple.test']);
        $this->service('Caché', ['is_public' => false]);

        $response = $this->get('/services')->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->component('services/index')
            ->where('seo.title', 'Services')
            ->where('overall.value', 'operational')
            ->has('groups', 1)
            ->has('groups.0.services', 1)
            ->where('groups.0.services.0.name', 'Application')
            ->where('groups.0.services.0.public_url', 'https://app.exemple.test')
            ->where('groups.0.services.0.monitoring', 'auto')
            ->where('groups.0.services.0.response_ms', 120)
            ->where('groups.0.services.0.days', [])
            ->where('groups.0.services.0.href', '/services/application'));

        // Ni l'adresse de sonde, ni l'identifiant Kuma, ni le service masqué ne sortent du serveur.
        $html = $response->getContent();
        $this->assertStringNotContainsString('10.0.0.12', (string) $html);
        $this->assertStringNotContainsString('check_url', (string) $html);
        $this->assertStringNotContainsString('kuma_monitor_id', (string) $html);
        $this->assertStringNotContainsString('Caché', (string) $html);
    }

    public function test_a_hidden_or_deleted_service_page_is_not_found(): void
    {
        $this->service('Caché', ['is_public' => false]);
        $this->service('Supprimé')->delete();

        $this->get('/services/cache')->assertNotFound();
        $this->get('/services/supprime')->assertNotFound();
    }

    public function test_manual_status_and_maintenance_take_precedence(): void
    {
        $this->service('Manuel', ['monitoring' => MonitoringType::None, 'manual_status' => ServiceStatus::Degraded]);
        $this->service('Maintenance', ['manual_status' => ServiceStatus::Maintenance]);

        $this->get('/services')->assertInertia(fn (Assert $page) => $page
            ->where('overall.value', 'degraded')
            ->where('groups.0.services.0.status.value', 'degraded')
            ->where('groups.0.services.0.monitoring', 'manual')
            // Un statut manuel n'affiche ni temps de réponse ni date de vérification.
            ->where('groups.0.services.0.response_ms', null)
            ->where('groups.0.services.0.last_checked_at', null)
            ->where('groups.0.services.1.status.value', 'maintenance'));
    }

    public function test_the_detail_page_computes_uptime_and_lists_public_incidents(): void
    {
        $service = $this->service('Application');
        $service->dailyStats()->create(['date' => today(), 'uptime_percent' => 100, 'avg_response_ms' => 100, 'checks_count' => 300]);
        $service->dailyStats()->create(['date' => today()->subDays(40), 'uptime_percent' => 90, 'avg_response_ms' => 200, 'checks_count' => 100]);
        $service->dailyStats()->create(['date' => today()->subDays(200), 'uptime_percent' => 0, 'checks_count' => 100]);
        $service->incidents()->create(['status' => ServiceStatus::Down, 'title' => 'Coupure', 'started_at' => now()->subDays(2), 'ended_at' => now()->subDays(2)->addHour()]);
        $service->incidents()->create(['status' => ServiceStatus::Down, 'title' => 'Interne', 'started_at' => now()->subDay(), 'is_public' => false]);
        $service->incidents()->create(['status' => ServiceStatus::Down, 'title' => 'Ancien', 'started_at' => now()->subDays(120), 'ended_at' => now()->subDays(119)]);

        $this->get('/services/application')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('services/show')
                ->where('service.uptime.days_30', 100)
                // Moyenne pondérée par le nombre de mesures : (100 × 300 + 90 × 100) / 400.
                ->where('service.uptime.days_90', 97.5)
                ->where('service.avg_response_ms', 150)
                ->has('service.days', 90)
                ->where('service.days.89.uptime', 100)
                ->where('service.days.0.uptime', null)
                ->has('incidents', 1)
                ->where('incidents.0.title', 'Coupure'));
    }

    public function test_demo_services_show_ongoing_incidents_and_home_links(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        DemoData::install();

        $this->get('/services')->assertInertia(fn (Assert $page) => $page
            ->where('overall.value', 'degraded')
            ->has('groups', 2)
            ->has('incidents', 2)
            ->where('incidents.0.ended_at', null));

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('blocks', fn ($blocks): bool => collect($blocks)->firstWhere('type', 'services_status')['data']['items'][0]['href'] === '/services/demo-application-web'));

        $this->artisan('portal:demo', ['--remove' => true])->assertSuccessful();
        $this->assertDatabaseCount('service_daily_stats', 0);
        $this->assertDatabaseCount('service_incidents', 0);
    }
}
