<?php

namespace Tests\Feature\Portal;

use App\Enums\MissionContext;
use App\Enums\PublicationStatus;
use App\Models\Mission;
use App\Models\Page;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Database\Seeders\WixImportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_wix_import_loads_the_content_once(): void
    {
        $this->seed(WixImportSeeder::class);
        $this->seed(WixImportSeeder::class);

        $this->assertSame(19, Mission::query()->count());
        $this->assertDatabaseCount('experiences', 2);
        $this->assertDatabaseCount('educations', 3);
        $this->assertDatabaseHas('missions', ['slug' => 'glpi-pole-universitaire-vichy', 'period_start' => '2023-05-25 00:00:00']);
        $this->assertDatabaseHas('missions', ['slug' => 'refonte-reseau-broker-info', 'period_start' => '2023-03-15 00:00:00']);
        // Chaque compétence citée sur le Wix est rattachée à une compétence du référentiel.
        $this->assertSame(36, DB::table('competency_mission')->count());
    }

    public function test_the_import_contains_no_private_contact_details(): void
    {
        $json = (string) file_get_contents(database_path('data/wix-import.json'));

        $this->assertDoesNotMatchRegularExpression('/0\d([ .]?\d{2}){4}/', $json, 'numéro de téléphone');
        $this->assertStringNotContainsString('@gmail', $json);
    }

    public function test_the_portfolio_page_lists_the_published_content(): void
    {
        $this->seed(WixImportSeeder::class);

        $this->get('/portfolio')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('portfolio/index')
                ->where('seo.title', 'Portfolio')
                ->where('profile.full_name', 'Mattéo Houdin')
                ->has('educations', 3)
                ->has('experiences', 2)
                ->where('experiences.0.organization', 'Mairie de Commentry')
                ->where('experiences.0.missions_count', 3)
                ->has('missions', 19)
                ->has('contexts', 3)
                ->has('competencies', 6)
                ->where('skills', [])
                ->where('pages.0.href', '/portfolio/bts-sio'));
    }

    public function test_a_mission_page_shows_the_sheet(): void
    {
        $this->seed(WixImportSeeder::class);

        $this->get('/portfolio/missions/supervision-nagios')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('portfolio/mission')
                ->where('mission.title', 'Supervision Nagios')
                ->where('mission.group', 'BTS SIO · Semestre 3')
                ->where('mission.period_long', '21 → 28/11/2023')
                ->where('mission.technologies', ['Fedora 38', 'Nagios', 'nagiosgraph', 'SNMP'])
                ->where('mission.competencies', ['Gérer le patrimoine informatique', 'Mettre à disposition des utilisateurs un service informatique'])
                ->where('previous.href', '/portfolio/missions/redondance-infrastructure')
                ->where('next.href', '/portfolio/missions/omnispace-mairie-commentry'));
    }

    public function test_an_experience_page_lists_its_missions(): void
    {
        $this->seed(WixImportSeeder::class);

        $this->get('/portfolio/experiences/pole-universitaire-de-vichy')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('portfolio/experience')
                ->where('experience.type.label', 'Stage')
                ->where('experience.period', '25/05 → 23/06/2023')
                ->has('missions', 1));

        // Plusieurs missions : vérifie qu'aucune relation n'est chargée une par une (mode strict).
        $this->get('/portfolio/experiences/mairie-de-commentry')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('experience.type.label', 'Apprentissage')
                ->has('missions', 3)
                ->where('missions.0.group', 'Apprentissage · Mairie de Commentry'));
    }

    public function test_the_bts_page_is_rendered_from_markdown(): void
    {
        $this->seed(WixImportSeeder::class);

        $this->get('/portfolio/bts-sio')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('portfolio/page')
                ->where('page.title', 'Le BTS SIO')
                ->where('page.body_html', fn (string $html) => str_contains($html, '<h2 id="option-a-sisr">Option A : SISR</h2>')));

        $this->get('/portfolio/page-inconnue')->assertNotFound();
    }

    public function test_drafts_are_hidden_everywhere(): void
    {
        Mission::query()->create(['title' => 'Brouillon secret', 'context' => MissionContext::Training]);
        Page::query()->create(['title' => 'Page brouillon', 'slug' => 'brouillon', 'section' => 'portfolio', 'body' => 'x']);

        $this->get('/portfolio/missions/brouillon-secret')->assertNotFound();
        $this->get('/portfolio/brouillon')->assertNotFound();
        $this->assertStringNotContainsString('Brouillon secret', (string) $this->get('/portfolio')->getContent());
    }

    public function test_raw_html_in_markdown_is_never_rendered(): void
    {
        Mission::query()->create([
            'title' => 'Essai',
            'context' => MissionContext::Training,
            'status' => PublicationStatus::Published,
            'objectives' => "Texte <script>alert(1)</script> et [lien](javascript:alert(1))\n\n<img src=x onerror=alert(1)>",
        ]);

        $this->get('/portfolio/missions/essai')->assertInertia(fn (Assert $page) => $page
            ->where('mission.objectives_html', fn (string $html) => ! str_contains($html, '<script')
                && ! str_contains($html, 'javascript:')
                && ! str_contains($html, '<img')));
    }

    public function test_the_portfolio_appears_in_the_menu_but_not_its_content_on_the_home_page(): void
    {
        $this->seed(WixImportSeeder::class);

        $response = $this->get('/');
        $response->assertInertia(fn (Assert $page) => $page
            ->where('site.sections.0.key', 'portfolio')
            ->where('blocks.0.data.portfolio_href', '/portfolio'));

        $html = (string) $response->getContent();
        $this->assertStringNotContainsString('Supervision Nagios', $html);
        $this->assertStringNotContainsString('Mairie de Commentry', $html);
    }

    public function test_periods_are_formatted_in_french(): void
    {
        $d = fn (string $date) => CarbonImmutable::parse($date);

        $this->assertSame('21 → 28/11/2023', Period::long($d('2023-11-21'), $d('2023-11-28')));
        $this->assertSame('12/10 → 21/12/2023', Period::long($d('2023-10-12'), $d('2023-12-21')));
        $this->assertSame('08/12/2022 → 29/01/2023', Period::long($d('2022-12-08'), $d('2023-01-29')));
        $this->assertSame('12/2022 → 01/2023', Period::short($d('2022-12-08'), $d('2023-01-29')));
        $this->assertSame('2022-2024', Period::years($d('2022-09-01'), $d('2024-06-30')));
        $this->assertNull(Period::long(null, null));
        $this->assertSame('2023-2024', Period::long(null, null, '2023-2024'));
    }
}
