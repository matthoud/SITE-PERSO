<?php

namespace Tests\Feature\Admin;

use App\Enums\DataSource;
use App\Enums\PublicationStatus;
use App\Models\BotCommand;
use App\Models\BotFeature;
use App\Models\BotProfile;
use App\Models\BotRelease;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BotAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_bot_route_is_protected_by_the_server(): void
    {
        $feature = BotFeature::query()->create(['module' => 'logs', 'title' => 'Logs', 'status' => PublicationStatus::Published]);
        $command = BotCommand::query()->create(['module' => 'logs', 'name' => '/logs']);
        $release = BotRelease::query()->create(['version' => 'V1.0.0', 'status' => PublicationStatus::Published]);
        $routes = [
            ['get', '/admin/bot'], ['put', '/admin/bot'],
            ['get', '/admin/bot/modules'], ['post', '/admin/bot/modules'], ['put', "/admin/bot/modules/{$feature->id}"], ['delete', "/admin/bot/modules/{$feature->id}"],
            ['get', '/admin/bot/commandes'], ['post', '/admin/bot/commandes'], ['put', "/admin/bot/commandes/{$command->id}"], ['delete', "/admin/bot/commandes/{$command->id}"],
            ['get', '/admin/bot/versions'], ['get', '/admin/bot/versions/nouvelle'], ['post', '/admin/bot/versions'],
            ['get', "/admin/bot/versions/{$release->id}"], ['put', "/admin/bot/versions/{$release->id}"], ['delete', "/admin/bot/versions/{$release->id}"],
        ];

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect('/login');
        }

        $this->actingAs(User::factory()->editor()->create());

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        $this->assertModelExists($feature);
        $this->assertModelExists($command);
        $this->assertModelExists($release);
    }

    public function test_the_profile_is_edited_and_shown_publicly(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put('/admin/bot', ['description' => 'Bot du serveur.', 'objectives' => '- Modérer', 'invite_url' => 'http://exemple.test'])
            ->assertSessionHasErrors('invite_url');

        $this->put('/admin/bot', ['description' => 'Bot du serveur.', 'objectives' => '- Modérer', 'invite_url' => 'https://discord.com/oauth2/authorize?client_id=1'])
            ->assertRedirect('/admin/bot');
        $this->assertSame(1, BotProfile::query()->count());

        $this->get('/bot')->assertInertia(fn (Assert $page) => $page
            ->where('profile.description', 'Bot du serveur.')
            ->where('profile.invite_url', 'https://discord.com/oauth2/authorize?client_id=1'));
    }

    public function test_modules_require_a_unique_key_unless_upcoming(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/bot/modules', ['title' => 'Modération', 'module' => '', 'status' => 'published', 'is_upcoming' => false])
            ->assertSessionHasErrors(['module' => 'La clé du module est obligatoire, sauf pour une fonctionnalité à venir.']);
        $this->post('/admin/bot/modules', ['title' => 'Modération', 'module' => 'moderation', 'status' => 'published', 'requires_activation' => true])
            ->assertRedirect('/admin/bot/modules');
        $this->post('/admin/bot/modules', ['title' => 'Autre', 'module' => 'moderation', 'status' => 'published'])
            ->assertSessionHasErrors('module');
        $this->post('/admin/bot/modules', ['title' => 'Patchnotes', 'module' => '', 'status' => 'published', 'is_upcoming' => true, 'requires_activation' => true])
            ->assertRedirect();

        $upcoming = BotFeature::query()->where('is_upcoming', true)->sole();
        $this->assertNull($upcoming->module);
        $this->assertFalse($upcoming->requires_activation);

        $this->get('/bot')->assertInertia(fn (Assert $page) => $page
            ->where('modules.0.key', 'moderation')
            ->where('modules.0.requires_activation', true)
            ->where('upcoming.0.title', 'Patchnotes'));
    }

    public function test_editing_a_command_keeps_its_subcommands(): void
    {
        $command = BotCommand::query()->create([
            'module' => 'gaming', 'name' => '/game', 'description' => 'Jeux', 'source' => DataSource::Manual,
            'options' => ['permission' => null, 'usage' => '/game', 'options' => [], 'subcommands' => [['name' => 'add', 'description' => 'Ajoute', 'usage' => null, 'options' => []]]],
        ]);
        $this->actingAs(User::factory()->create());

        $this->put("/admin/bot/commandes/{$command->id}", [
            'name' => '/game', 'module' => 'gaming', 'description' => 'Suivi des jeux', 'usage' => '/game action',
            'options' => [['name' => 'jeu', 'type' => 'texte, obligatoire', 'description' => 'Nom du jeu']],
        ])->assertRedirect();

        $command->refresh();
        $this->assertSame('Suivi des jeux', $command->description);
        $this->assertSame('/game action', $command->options['usage'] ?? null);
        $this->assertSame('jeu', $command->options['options'][0]['name'] ?? null);
        $this->assertCount(1, $command->options['subcommands'] ?? []);

        $this->post('/admin/bot/commandes', ['name' => '/game', 'module' => 'gaming'])->assertSessionHasErrors('name');
        $this->post('/admin/bot/commandes', ['name' => '/ping', 'module' => 'Utilitaires !'])->assertSessionHasErrors('module');
        $this->post('/admin/bot/commandes', ['name' => '/ping', 'module' => 'utilitaires', 'description' => 'Latence'])->assertRedirect();
        $this->assertSame(DataSource::Manual, BotCommand::query()->where('name', '/ping')->sole()->source);

        $this->get('/admin/bot/commandes?module=gaming')->assertInertia(fn (Assert $page) => $page
            ->component('admin/bot/commands')->has('commands', 1)->where('commands.0.subcommands_count', 1));
    }

    public function test_releases_are_written_and_drafts_stay_hidden(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/bot/versions', ['version' => 'V3.8.0', 'title' => 'Patchnotes', 'notes_md' => "## Ajouts\n\n- Commande /patchnote", 'released_at' => '2026-12-10T12:00', 'status' => 'draft'])
            ->assertRedirect();
        $release = BotRelease::query()->sole();
        $this->assertSame(DataSource::Manual, $release->source);

        $this->get('/bot/evolutions')->assertInertia(fn (Assert $page) => $page->has('releases', 0));

        $this->put("/admin/bot/versions/{$release->id}", ['version' => 'V3.8.0', 'notes_md' => '## Ajouts', 'released_at' => '2026-12-10T12:00', 'status' => 'published'])
            ->assertRedirect("/admin/bot/versions/{$release->id}");
        $this->get('/bot/evolutions')->assertInertia(fn (Assert $page) => $page->where('releases.0.version', 'V3.8.0'));

        $this->post('/admin/bot/versions', ['version' => 'V3.8.0', 'status' => 'draft'])->assertSessionHasErrors('version');

        $this->delete("/admin/bot/versions/{$release->id}")->assertRedirect('/admin/bot/versions');
        $this->assertModelMissing($release);
    }
}
