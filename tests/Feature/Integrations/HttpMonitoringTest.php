<?php

namespace Tests\Feature\Integrations;

use App\Enums\MonitoringType;
use App\Enums\ServiceStatus;
use App\Models\Service;
use App\Models\ServiceCheck;
use App\Models\ServiceDailyStat;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private function service(MonitoringType $monitoring = MonitoringType::Http, string $url = 'http://10.0.0.12:8080/status'): Service
    {
        return Service::query()->create([
            'name' => 'Nextcloud',
            'monitoring' => $monitoring,
            'check_url' => $monitoring === MonitoringType::Http ? $url : null,
            'is_public' => true,
        ]);
    }

    public function test_a_responding_service_is_operational(): void
    {
        Http::fake(['10.0.0.12:8080/*' => Http::response('ok', 200)]);
        $service = $this->service();

        $this->artisan('portal:check-services')->assertSuccessful();

        $service->refresh();
        $this->assertSame(ServiceStatus::Operational, $service->displayStatus());
        $this->assertNotNull($service->last_response_ms);
        $this->assertNotNull($service->last_checked_at);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'http://10.0.0.12:8080/status' && $request->hasHeader('User-Agent', 'PortailMonitor/1.0'));
    }

    public function test_a_slow_service_is_degraded(): void
    {
        config(['portal.monitoring.slow_ms' => -1]);
        Http::fake(['*' => Http::response('ok', 200)]);
        $service = $this->service();

        $this->artisan('portal:check-services')->assertSuccessful();

        $this->assertSame(ServiceStatus::Degraded, $service->refresh()->current_status);
    }

    public function test_an_error_is_retried_once_before_declaring_a_failure(): void
    {
        Http::fakeSequence()->push('erreur', 500)->push('erreur', 503);
        $service = $this->service();

        $this->artisan('portal:check-services')->assertSuccessful();

        Http::assertSentCount(2);
        $this->assertSame(ServiceStatus::Down, $service->refresh()->current_status);
        $this->assertSame(1, $service->checks()->count());
    }

    public function test_a_single_network_blip_is_not_a_failure(): void
    {
        Http::fakeSequence()
            ->pushFailedConnection()
            ->push('ok', 200);
        $service = $this->service();

        $this->artisan('portal:check-services')->assertSuccessful();

        $this->assertSame(ServiceStatus::Operational, $service->refresh()->current_status);
    }

    public function test_an_unreachable_service_is_down_without_response_time(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connexion refusée'));
        $service = $this->service();

        $this->artisan('portal:check-services')->assertSuccessful();

        $service->refresh();
        $this->assertSame(ServiceStatus::Down, $service->current_status);
        $this->assertNull($service->last_response_ms);
    }

    public function test_only_http_services_are_checked_and_the_check_can_be_disabled(): void
    {
        Http::fake();
        $this->service(MonitoringType::None);
        $this->service(MonitoringType::UptimeKuma);

        $this->artisan('portal:check-services')->assertSuccessful();
        Http::assertNothingSent();

        config(['portal.monitoring.http_enabled' => false]);
        $this->service();
        $this->artisan('portal:check-services')->assertSuccessful();
        Http::assertNothingSent();
    }

    public function test_a_declared_maintenance_wins_over_the_measure(): void
    {
        Http::fake(['*' => Http::response('erreur', 500)]);
        $service = $this->service();
        $service->update(['manual_status' => ServiceStatus::Maintenance]);

        $this->artisan('portal:check-services')->assertSuccessful();

        $service->refresh();
        $this->assertSame(ServiceStatus::Down, $service->current_status);
        $this->assertSame(ServiceStatus::Maintenance, $service->displayStatus());
    }

    public function test_daily_uptime_is_computed_from_the_checks(): void
    {
        Http::fakeSequence()
            ->push('ok', 200)
            ->push('ok', 200)
            ->push('erreur', 500)->push('erreur', 500);
        $this->service();

        $this->artisan('portal:check-services');
        $this->artisan('portal:check-services');
        $this->artisan('portal:check-services');

        $stat = ServiceDailyStat::query()->sole();
        $this->assertSame(3, $stat->checks_count);
        $this->assertEqualsWithDelta(66.67, (float) $stat->uptime_percent, 0.01);
        $this->assertSame(now()->toDateString(), $stat->date->toDateString());

        $this->get('/services')->assertOk()->assertDontSee('10.0.0.12', false);
    }

    public function test_old_checks_are_pruned_but_daily_stats_are_kept(): void
    {
        $service = $this->service();
        $service->checks()->create(['status' => ServiceStatus::Operational, 'response_ms' => 20, 'checked_at' => now()->subDays(91)]);
        $recent = $service->checks()->create(['status' => ServiceStatus::Operational, 'response_ms' => 20, 'checked_at' => now()->subDays(2)]);
        ServiceDailyStat::query()->create(['service_id' => $service->id, 'date' => now()->subDays(91)->toDateString(), 'uptime_percent' => 100, 'checks_count' => 1]);

        $this->artisan('portal:prune-service-checks')->assertSuccessful();

        $this->assertSame([$recent->id], ServiceCheck::query()->pluck('id')->all());
        $this->assertSame(1, ServiceDailyStat::query()->count());
    }

    public function test_the_admin_can_check_a_service_now(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $service = $this->service();
        $none = $this->service(MonitoringType::None);

        $this->post("/admin/services/{$service->id}/verifier")->assertRedirect('/login');
        $this->actingAs(User::factory()->editor()->create())->post("/admin/services/{$service->id}/verifier")->assertForbidden();
        Http::assertNothingSent();

        $this->actingAs(User::factory()->create());
        $this->post("/admin/services/{$service->id}/verifier")->assertRedirect();
        $this->assertSame(ServiceStatus::Operational, $service->refresh()->current_status);

        $this->post("/admin/services/{$none->id}/verifier")->assertRedirect();
        Http::assertSentCount(1);
    }

    public function test_tasks_are_scheduled(): void
    {
        $commands = collect(app(Schedule::class)->events())->map(fn (Event $e): string => (string) $e->command);

        $this->assertTrue($commands->contains(fn (string $c): bool => str_contains($c, 'portal:check-services')));
        $this->assertTrue($commands->contains(fn (string $c): bool => str_contains($c, 'portal:prune-service-checks')));
    }
}
