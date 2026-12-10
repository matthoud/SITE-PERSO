<?php

namespace Tests\Feature\Space;

use App\Enums\CategoryScope;
use App\Models\Category;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    private function note(User $user, string $title, string $body = '', bool $pinned = false): Note
    {
        $note = new Note(['title' => $title, 'body_md' => $body, 'is_pinned' => $pinned]);
        $note->user()->associate($user);
        $note->save();

        return $note;
    }

    public function test_note_routes_are_protected_by_the_server(): void
    {
        $note = $this->note(User::factory()->create(), 'Secret');
        $routes = [
            ['get', '/espace/notes'], ['get', '/espace/notes/nouvelle'], ['post', '/espace/notes'],
            ['get', "/espace/notes/{$note->id}"], ['put', "/espace/notes/{$note->id}"],
            ['post', "/espace/notes/{$note->id}/epingler"], ['delete', "/espace/notes/{$note->id}"],
            ['get', '/admin/categories/note'],
        ];

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect('/login');
        }

        $this->actingAs(User::factory()->editor()->create());

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        $this->assertDatabaseHas('notes', ['id' => $note->id, 'deleted_at' => null, 'is_pinned' => false]);
    }

    public function test_a_note_of_another_account_is_never_reachable(): void
    {
        $other = $this->note(User::factory()->create(), 'Note d’un autre compte', 'motdepasse-proxmox');
        $mine = $this->note($me = User::factory()->create(), 'Ma note');

        $this->actingAs($me);
        $this->get('/espace/notes')->assertInertia(fn (Assert $page) => $page
            ->has('notes.data', 1)
            ->where('notes.data.0.id', $mine->id));
        $this->get('/espace/notes?q=proxmox')->assertInertia(fn (Assert $page) => $page->has('notes.data', 0));

        $this->get("/espace/notes/{$other->id}")->assertNotFound();
        $this->put("/espace/notes/{$other->id}", ['title' => 'Piratée'])->assertNotFound();
        $this->post("/espace/notes/{$other->id}/epingler")->assertNotFound();
        $this->delete("/espace/notes/{$other->id}")->assertNotFound();

        $this->assertDatabaseHas('notes', ['id' => $other->id, 'title' => 'Note d’un autre compte', 'is_pinned' => false, 'deleted_at' => null]);
    }

    public function test_notes_never_appear_on_public_pages(): void
    {
        $this->note(User::factory()->create(), 'Codes Wi-Fi du labo', 'clé-très-secrète');

        foreach (['/', '/docs', '/docs?q=secrète', '/portfolio', '/projets', '/services'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('clé-très-secrète', false)->assertDontSee('Codes Wi-Fi', false);
        }
    }

    public function test_a_note_is_created_edited_pinned_and_deleted(): void
    {
        $me = User::factory()->create();
        $category = Category::query()->create(['scope' => CategoryScope::Note, 'name' => 'Réseau', 'slug' => 'reseau']);
        $this->actingAs($me);

        $this->post('/espace/notes', ['title' => 'VLAN du labo', 'category_id' => $category->id, 'body_md' => 'VLAN **20** : serveurs', 'is_pinned' => false])
            ->assertSessionHasNoErrors();
        $note = Note::query()->sole();
        $this->assertSame($me->id, $note->user_id);

        $this->put("/espace/notes/{$note->id}", ['title' => 'VLAN du lycée', 'category_id' => null, 'body_md' => 'Texte', 'is_pinned' => false])
            ->assertRedirect("/espace/notes/{$note->id}");
        $this->assertSame('VLAN du lycée', $note->refresh()->title);
        $this->assertNull($note->category_id);

        $older = $this->note($me, 'Ancienne note');
        $this->post("/espace/notes/{$older->id}/epingler")->assertRedirect();
        $this->get('/espace/notes')->assertInertia(fn (Assert $page) => $page
            ->where('notes.data.0.id', $older->id)
            ->where('notes.data.0.is_pinned', true));

        $this->delete("/espace/notes/{$note->id}")->assertRedirect('/espace/notes');
        $this->assertSoftDeleted($note);
    }

    public function test_a_category_of_another_scope_is_refused(): void
    {
        $doc = Category::query()->create(['scope' => CategoryScope::Documentation, 'name' => 'Linux', 'slug' => 'linux']);

        $this->actingAs(User::factory()->create())
            ->post('/espace/notes', ['title' => 'Note', 'category_id' => $doc->id])
            ->assertSessionHasErrors('category_id');
        $this->assertSame(0, Note::query()->count());
    }
}
