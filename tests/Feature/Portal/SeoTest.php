<?php

namespace Tests\Feature\Portal;

use App\Enums\MissionContext;
use App\Enums\ProjectState;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Documentation;
use App\Models\Mission;
use App\Models\Note;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_lists_private_zones_and_the_sitemap_in_production(): void
    {
        config(['portal.seo.indexable' => true]);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /admin')
            ->assertSee('Disallow: /espace')
            ->assertSee('Disallow: /api/')
            ->assertSee('Sitemap: '.url('/sitemap.xml'))
            ->assertDontSee('Disallow: /'."\n", false);
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        config(['portal.seo.indexable' => false]);

        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false)->assertDontSee('Sitemap:');
    }

    public function test_the_sitemap_only_lists_public_published_content(): void
    {
        Documentation::query()->create(['title' => 'Doc publique', 'body_md' => 'x', 'status' => PublicationStatus::Published]);
        Documentation::query()->create(['title' => 'Doc privée', 'body_md' => 'x', 'status' => PublicationStatus::Published, 'visibility' => Visibility::Private]);
        Documentation::query()->create(['title' => 'Doc brouillon', 'body_md' => 'x']);
        Mission::query()->create(['title' => 'Mission publiée', 'context' => MissionContext::Training, 'status' => PublicationStatus::Published]);
        Mission::query()->create(['title' => 'Mission brouillon', 'context' => MissionContext::Training]);
        Project::query()->create(['name' => 'Projet publié', 'state' => ProjectState::Production, 'status' => PublicationStatus::Published]);
        Project::query()->create(['name' => 'Projet brouillon', 'state' => ProjectState::Development, 'status' => PublicationStatus::Draft]);
        Service::query()->create(['name' => 'Service public', 'is_public' => true]);
        Service::query()->create(['name' => 'Service masqué', 'is_public' => false]);
        $note = Note::query()->make(['title' => 'Note perso', 'body_md' => 'x']);
        $note->user()->associate(User::factory()->create())->save();

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = (string) $response->getContent();

        $this->assertNotFalse(simplexml_load_string($xml), 'XML invalide');
        foreach (['/', '/portfolio', '/docs', '/bot/commandes', '/projets', '/services', '/docs/general', '/docs/general/doc-publique', '/portfolio/missions/mission-publiee', '/projets/projet-publie', '/services/service-public'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $xml, $path);
        }
        foreach (['doc-privee', 'doc-brouillon', 'mission-brouillon', 'projet-brouillon', 'service-masque', 'note', '/espace', '/admin'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $xml, $hidden);
        }

        // Chaque adresse listée répond réellement à un visiteur.
        foreach (simplexml_load_string($xml)->url ?? [] as $url) {
            $this->get((string) $url->loc)->assertOk();
        }
    }

    public function test_pages_carry_canonical_open_graph_and_structured_data(): void
    {
        app(SiteSettings::class)->save(['github_url' => 'https://github.com/compte-test']);

        $home = (string) $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'">', $home);
        $this->assertStringContainsString('property="og:url" content="'.url('/').'"', $home);
        $this->assertStringContainsString('name="twitter:card" content="summary"', $home);
        $this->assertStringContainsString('<script type="application/ld+json">', $home);
        $this->assertStringContainsString('"sameAs":["https://github.com/compte-test"]', $home);

        $docs = (string) $this->get('/docs')->getContent();
        $this->assertStringNotContainsString('application/ld+json', $docs);
    }

    public function test_private_areas_send_noindex(): void
    {
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->actingAs(User::factory()->create())->get('/espace')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
