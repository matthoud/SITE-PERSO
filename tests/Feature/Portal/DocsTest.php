<?php

namespace Tests\Feature\Portal;

use App\Enums\CategoryScope;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Category;
use App\Models\Documentation;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocsTest extends TestCase
{
    use RefreshDatabase;

    private function category(string $name, string $slug, ?Category $parent = null): Category
    {
        return Category::query()->create([
            'scope' => CategoryScope::Documentation,
            'name' => $name,
            'slug' => $slug,
            'parent_id' => $parent?->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function doc(string $title, string $slug, ?Category $category, array $attributes = []): Documentation
    {
        return Documentation::query()->create([
            'category_id' => $category?->id,
            'title' => $title,
            'slug' => $slug,
            'body_md' => "## Première partie\n\nTexte.\n\n### Détail\n\n## Seconde partie\n\nFin.",
            'visibility' => Visibility::Public,
            'status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
            ...$attributes,
        ]);
    }

    public function test_the_library_lists_the_tree_and_the_latest_docs(): void
    {
        $linux = $this->category('Linux', 'linux');
        $debian = $this->category('Debian', 'debian', $linux);
        $this->category('Vide', 'vide');
        $this->doc('Durcir SSH', 'durcir-ssh', $debian);
        $this->doc('Sans catégorie', 'sans-categorie', null);

        $this->get('/docs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('docs/index')
                ->where('results', null)
                ->has('latest', 2)
                // La catégorie vide est masquée ; Linux n'apparaît que par sa sous-catégorie.
                ->has('tree', 2)
                ->where('tree.0.name', 'Linux')
                ->where('tree.0.children.0.docs.0.href', '/docs/debian/durcir-ssh')
                ->where('tree.1.name', 'Général')
                ->where('tree.1.docs.0.href', '/docs/general/sans-categorie'));
    }

    public function test_a_doc_page_has_its_rendered_content_and_table_of_contents(): void
    {
        $proxmox = $this->category('Proxmox', 'proxmox');
        $doc = $this->doc('Créer un conteneur', 'creer-conteneur', $proxmox);
        $doc->tags()->attach(Tag::query()->create(['name' => 'LXC', 'slug' => 'lxc']));
        $this->doc('Sauvegarder', 'sauvegarder', $proxmox, ['position' => 2]);

        $this->get('/docs/proxmox/creer-conteneur')
            ->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertInertia(fn (Assert $page) => $page
                ->component('docs/show')
                ->where('seo.title', 'Créer un conteneur')
                ->where('doc.toc', [
                    ['id' => 'premiere-partie', 'text' => 'Première partie', 'level' => 2],
                    ['id' => 'detail', 'text' => 'Détail', 'level' => 3],
                    ['id' => 'seconde-partie', 'text' => 'Seconde partie', 'level' => 2],
                ])
                ->where('doc.html', fn (string $html) => str_contains($html, '<h2 id="premiere-partie">'))
                ->where('doc.tags', ['LXC'])
                ->where('doc.breadcrumb.0.href', '/docs/proxmox')
                ->where('previous', null)
                ->where('next.href', '/docs/proxmox/sauvegarder'));
    }

    public function test_raw_html_and_dangerous_links_are_removed(): void
    {
        $doc = $this->doc('XSS', 'xss', null, [
            'body_md' => "<script>alert(1)</script>\n\n[lien](javascript:alert(1))\n\n<img src=x onerror=alert(1)>",
        ]);

        $html = (string) $doc->body_html;
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('onerror', $html);
    }

    public function test_a_private_doc_is_only_visible_to_the_administrator(): void
    {
        $proxmox = $this->category('Proxmox', 'proxmox');
        $this->doc('Note privée', 'note-privee', $proxmox, ['visibility' => Visibility::Private]);

        // Invité : ni la page, ni l'arbre, ni la liste.
        $this->get('/docs/proxmox/note-privee')->assertNotFound();
        $this->get('/docs/proxmox')->assertNotFound();
        $this->get('/docs')->assertInertia(fn (Assert $page) => $page->has('tree', 0)->has('latest', 0));

        // Un éditeur n'est pas administrateur.
        $this->actingAs(User::factory()->editor()->create())
            ->get('/docs/proxmox/note-privee')->assertNotFound();

        $this->actingAs(User::factory()->create())
            ->get('/docs/proxmox/note-privee')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page->where('doc.is_private', true));
    }

    public function test_drafts_and_scheduled_docs_are_not_published(): void
    {
        $this->doc('Brouillon', 'brouillon', null, ['status' => PublicationStatus::Draft, 'published_at' => null]);
        $this->doc('Plus tard', 'plus-tard', null, ['published_at' => now()->addWeek()]);

        $this->get('/docs/general/brouillon')->assertNotFound();
        $this->get('/docs/general/plus-tard')->assertNotFound();
        $this->get('/docs/general')->assertNotFound();
    }

    public function test_an_old_category_url_redirects_to_the_canonical_one(): void
    {
        $docker = $this->category('Docker', 'docker');
        $this->doc('Volumes', 'volumes', $docker);

        $this->get('/docs/general/volumes')->assertMovedPermanently()->assertRedirect('/docs/docker/volumes');
        $this->get('/docs/ancienne-categorie/volumes')->assertMovedPermanently()->assertRedirect('/docs/docker/volumes');
        $this->get('/docs/docker/inexistante')->assertNotFound();
    }

    public function test_a_category_page_lists_its_docs_and_parents(): void
    {
        $linux = $this->category('Linux', 'linux');
        $debian = $this->category('Debian', 'debian', $linux);
        $this->doc('Durcir SSH', 'durcir-ssh', $debian);

        $this->get('/docs/debian')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('docs/category')
                ->where('category.name', 'Debian')
                ->where('category.breadcrumb', [
                    ['name' => 'Linux', 'href' => '/docs/linux'],
                    ['name' => 'Debian', 'href' => '/docs/debian'],
                ])
                ->has('docs', 1));

        // Une catégorie parente sans documentation directe reste accessible par ses enfants.
        $this->get('/docs/linux')->assertOk()->assertInertia(fn (Assert $page) => $page->has('docs', 0));
    }

    public function test_the_docs_section_is_in_the_menu_and_on_the_home_page(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $this->doc('Une procédure', 'une-procedure', $this->category('Réseau', 'reseau'));
        $this->doc('Note privée', 'note-privee', null, ['visibility' => Visibility::Private]);

        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('site.sections', fn ($sections) => collect($sections)->contains('href', '/docs'))
            // L'accueil reste public : la note privée n'y figure pas, même pour l'administrateur.
            ->where('blocks', function ($blocks): bool {
                $docs = collect($blocks)->firstWhere('type', 'latest_documentations');

                return $docs !== null
                    && $docs['data']['href'] === '/docs'
                    && collect($docs['data']['items'])->pluck('href')->all() === ['/docs/reseau/une-procedure'];
            }));
    }
}
