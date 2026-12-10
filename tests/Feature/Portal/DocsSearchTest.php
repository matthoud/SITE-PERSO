<?php

namespace Tests\Feature\Portal;

use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Documentation;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * L'index FULLTEXT d'InnoDB ne voit pas les lignes d'une transaction non validée :
 * ces tests écrivent réellement en base au lieu d'utiliser RefreshDatabase.
 */
class DocsSearchTest extends TestCase
{
    use DatabaseMigrations;

    private function doc(string $title, string $body, Visibility $visibility = Visibility::Public): void
    {
        Documentation::query()->create([
            'title' => $title,
            'body_md' => $body,
            'visibility' => $visibility,
            'status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }

    public function test_search_finds_words_in_the_content_and_hides_private_docs(): void
    {
        $this->doc('Créer un conteneur', 'Le conteneur LXC est créé depuis Proxmox.');
        $this->doc('Durcir SSH', 'Désactiver la connexion root.');
        $this->doc('Inventaire', 'Liste des conteneurs Proxmox internes.', Visibility::Private);

        $this->get('/docs?q=proxmox')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('query', 'proxmox')
                ->has('results', 1)
                ->where('results.0.title', 'Créer un conteneur')
                ->where('seo.title', 'Recherche « proxmox » · Documentations'));

        // Préfixe : « conten » trouve « conteneur ».
        $this->get('/docs?q=conten')->assertInertia(fn (Assert $page) => $page->has('results', 1));
        $this->get('/docs?q=introuvable')->assertInertia(fn (Assert $page) => $page->has('results', 0));
        // Mots trop courts pour l'index : recherche dans le titre.
        $this->get('/docs?q=SSH')->assertInertia(fn (Assert $page) => $page->where('results.0.title', 'Durcir SSH'));
    }
}
