<?php

namespace Tests\Feature\Portal;

use App\Enums\DataSource;
use App\Enums\PublicationStatus;
use App\Models\BotCommand;
use App\Models\BotFeature;
use App\Models\BotProfile;
use App\Models\BotRelease;
use App\Models\BotStatus;
use Database\Seeders\BotImportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BotTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_bot_import_loads_the_real_data_once(): void
    {
        $this->seed(BotImportSeeder::class);

        $this->assertSame(63, BotCommand::query()->count());
        $this->assertSame(14, BotFeature::query()->count());
        $this->assertSame(8, BotRelease::query()->count());
        $this->assertDatabaseHas('bot_releases', ['version' => '3.7.0', 'source' => DataSource::Manual->value]);
        $this->assertStringStartsWith('Bot Discord communautaire', (string) BotProfile::query()->value('description'));
        $this->assertNull(BotProfile::query()->value('invite_url'));

        // Une correction faite ensuite n'est jamais écrasée par une nouvelle exécution.
        BotRelease::query()->where('version', '3.7.0')->update(['title' => 'Corrigé']);
        $this->seed(BotImportSeeder::class);

        $this->assertSame(63, BotCommand::query()->count());
        $this->assertDatabaseHas('bot_releases', ['version' => '3.7.0', 'title' => 'Corrigé']);
    }

    public function test_the_import_file_contains_no_secret_or_internal_address(): void
    {
        $json = (string) file_get_contents(database_path('data/bot-import.json'));

        $this->assertDoesNotMatchRegularExpression('/DISCORD_TOKEN|DATABASE_URL|PORTAL_SECRET|postgres(ql)?:\/\//i', $json);
        $this->assertDoesNotMatchRegularExpression('/\b(10|127|192\.168|172\.(1[6-9]|2\d|3[01]))\.\d+\.\d+/', $json);
    }

    public function test_the_presentation_page_lists_modules_status_and_latest_versions(): void
    {
        $this->seed(BotImportSeeder::class);
        BotFeature::query()->create(['title' => 'Patchnotes', 'is_upcoming' => true, 'status' => PublicationStatus::Published]);
        BotRelease::query()->create(['version' => '4.0.0', 'title' => 'Brouillon', 'status' => PublicationStatus::Draft, 'released_at' => now()]);

        $this->get('/bot')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('bot/index')
                ->where('seo.title', 'Bot Discord')
                ->where('status.state', 'unknown')
                ->where('counts', ['commands' => 63, 'modules' => 14, 'releases' => 8])
                ->has('modules', 14)
                ->where('modules.0.key', 'administration')
                ->where('modules.0.commands_count', 10)
                ->where('modules.7.requires_activation', true)
                ->has('upcoming', 1)
                ->where('upcoming.0.title', 'Patchnotes')
                ->has('releases', 3)
                ->where('releases.0.version', '3.7.0'));
    }

    public function test_the_status_comes_from_the_last_heartbeat(): void
    {
        BotStatus::query()->create([
            'is_online' => true,
            'version' => '3.7.0',
            'started_at' => now()->subHours(5),
            'guild_count' => 4,
            'member_count' => 120,
            'last_heartbeat_at' => now()->subMinute(),
        ]);

        $this->get('/bot')->assertInertia(fn (Assert $page) => $page
            ->where('status.state', 'online')
            ->where('status.guild_count', 4)
            ->whereNot('status.online_since', null));

        // Sans signal depuis plus de 3 minutes, le bot est considéré hors ligne.
        $this->travel(5)->minutes();

        $this->get('/bot')->assertInertia(fn (Assert $page) => $page
            ->where('status.state', 'offline')
            ->where('status.online_since', null));
    }

    public function test_the_commands_page_groups_commands_by_module(): void
    {
        $this->seed(BotImportSeeder::class);

        $this->get('/bot/commandes')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('bot/commands')
                ->where('total', 63)
                ->has('modules', 14)
                ->where('modules.0.title', 'Administration')
                ->where('modules.0.commands.0.name', '/announce')
                ->where('modules.0.commands.0.permission', 'Réservée aux membres ayant : Gérer le serveur.')
                ->where('modules.12.key', 'flux-rss')
                ->has('modules.12.commands.0.subcommands', 14));
    }

    public function test_the_history_lists_published_versions_with_safe_notes(): void
    {
        BotRelease::query()->create([
            'version' => '1.0.0',
            'title' => 'Première version',
            'notes_md' => "- Ajout de **/ping**\n\n<script>alert(1)</script>",
            'released_at' => now()->subYear(),
            'status' => PublicationStatus::Published,
        ]);
        BotRelease::query()->create(['version' => '1.1.0', 'status' => PublicationStatus::Draft]);

        $this->get('/bot/evolutions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('bot/releases')
                ->has('releases', 1)
                ->where('releases.0.notes_html', fn (string $html) => str_contains($html, '<strong>/ping</strong>') && ! str_contains($html, '<script')));
    }

    public function test_the_bot_section_is_in_the_menu(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('site.sections', fn ($sections) => collect($sections)->contains('href', '/bot')));
    }
}
