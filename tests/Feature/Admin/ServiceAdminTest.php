<?php

namespace Tests\Feature\Admin;

use App\Enums\CategoryScope;
use App\Enums\MonitoringType;
use App\Enums\ServiceStatus;
use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceIncident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServiceAdminTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Nextcloud',
            'slug' => '',
            'category_id' => null,
            'description' => 'Stockage de fichiers.',
            'public_url' => 'https://cloud.example.org',
            'is_public' => true,
            'position' => null,
            'monitoring' => 'http',
            'check_url' => 'http://10.0.0.12:8080/status',
            'kuma_monitor_id' => null,
            'manual_status' => null,
            ...$overrides,
        ];
    }

    private function service(): Service
    {
        return Service::query()->create(['name' => 'Service', 'monitoring' => MonitoringType::None]);
    }

    public function test_every_service_route_is_protected_by_the_server(): void
    {
        $service = $this->service();
        $incident = $service->incidents()->create(['status' => ServiceStatus::Down, 'title' => 'Panne', 'started_at' => now()]);
        $base = "/admin/services/{$service->id}";
        $routes = [
            ['get', '/admin/services'], ['get', '/admin/services/nouveau'], ['post', '/admin/services'],
            ['get', $base], ['put', $base], ['delete', $base],
            ['post', "{$base}/incidents"], ['put', "{$base}/incidents/{$incident->id}"],
            ['post', "{$base}/incidents/{$incident->id}/clore"], ['delete', "{$base}/incidents/{$incident->id}"],
            ['get', '/admin/categories/service'],
        ];

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect('/login');
        }

        $this->actingAs(User::factory()->editor()->create());

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        $this->assertNull($incident->refresh()->ended_at);
        $this->assertDatabaseHas('services', ['id' => $service->id, 'deleted_at' => null]);
    }

    public function test_the_check_address_stays_in_the_admin(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/services', $this->payload())->assertRedirect();
        $service = Service::query()->sole();

        $this->assertSame('http://10.0.0.12:8080/status', $service->getAttribute('check_url'));
        $this->get("/admin/services/{$service->id}")->assertInertia(fn (Assert $page) => $page->component('admin/services/form')
            ->where('service.check_url', 'http://10.0.0.12:8080/status'));

        $this->app['auth']->forgetGuards();
        $this->get('/services')->assertOk()->assertDontSee('10.0.0.12', false);
        $this->get("/services/{$service->slug}")->assertOk()->assertDontSee('10.0.0.12', false);
    }

    public function test_only_the_setting_of_the_chosen_monitoring_is_kept(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/admin/services', $this->payload(['monitoring' => 'none', 'manual_status' => 'operational']));
        $service = Service::query()->sole();

        $this->assertNull($service->getAttribute('check_url'));
        $this->assertSame(ServiceStatus::Operational, $service->displayStatus());

        $this->put("/admin/services/{$service->id}", $this->payload(['monitoring' => 'uptime_kuma', 'kuma_monitor_id' => 7]))->assertRedirect();
        $service->refresh();
        $this->assertSame(7, $service->getAttribute('kuma_monitor_id'));
        $this->assertNull($service->getAttribute('check_url'));
    }

    public function test_validation_is_in_french(): void
    {
        $other = Category::query()->create(['scope' => CategoryScope::Project, 'name' => 'Web', 'slug' => 'web']);

        $this->actingAs(User::factory()->create())
            ->post('/admin/services', $this->payload(['name' => '', 'check_url' => '', 'category_id' => $other->id, 'manual_status' => 'inconnu']))
            ->assertSessionHasErrors([
                'name' => 'Le champ nom est obligatoire.',
                'check_url' => "L'adresse à vérifier est obligatoire pour une vérification HTTP.",
                'category_id',
                'manual_status',
            ]);
        $this->assertSame(0, Service::query()->count());
    }

    public function test_a_hidden_service_is_not_shown_and_deleting_is_reversible(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->post('/admin/services', $this->payload(['is_public' => false]));
        $service = Service::query()->sole();

        $this->app['auth']->forgetGuards();
        $this->get("/services/{$service->slug}")->assertNotFound();

        $this->actingAs($admin)->delete("/admin/services/{$service->id}")->assertRedirect('/admin/services');
        $this->assertSoftDeleted($service);
    }

    public function test_incidents_are_declared_closed_and_shown_publicly(): void
    {
        $service = $this->service();
        $this->actingAs(User::factory()->create());
        $base = "/admin/services/{$service->id}/incidents";

        $this->post($base, ['status' => 'down', 'title' => 'Panne du disque', 'note' => 'Remplacement en cours.', 'started_at' => '', 'ended_at' => '', 'is_public' => true])
            ->assertRedirect("/admin/services/{$service->id}");
        $incident = ServiceIncident::query()->sole();
        $this->assertNull($incident->ended_at);
        $this->assertTrue($incident->started_at->isToday());

        $this->get('/services')->assertInertia(fn (Assert $page) => $page->where('incidents.0.title', 'Panne du disque'));

        $this->post("{$base}/{$incident->id}/clore")->assertRedirect();
        $this->assertNotNull($incident->refresh()->ended_at);

        $this->put("{$base}/{$incident->id}", ['status' => 'down', 'title' => 'Panne', 'started_at' => '2026-12-01T10:00', 'ended_at' => '2026-11-30T10:00'])
            ->assertSessionHasErrors('ended_at');
        $this->post($base, ['status' => 'operational', 'title' => 'x'])->assertSessionHasErrors('status');

        $this->delete("{$base}/{$incident->id}")->assertRedirect();
        $this->assertModelMissing($incident);
    }

    public function test_an_incident_of_another_service_is_refused(): void
    {
        $service = $this->service();
        $other = $this->service();
        $incident = $other->incidents()->create(['status' => ServiceStatus::Down, 'title' => 'Ailleurs', 'started_at' => now()]);

        $this->actingAs(User::factory()->create());
        $this->post("/admin/services/{$service->id}/incidents/{$incident->id}/clore")->assertNotFound();
        $this->delete("/admin/services/{$service->id}/incidents/{$incident->id}")->assertNotFound();
        $this->assertNull($incident->refresh()->ended_at);
    }

    public function test_the_list_shows_open_incidents_and_service_categories_are_managed(): void
    {
        $service = $this->service();
        $service->incidents()->create(['status' => ServiceStatus::Degraded, 'title' => 'Lenteurs', 'started_at' => now()]);
        $this->actingAs(User::factory()->create());

        $this->get('/admin/services')->assertInertia(fn (Assert $page) => $page->component('admin/services/index')
            ->where('services.0.open_incidents', 1)
            ->missing('services.0.check_url'));

        $this->post('/admin/categories/service', ['name' => 'Applications'])->assertRedirect('/admin/categories/service');
        $this->assertDatabaseHas('categories', ['scope' => 'service', 'slug' => 'applications']);
    }
}
