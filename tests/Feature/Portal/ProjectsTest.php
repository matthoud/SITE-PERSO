<?php

namespace Tests\Feature\Portal;

use App\Enums\CategoryScope;
use App\Enums\ProjectState;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Category;
use App\Models\Documentation;
use App\Models\GithubRepository;
use App\Models\Project;
use App\Models\Technology;
use App\Models\User;
use App\Support\DemoData;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProjectsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function project(string $name, array $attributes = []): Project
    {
        return Project::query()->create([
            'name' => $name,
            'state' => ProjectState::Development,
            'status' => PublicationStatus::Published,
            ...$attributes,
        ]);
    }

    public function test_the_list_shows_published_projects_featured_first_with_used_filters(): void
    {
        $category = Category::query()->create(['scope' => CategoryScope::Project, 'name' => 'Outils', 'slug' => 'outils']);
        $this->project('Ancien', ['state' => ProjectState::Done, 'position' => 1]);
        $featured = $this->project('Vitrine', ['is_featured' => true, 'position' => 2, 'category_id' => $category->id]);
        $featured->technologies()->attach([
            Technology::query()->create(['name' => 'React', 'slug' => 'react'])->id,
            Technology::query()->create(['name' => 'Laravel', 'slug' => 'laravel'])->id,
        ]);
        $this->project('Brouillon', ['status' => PublicationStatus::Draft]);
        $this->project('Programmé', ['published_at' => now()->addDay()]);

        $this->get('/projets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/index')
                ->where('seo.title', 'Projets')
                ->has('projects', 2)
                ->where('projects.0.name', 'Vitrine')
                ->where('projects.0.href', '/projets/vitrine')
                ->where('projects.0.technologies', ['Laravel', 'React'])
                ->where('projects.0.category', ['value' => 'outils', 'label' => 'Outils'])
                ->where('states', [
                    ['value' => 'development', 'label' => 'En développement'],
                    ['value' => 'done', 'label' => 'Terminé'],
                ])
                ->has('categories', 1));
    }

    public function test_a_project_page_shows_its_details_updates_and_repository(): void
    {
        $repo = GithubRepository::query()->create([
            'github_id' => 42,
            'name' => 'outil',
            'full_name' => 'exemple/outil',
            'html_url' => 'https://github.com/exemple/outil',
            'languages' => ['PHP' => 300, 'TypeScript' => 100],
            'stargazers_count' => 3,
        ]);
        $project = $this->project('Outil', [
            'github_repository_id' => $repo->id,
            'description' => "## Contexte\n\nTexte <script>alert(1)</script>",
            'objectives' => '- Simplifier',
            'repository_url' => 'https://exemple.test/ignore',
        ]);
        $project->updates()->create(['version' => '1.0', 'title' => 'Première version', 'published_at' => now()->subDay()]);
        $project->updates()->create(['title' => 'À venir', 'published_at' => now()->addWeek()]);

        $this->get('/projets/outil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/show')
                ->where('project.name', 'Outil')
                ->where('project.description_html', fn (string $html) => str_contains($html, 'Contexte') && ! str_contains($html, '<script'))
                ->where('project.objectives_html', fn (string $html) => str_contains($html, '<li>Simplifier</li>'))
                // Le dépôt lié l'emporte sur l'adresse saisie à la main.
                ->where('project.repository_url', 'https://github.com/exemple/outil')
                ->where('repository.languages', [['name' => 'PHP', 'percent' => 75], ['name' => 'TypeScript', 'percent' => 25]])
                ->has('updates', 1)
                ->where('updates.0.title', 'Première version'));
    }

    public function test_unpublished_or_deleted_projects_are_not_reachable(): void
    {
        $this->project('Brouillon', ['status' => PublicationStatus::Draft]);
        $this->project('Supprimé')->delete();

        $this->get('/projets/brouillon')->assertNotFound();
        $this->get('/projets/supprime')->assertNotFound();
        $this->get('/projets/inconnu')->assertNotFound();
    }

    public function test_linked_private_docs_are_only_listed_for_the_administrator(): void
    {
        $project = $this->project('Outil');
        $doc = fn (string $title, Visibility $visibility): Documentation => Documentation::query()->create([
            'title' => $title,
            'body_md' => 'Texte',
            'visibility' => $visibility,
            'status' => PublicationStatus::Published,
        ]);
        $project->documentations()->attach([$doc('Publique', Visibility::Public)->id, $doc('Privée', Visibility::Private)->id]);

        $this->get('/projets/outil')->assertInertia(fn (Assert $page) => $page
            ->where('documentations', [['title' => 'Publique', 'href' => '/docs/general/publique']]));

        $this->actingAs(User::factory()->create())
            ->get('/projets/outil')->assertInertia(fn (Assert $page) => $page->has('documentations', 2));
    }

    public function test_home_featured_projects_link_to_their_page(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        DemoData::install();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('blocks.1.type', 'featured_projects')
            ->where('blocks.1.data.href', '/projets')
            ->where('blocks.1.data.items.0.href', '/projets/demo-portail-personnel'));

        $this->get('/projets/demo-script-de-sauvegarde')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('updates', 2)
            ->where('documentations.0.href', '/docs/demo-docker/demo-sauvegarder-volumes'));
    }
}
