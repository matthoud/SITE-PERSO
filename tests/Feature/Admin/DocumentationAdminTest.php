<?php

namespace Tests\Feature\Admin;

use App\Enums\CategoryScope;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Category;
use App\Models\Documentation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentationAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Créer un conteneur',
            'slug' => '',
            'category_id' => null,
            'excerpt' => 'Résumé',
            'body_md' => "## Étape\n\nTexte",
            'visibility' => 'public',
            'status' => 'published',
            'published_at' => '',
            'tags' => ['Proxmox', 'LXC'],
            'seo_title' => '',
            'seo_description' => '',
            ...$overrides,
        ];
    }

    public function test_every_admin_route_is_protected_by_the_server(): void
    {
        $doc = Documentation::query()->create(['title' => 'Doc', 'body_md' => 'x']);
        $routes = [
            ['get', '/espace'], ['get', '/espace/docs'], ['get', '/admin/docs'], ['get', '/admin/docs/nouvelle'],
            ['post', '/admin/docs'], ['get', "/admin/docs/{$doc->id}"], ['put', "/admin/docs/{$doc->id}"],
            ['delete', "/admin/docs/{$doc->id}"], ['post', '/admin/markdown/apercu'], ['get', '/admin/categories/doc'],
            ['post', '/admin/categories/doc'],
        ];

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect('/login');
        }

        $this->actingAs(User::factory()->editor()->create());

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        $this->assertDatabaseHas('documentations', ['id' => $doc->id, 'deleted_at' => null]);
    }

    public function test_the_old_dashboard_address_redirects_to_the_private_space(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')->assertRedirect('/espace');
        $this->get('/espace')->assertOk()->assertInertia(fn (Assert $page) => $page->component('space/dashboard'));
    }

    public function test_an_admin_creates_a_documentation_with_tags(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/admin/docs', $this->payload());

        $doc = Documentation::query()->with('tags')->sole();
        $response->assertRedirect("/admin/docs/{$doc->id}");
        $this->assertSame('creer-un-conteneur', $doc->slug);
        $this->assertSame($admin->id, $doc->author_id);
        $this->assertNotNull($doc->published_at);
        $this->assertStringContainsString('<h2 id="etape">', (string) $doc->body_html);
        $this->assertSame(['LXC', 'Proxmox'], $doc->tags->pluck('name')->sort()->values()->all());
        $this->get('/docs/general/creer-un-conteneur')->assertOk();
    }

    public function test_validation_messages_are_in_french(): void
    {
        Documentation::query()->create(['title' => 'Existante', 'slug' => 'existante', 'body_md' => 'x']);

        $this->actingAs($this->admin())
            ->post('/admin/docs', $this->payload(['title' => '', 'slug' => 'Mauvaise Adresse', 'visibility' => 'secret']))
            ->assertSessionHasErrors([
                'title' => 'Le champ titre est obligatoire.',
                'slug' => "L'adresse ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.",
            ])
            ->assertSessionHasErrors('visibility');

        $this->post('/admin/docs', $this->payload(['slug' => 'existante']))->assertSessionHasErrors('slug');
        $this->post('/admin/docs', $this->payload(['category_id' => Category::query()->create(['scope' => CategoryScope::Project, 'name' => 'Projet', 'slug' => 'projet'])->id]))
            ->assertSessionHasErrors('category_id');
    }

    public function test_an_update_keeps_the_previous_version_which_can_be_restored(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/docs', $this->payload());
        $doc = Documentation::query()->sole();

        // Changer seulement la visibilité ne crée pas de version.
        $this->put("/admin/docs/{$doc->id}", $this->payload(['slug' => $doc->slug, 'visibility' => 'private']))->assertRedirect();
        $this->assertSame(0, $doc->revisions()->count());

        $this->put("/admin/docs/{$doc->id}", $this->payload(['slug' => $doc->slug, 'title' => 'Nouveau titre', 'body_md' => 'Nouveau texte', 'tags' => []]));
        $doc->refresh();
        $this->assertSame('Nouveau titre', $doc->title);
        $this->assertSame(0, $doc->tags()->count());
        $revision = $doc->revisions()->sole();
        $this->assertSame('Créer un conteneur', $revision->title);

        $this->get("/admin/docs/{$doc->id}")->assertInertia(fn (Assert $page) => $page
            ->component('admin/docs/form')
            ->where('doc.title', 'Nouveau titre')
            ->has('revisions', 1));

        $this->post("/admin/docs/{$doc->id}/versions/{$revision->id}")->assertRedirect();
        $doc->refresh();
        $this->assertSame('Créer un conteneur', $doc->title);
        $this->assertStringContainsString('Étape', (string) $doc->body_md);
        $this->assertSame(2, $doc->revisions()->count());
    }

    public function test_a_revision_of_another_documentation_cannot_be_restored(): void
    {
        $this->actingAs($this->admin())->post('/admin/docs', $this->payload());
        $this->post('/admin/docs', $this->payload(['title' => 'Autre']));
        [$first, $second] = Documentation::query()->orderBy('id')->get()->all();
        $this->put("/admin/docs/{$second->id}", $this->payload(['title' => 'Autre modifiée', 'slug' => $second->slug]));
        $revision = $second->revisions()->sole();

        $this->post("/admin/docs/{$first->id}/versions/{$revision->id}")->assertNotFound();
    }

    public function test_a_draft_has_no_publication_date_and_deleting_is_reversible(): void
    {
        $this->actingAs($this->admin())->post('/admin/docs', $this->payload(['status' => 'draft', 'published_at' => '2026-01-01T10:00']));
        $doc = Documentation::query()->sole();
        $this->assertNull($doc->published_at);
        $this->assertSame(PublicationStatus::Draft, $doc->status);

        $this->delete("/admin/docs/{$doc->id}")->assertRedirect('/admin/docs');
        $this->assertSoftDeleted($doc);
    }

    public function test_the_list_filters_documentations(): void
    {
        Documentation::query()->create(['title' => 'Publiée', 'body_md' => 'x', 'status' => PublicationStatus::Published]);
        Documentation::query()->create(['title' => 'Brouillon', 'body_md' => 'x']);
        Documentation::query()->create(['title' => 'Secrète', 'body_md' => 'x', 'status' => PublicationStatus::Published, 'visibility' => Visibility::Private]);

        $this->actingAs($this->admin());
        $this->get('/admin/docs')->assertInertia(fn (Assert $page) => $page->has('docs.data', 3));
        $this->get('/admin/docs?status=draft')->assertInertia(fn (Assert $page) => $page->has('docs.data', 1)->where('docs.data.0.title', 'Brouillon'));
        $this->get('/admin/docs?visibility=private')->assertInertia(fn (Assert $page) => $page->has('docs.data', 1)->where('docs.data.0.state.value', 'published'));
        $this->get('/admin/docs?q=publi')->assertInertia(fn (Assert $page) => $page->has('docs.data', 1));
        $this->get('/espace/docs')->assertInertia(fn (Assert $page) => $page->where('groups.0.docs.0.title', 'Secrète'));
    }

    public function test_the_preview_uses_the_public_renderer(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/admin/markdown/apercu', ['markdown' => "# Titre\n\n<script>alert(1)</script>[x](javascript:alert(1))"])
            ->assertOk()
            ->assertJsonPath('html', fn (string $html) => str_contains($html, '<h1>Titre</h1>') && ! str_contains($html, '<script') && ! str_contains($html, 'javascript:'));
    }
}
