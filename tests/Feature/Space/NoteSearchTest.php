<?php

namespace Tests\Feature\Space;

use App\Enums\CategoryScope;
use App\Models\Category;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * L'index FULLTEXT d'InnoDB ne voit pas les lignes d'une transaction non validée :
 * ces tests valident réellement leurs écritures (DatabaseMigrations).
 */
class NoteSearchTest extends TestCase
{
    use DatabaseMigrations;

    private function note(User $user, string $title, string $body = ''): Note
    {
        $note = new Note(['title' => $title, 'body_md' => $body]);
        $note->user()->associate($user);
        $note->save();

        return $note;
    }

    public function test_search_and_category_filter(): void
    {
        $me = User::factory()->create();
        $category = Category::query()->create(['scope' => CategoryScope::Note, 'name' => 'Système', 'slug' => 'systeme']);
        $a = $this->note($me, 'Sauvegardes', 'Planifier les sauvegardes Proxmox chaque nuit');
        $a->update(['category_id' => $category->id]);
        $this->note($me, 'Courses', 'Acheter un câble');
        // Même texte dans la note d'un autre compte : jamais trouvé.
        $this->note(User::factory()->create(), 'Sauvegardes du voisin', 'Planifier les sauvegardes Proxmox');

        $this->actingAs($me);
        $this->get('/espace/notes?q=proxmox')->assertInertia(fn (Assert $page) => $page
            ->has('notes.data', 1)->where('notes.data.0.title', 'Sauvegardes'));
        $this->get("/espace/notes?category={$category->id}")->assertInertia(fn (Assert $page) => $page
            ->has('notes.data', 1)->where('notes.data.0.category', 'Système'));
        $this->get('/espace/notes?category=aucune')->assertInertia(fn (Assert $page) => $page
            ->has('notes.data', 1)->where('notes.data.0.title', 'Courses'));
    }
}
