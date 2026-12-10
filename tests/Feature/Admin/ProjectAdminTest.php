<?php

namespace Tests\Feature\Admin;

use App\Enums\CategoryScope;
use App\Enums\ProjectState;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Documentation;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\Technology;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProjectAdminTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Script de sauvegarde',
            'slug' => '',
            'category_id' => null,
            'summary' => 'Sauvegarde des volumes.',
            'description' => "## Contexte\n\nTexte",
            'objectives' => '- Automatiser',
            'state' => 'development',
            'started_at' => '2026-01-15',
            'last_update_at' => '',
            'repository_url' => 'https://example.org/code',
            'demo_url' => '',
            'github_repository_id' => null,
            'is_featured' => false,
            'status' => 'published',
            'published_at' => '',
            'position' => null,
            'technologies' => ['Bash', 'Proxmox'],
            'documentation_ids' => [],
            'seo_title' => '',
            'seo_description' => '',
            ...$overrides,
        ];
    }

    private function project(): Project
    {
        return Project::query()->create(['name' => 'Projet', 'state' => ProjectState::Development, 'status' => PublicationStatus::Draft]);
    }

    public function test_every_project_route_is_protected_by_the_server(): void
    {
        $project = $this->project();
        $update = $project->updates()->create(['title' => 'Première version']);
        $routes = [
            ['get', '/admin/projets'], ['get', '/admin/projets/nouveau'], ['post', '/admin/projets'],
            ['get', "/admin/projets/{$project->id}"], ['put', "/admin/projets/{$project->id}"], ['delete', "/admin/projets/{$project->id}"],
            ['post', "/admin/projets/{$project->id}/evolutions"], ['put', "/admin/projets/{$project->id}/evolutions/{$update->id}"],
            ['delete', "/admin/projets/{$project->id}/evolutions/{$update->id}"], ['get', '/admin/categories/project'],
        ];

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect('/login');
        }

        $this->actingAs(User::factory()->editor()->create());

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        $this->assertModelExists($update);
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'deleted_at' => null]);
    }

    public function test_an_admin_creates_a_project_with_technologies_and_linked_docs(): void
    {
        Technology::query()->create(['name' => 'Bash', 'slug' => 'bash']);
        $doc = Documentation::query()->create(['title' => 'Procédure', 'body_md' => 'x']);

        $response = $this->actingAs(User::factory()->create())
            ->post('/admin/projets', $this->payload(['technologies' => ['bash', 'Proxmox'], 'documentation_ids' => [$doc->id]]));

        $project = Project::query()->sole();
        $response->assertRedirect("/admin/projets/{$project->id}");
        $this->assertSame('script-de-sauvegarde', $project->slug);
        $this->assertNotNull($project->published_at);
        $this->assertSame(2, Technology::query()->count(), 'Une technologie existante est réutilisée.');
        $this->assertEqualsCanonicalizing(['Bash', 'Proxmox'], $project->technologies()->pluck('name')->all());
        $this->assertSame([$doc->id], $project->documentations()->pluck('documentations.id')->all());

        $this->get("/projets/{$project->slug}")->assertOk();
    }

    public function test_validation_is_in_french_and_categories_of_another_scope_are_refused(): void
    {
        $docCategory = Category::query()->create(['scope' => CategoryScope::Documentation, 'name' => 'Linux', 'slug' => 'linux']);

        $this->actingAs(User::factory()->create())
            ->post('/admin/projets', $this->payload(['name' => '', 'category_id' => $docCategory->id, 'repository_url' => 'javascript:alert(1)', 'state' => 'inconnu']))
            ->assertSessionHasErrors([
                'name' => 'Le champ nom est obligatoire.',
                'category_id',
                'repository_url',
                'state',
            ]);

        $this->assertSame(0, Project::query()->count());
    }

    public function test_the_edit_page_never_exposes_more_than_the_form_needs(): void
    {
        $project = $this->project();

        $this->actingAs(User::factory()->create())->get("/admin/projets/{$project->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/projects/form')
                ->where('project.id', $project->id)
                ->where('project.publication.value', 'draft')
                ->where('project.public_url', null)
                ->has('repositories', 0));
    }

    public function test_a_draft_is_hidden_and_deleting_is_reversible(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->post('/admin/projets', $this->payload(['status' => 'draft', 'published_at' => '2026-01-01T10:00']));
        $project = Project::query()->sole();

        $this->assertNull($project->published_at);
        $this->app['auth']->forgetGuards();
        $this->get("/projets/{$project->slug}")->assertNotFound();

        $this->actingAs($admin)->delete("/admin/projets/{$project->id}")->assertRedirect('/admin/projets');
        $this->assertSoftDeleted($project);
    }

    public function test_updates_are_managed_and_move_the_last_update_date_forward(): void
    {
        $project = $this->project();
        $project->update(['last_update_at' => '2026-03-01']);
        $this->actingAs(User::factory()->create());

        $this->post("/admin/projets/{$project->id}/evolutions", ['version' => 'v1.1', 'title' => 'Ajout du chiffrement', 'body' => 'Détail', 'published_at' => '2026-04-10T09:00'])
            ->assertRedirect("/admin/projets/{$project->id}");
        $update = ProjectUpdate::query()->sole();
        $this->assertSame('2026-04-10', $project->refresh()->last_update_at?->toDateString());

        // Une évolution plus ancienne ou programmée ne recule ni n'avance la date.
        $this->post("/admin/projets/{$project->id}/evolutions", ['title' => 'Ancienne', 'published_at' => '2026-02-01T09:00']);
        $this->post("/admin/projets/{$project->id}/evolutions", ['title' => 'À venir', 'published_at' => now()->addMonth()->format('Y-m-d\TH:i')]);
        $this->assertSame('2026-04-10', $project->refresh()->last_update_at?->toDateString());

        $this->put("/admin/projets/{$project->id}/evolutions/{$update->id}", ['title' => 'Chiffrement des archives', 'published_at' => '2026-04-10T09:00'])
            ->assertRedirect();
        $this->assertSame('Chiffrement des archives', $update->refresh()->title);

        $this->post("/admin/projets/{$project->id}/evolutions", ['title' => ''])->assertSessionHasErrors(['title' => 'Le champ titre est obligatoire.']);

        $this->delete("/admin/projets/{$project->id}/evolutions/{$update->id}")->assertRedirect();
        $this->assertModelMissing($update);
    }

    public function test_an_update_of_another_project_is_refused(): void
    {
        $project = $this->project();
        $other = $this->project();
        $update = $other->updates()->create(['title' => 'Ailleurs']);

        $this->actingAs(User::factory()->create());
        $this->put("/admin/projets/{$project->id}/evolutions/{$update->id}", ['title' => 'Piratage'])->assertNotFound();
        $this->delete("/admin/projets/{$project->id}/evolutions/{$update->id}")->assertNotFound();
        $this->assertSame('Ailleurs', $update->refresh()->title);
    }

    public function test_the_list_filters_projects_and_project_categories_are_managed(): void
    {
        $category = Category::query()->create(['scope' => CategoryScope::Project, 'name' => 'Web', 'slug' => 'web']);
        Project::query()->create(['name' => 'Portail', 'state' => ProjectState::Production, 'status' => PublicationStatus::Published, 'category_id' => $category->id]);
        $this->project();
        $this->actingAs(User::factory()->create());

        $this->get('/admin/projets?state=production')->assertInertia(fn (Assert $page) => $page->component('admin/projects/index')
            ->has('projects.data', 1)->where('projects.data.0.name', 'Portail'));
        $this->get('/admin/projets?status=draft')->assertInertia(fn (Assert $page) => $page->has('projects.data', 1)->where('projects.data.0.name', 'Projet'));
        $this->get("/admin/projets?category={$category->id}")->assertInertia(fn (Assert $page) => $page->has('projects.data', 1));

        $this->get('/admin/categories/project')->assertInertia(fn (Assert $page) => $page->component('admin/categories/index')
            ->where('section', 'Projets')
            ->where('categories.0.items_count', 1));
        $this->post('/admin/categories/project', ['name' => 'Scripts'])->assertRedirect('/admin/categories/project');
        $this->assertDatabaseHas('categories', ['scope' => 'project', 'slug' => 'scripts']);
    }
}
