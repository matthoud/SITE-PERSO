<?php

namespace Tests\Feature\Admin;

use App\Enums\CategoryScope;
use App\Enums\ExperienceType;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Competency;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Institution;
use App\Models\Mission;
use App\Models\Organization;
use App\Models\Page;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PortfolioAdminTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function mission(array $overrides = []): array
    {
        return [
            'title' => 'Supervision du parc',
            'slug' => '',
            'context' => 'internship',
            'experience_id' => null,
            'education_id' => null,
            'category_id' => null,
            'period_start' => '2023-05-02',
            'period_end' => '2023-06-30',
            'period_label' => '',
            'context_text' => 'Contexte de la mission.',
            'objectives' => '',
            'work_done' => 'Installation de la **supervision**.',
            'problem' => '',
            'solutions' => '',
            'results' => '',
            'personal_review' => '',
            'technologies' => ['Zabbix', 'Debian'],
            'competency_ids' => [],
            'is_featured' => false,
            'status' => 'published',
            'published_at' => '',
            'position' => null,
            'seo_title' => '',
            'seo_description' => '',
            ...$overrides,
        ];
    }

    public function test_every_portfolio_route_is_protected_by_the_server(): void
    {
        $organization = Organization::query()->create(['name' => 'Organisme']);
        $experience = Experience::query()->create(['organization_id' => $organization->id, 'type' => ExperienceType::Internship, 'role' => 'Technicien', 'status' => PublicationStatus::Draft]);
        $institution = Institution::query()->create(['name' => 'Lycée']);
        $education = Education::query()->create(['type' => 'diploma', 'title' => 'BTS SIO', 'status' => PublicationStatus::Draft]);
        $mission = Mission::query()->create(['title' => 'Mission', 'context' => 'training', 'status' => PublicationStatus::Draft]);
        $category = SkillCategory::query()->create(['name' => 'Systèmes']);
        $skill = Skill::query()->create(['skill_category_id' => $category->id, 'name' => 'Linux']);
        $page = Page::query()->create(['title' => 'Page', 'section' => 'portfolio', 'status' => PublicationStatus::Draft]);

        $p = '/admin/portfolio';
        $routes = [
            ['get', $p], ['put', $p],
            ['get', "{$p}/missions"], ['get', "{$p}/missions/nouvelle"], ['post', "{$p}/missions"],
            ['get', "{$p}/missions/{$mission->id}"], ['put', "{$p}/missions/{$mission->id}"], ['delete', "{$p}/missions/{$mission->id}"],
            ['get', "{$p}/experiences"], ['post', "{$p}/experiences"],
            ['put', "{$p}/experiences/{$experience->id}"], ['delete', "{$p}/experiences/{$experience->id}"],
            ['get', "{$p}/formations"], ['post', "{$p}/formations"],
            ['put', "{$p}/formations/{$education->id}"], ['delete', "{$p}/formations/{$education->id}"],
            ['get', "{$p}/organismes"], ['post', "{$p}/organismes/organisations"],
            ['put', "{$p}/organismes/organisations/{$organization->id}"], ['delete', "{$p}/organismes/organisations/{$organization->id}"],
            ['post', "{$p}/organismes/etablissements"],
            ['put', "{$p}/organismes/etablissements/{$institution->id}"], ['delete', "{$p}/organismes/etablissements/{$institution->id}"],
            ['get', "{$p}/competences"], ['post', "{$p}/competences/categories"],
            ['put', "{$p}/competences/categories/{$category->id}"], ['delete', "{$p}/competences/categories/{$category->id}"],
            ['post', "{$p}/competences"], ['put', "{$p}/competences/{$skill->id}"], ['delete', "{$p}/competences/{$skill->id}"],
            ['get', "{$p}/pages"], ['get', "{$p}/pages/nouvelle"], ['post', "{$p}/pages"],
            ['get', "{$p}/pages/{$page->id}"], ['put', "{$p}/pages/{$page->id}"], ['delete', "{$p}/pages/{$page->id}"],
            ['get', '/admin/categories/mission'],
        ];

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect('/login');
        }

        $this->actingAs(User::factory()->editor()->create());

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        $this->assertModelExists($skill);
        $this->assertModelExists($education);
        $this->assertDatabaseHas('missions', ['id' => $mission->id, 'deleted_at' => null]);
    }

    public function test_the_profile_is_shown_on_the_portfolio(): void
    {
        $this->actingAs(User::factory()->create())->put('/admin/portfolio', [
            'full_name' => 'Nom Affiché',
            'headline' => 'Titre de test',
            'presentation' => 'Présentation **en Markdown**.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->app['auth']->forgetGuards();
        $this->get('/portfolio')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('profile.full_name', 'Nom Affiché')
            ->where('profile.headline', 'Titre de test')
            ->where('profile.presentation_html', fn (string $html) => str_contains($html, '<strong>en Markdown</strong>')));
    }

    public function test_a_mission_is_created_with_its_sections_technologies_and_competencies(): void
    {
        $competency = Competency::query()->create(['code' => 'B1.1', 'label' => 'Gérer le patrimoine informatique', 'position' => 1]);
        $category = Category::query()->create(['scope' => CategoryScope::Mission, 'name' => 'Supervision', 'slug' => 'supervision']);

        $this->actingAs(User::factory()->create())
            ->post('/admin/portfolio/missions', $this->mission(['competency_ids' => [$competency->id], 'category_id' => $category->id]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $mission = Mission::query()->sole();
        $this->assertSame('supervision-du-parc', $mission->slug);
        $this->assertEqualsCanonicalizing(['Zabbix', 'Debian'], $mission->technologies()->pluck('name')->all());
        $this->assertSame([$competency->id], $mission->competencies()->pluck('competencies.id')->all());

        $this->app['auth']->forgetGuards();
        $this->get('/portfolio/missions/supervision-du-parc')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('mission.title', 'Supervision du parc')
                ->where('mission.work_done_html', fn (string $html) => str_contains($html, '<strong>supervision</strong>'))
                ->where('mission.competencies', ['Gérer le patrimoine informatique'])
                ->where('mission.group', 'BTS SIO · Supervision'));
    }

    public function test_a_draft_mission_stays_hidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/portfolio/missions', $this->mission(['status' => 'draft']))
            ->assertRedirect();

        $this->app['auth']->forgetGuards();
        $this->get('/portfolio/missions/supervision-du-parc')->assertNotFound();
        $this->get('/portfolio')->assertOk()->assertDontSee('Supervision du parc');
    }

    public function test_a_mission_category_must_belong_to_the_mission_scope(): void
    {
        $doc = Category::query()->create(['scope' => CategoryScope::Documentation, 'name' => 'Linux', 'slug' => 'linux']);

        $this->actingAs(User::factory()->create())
            ->post('/admin/portfolio/missions', $this->mission(['category_id' => $doc->id]))
            ->assertSessionHasErrors('category_id');
        $this->assertSame(0, Mission::query()->count());

        $this->get('/admin/categories/mission')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/categories/index'));
    }

    public function test_an_experience_gets_its_address_and_keeps_its_organization(): void
    {
        $organization = Organization::query()->create(['name' => 'Pôle Universitaire']);
        $this->actingAs(User::factory()->create())->post('/admin/portfolio/experiences', [
            'organization_id' => $organization->id, 'type' => 'internship', 'role' => 'Technicien',
            'department' => '', 'start_date' => '2023-05-02', 'end_date' => '2023-06-30', 'period_label' => '',
            'description' => '', 'status' => 'published', 'position' => null, 'slug' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('pole-universitaire-stage', Experience::query()->sole()->slug);

        $this->delete("/admin/portfolio/organismes/organisations/{$organization->id}")->assertRedirect();
        $this->assertModelExists($organization);

        // Même supprimée, l'expérience garde son organisation.
        Experience::query()->sole()->delete();
        $this->delete("/admin/portfolio/organismes/organisations/{$organization->id}")->assertRedirect();
        $this->assertModelExists($organization);
    }

    public function test_an_unused_organization_and_an_institution_can_be_deleted(): void
    {
        $organization = Organization::query()->create(['name' => 'Sans lien']);
        $institution = Institution::query()->create(['name' => 'Lycée']);
        $education = Education::query()->create(['institution_id' => $institution->id, 'type' => 'diploma', 'title' => 'BAC', 'status' => PublicationStatus::Draft]);

        $this->actingAs(User::factory()->create());
        $this->delete("/admin/portfolio/organismes/organisations/{$organization->id}")->assertRedirect();
        $this->delete("/admin/portfolio/organismes/etablissements/{$institution->id}")->assertRedirect();

        $this->assertModelMissing($organization);
        $this->assertModelMissing($institution);
        $this->assertNull($education->refresh()->institution_id);
    }

    public function test_the_obtained_state_of_an_education_is_never_assumed(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/portfolio/formations', [
            'institution_id' => null, 'type' => 'diploma', 'title' => 'BTS SIO', 'speciality' => 'SISR',
            'start_date' => '', 'end_date' => '', 'period_label' => '2022-2024', 'is_obtained' => null,
            'description' => '', 'status' => 'published', 'position' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertNull(Education::query()->sole()->is_obtained);
    }

    public function test_a_skill_level_is_shown_only_when_it_is_set(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/admin/portfolio/competences/categories', ['name' => 'Systèmes', 'description' => '', 'position' => null])->assertSessionHasNoErrors();
        $category = SkillCategory::query()->sole();

        $this->post('/admin/portfolio/competences', ['skill_category_id' => $category->id, 'name' => 'Linux', 'description' => '', 'level' => null, 'position' => null, 'technologies' => ['Debian']])
            ->assertSessionHasNoErrors();
        $this->post('/admin/portfolio/competences', ['skill_category_id' => $category->id, 'name' => 'Windows', 'description' => '', 'level' => 6, 'position' => null, 'technologies' => []])
            ->assertSessionHasErrors('level');

        $skill = Skill::query()->sole();
        $this->assertNull($skill->level);
        $this->assertSame(['Debian'], $skill->technologies()->pluck('name')->all());

        $this->app['auth']->forgetGuards();
        $this->get('/portfolio')->assertInertia(fn (Assert $page) => $page
            ->where('skills.0.skills.0.name', 'Linux')
            ->where('skills.0.skills.0.level', null));

        $this->actingAs(User::factory()->create())->delete("/admin/portfolio/competences/categories/{$category->id}")->assertRedirect();
        $this->assertSame(0, Skill::query()->count());
    }

    public function test_a_page_cannot_take_a_reserved_address(): void
    {
        $this->actingAs(User::factory()->create());
        $payload = ['title' => 'Missions', 'slug' => 'missions', 'body' => 'Texte', 'status' => 'published', 'published_at' => '', 'position' => null, 'seo_title' => '', 'seo_description' => ''];

        $this->post('/admin/portfolio/pages', $payload)->assertSessionHasErrors(['slug' => 'Cette adresse est déjà utilisée par le portfolio.']);
        $this->post('/admin/portfolio/pages', [...$payload, 'title' => 'BTS SIO', 'slug' => ''])->assertRedirect()->assertSessionHasNoErrors();

        $page = Page::query()->sole();
        $this->assertSame('portfolio', $page->section);
        $this->assertSame('bts-sio', $page->slug);

        $this->app['auth']->forgetGuards();
        $this->get('/portfolio/bts-sio')->assertOk()->assertSee('BTS SIO');
    }

    public function test_pages_of_other_sections_are_not_managed_here(): void
    {
        $other = Page::query()->create(['title' => 'Mentions', 'slug' => 'mentions', 'section' => 'legal', 'status' => PublicationStatus::Published]);

        $this->actingAs(User::factory()->create());
        $this->get("/admin/portfolio/pages/{$other->id}")->assertNotFound();
        $this->delete("/admin/portfolio/pages/{$other->id}")->assertNotFound();
        $this->assertModelExists($other);
    }
}
