<?php

namespace Tests\Feature\Portal;

use App\Enums\MonitoringType;
use App\Enums\PublicationStatus;
use App\Enums\ServiceStatus;
use App\Enums\Visibility;
use App\Models\BotStatus;
use App\Models\Documentation;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use App\Support\DemoData;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceDataSeeder::class);
    }

    public function test_an_empty_portal_only_shows_the_introduction_and_the_sections(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('home/index')
                // Sans contenu, seuls restent l'introduction et les raccourcis vers les rubriques existantes.
                ->has('blocks', 2)
                ->where('blocks.0.type', 'intro')
                ->where('blocks.1.type', 'shortcuts')
                // Liens vers les rubriques existantes (pas de liens GitHub/LinkedIn configurés).
                ->where('blocks.0.data.links', [
                    ['href' => '/projets', 'label' => 'Explorer les projets', 'primary' => true],
                    ['href' => '/docs', 'label' => 'Lire les documentations', 'primary' => false],
                ])
                ->where('blocks.0.data.ecosystem.bot', 'unknown'));
    }

    public function test_demo_content_fills_the_blocks_and_is_fully_removable(): void
    {
        DemoData::install();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('blocks.1.type', 'featured_projects')
            ->has('blocks.1.data.items', 3)
            ->where('blocks.1.data.items.0.name', '[Démo] Portail personnel'));

        $this->artisan('portal:demo', ['--remove' => true])->assertSuccessful();

        $this->assertSame(0, Project::withTrashed()->count());
        $this->assertSame(0, Documentation::withTrashed()->count());
        $this->assertSame(0, Service::withTrashed()->count());
        $this->assertDatabaseCount('technologies', 0);
        $this->assertDatabaseCount('activity_events', 0);
        $this->assertDatabaseCount('bot_releases', 0);
    }

    public function test_private_or_unpublished_content_never_reaches_the_home_page(): void
    {
        $published = ['status' => PublicationStatus::Published];
        Documentation::query()->create(['title' => 'Doc publique', 'body_md' => 'x', 'visibility' => Visibility::Public] + $published);
        Documentation::query()->create(['title' => 'Doc privée', 'body_md' => 'x', 'visibility' => Visibility::Private] + $published);
        Project::query()->create(['name' => 'Projet brouillon', 'is_featured' => true]);
        Service::query()->create(['name' => 'Service caché', 'is_public' => false, 'monitoring' => MonitoringType::Http, 'check_url' => 'http://10.0.0.5:8080']);

        // Même connecté en administrateur, l'accueil reste la vue publique.
        $html = $this->actingAs(User::factory()->create())->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Doc publique', (string) $html);
        $this->assertStringNotContainsString('Doc privée', (string) $html);
        $this->assertStringNotContainsString('Projet brouillon', (string) $html);
        $this->assertStringNotContainsString('Service caché', (string) $html);
        $this->assertStringNotContainsString('10.0.0.5', (string) $html);
    }

    public function test_service_summary_counts_operational_services(): void
    {
        foreach ([ServiceStatus::Operational, ServiceStatus::Degraded] as $i => $status) {
            Service::query()->create(['name' => "Service {$i}", 'is_public' => true, 'monitoring' => MonitoringType::None, 'manual_status' => $status]);
        }

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('blocks.0.data.ecosystem.services_total', 2)
            ->where('blocks.0.data.ecosystem.services_operational', 1));
    }

    public function test_the_bot_is_offline_without_a_recent_heartbeat(): void
    {
        $status = BotStatus::current();
        $status->update(['is_online' => true, 'last_heartbeat_at' => now()->subMinute()]);
        $this->assertTrue($status->fresh()?->isLive());

        $status->update(['last_heartbeat_at' => now()->subMinutes(4)]);
        $this->assertFalse($status->fresh()?->isLive());

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('blocks.0.data.ecosystem.bot', 'offline'));
    }

    public function test_seo_tags_are_in_the_initial_html(): void
    {
        $html = (string) $this->get('/')->getContent();

        // Le <head> vient soit du gabarit Blade, soit du rendu serveur d'Inertia
        // quand le serveur Vite tourne en local : les deux doivent contenir les balises.
        $this->assertMatchesRegularExpression('#<title[^>]*>mhoudin\.fr</title>#', $html);
        $this->assertMatchesRegularExpression('#<meta[^>]*name="description" content="Projets, documentations#', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'">', $html);
    }

    public function test_private_pages_are_not_indexed_but_public_ones_are(): void
    {
        $this->get('/')->assertHeaderMissing('X-Robots-Tag');
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_unknown_pages_use_the_portal_error_page(): void
    {
        $this->get('/page-qui-nexiste-pas')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('errors/error')
                ->where('status', 404)
                ->where('seo.title', 'Page introuvable')
                // La mise en page publique a besoin de ces données, même sans route.
                ->has('site.sections')
                ->where('name', 'mhoudin.fr')
                ->where('auth.user', null));
    }

    public function test_the_demo_command_is_refused_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('portal:demo')->assertFailed();
        $this->assertSame(0, Project::query()->count());
    }
}
