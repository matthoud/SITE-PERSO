<?php

namespace Tests\Feature\Integrations;

use App\Enums\DataSource;
use App\Models\BotCommand;
use App\Models\BotStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DiscordBotLinkTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'secret-de-test-0123456789abcdef0123456789';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.discord_bot.secret' => self::SECRET]);
    }

    /**
     * Envoie un corps signé exactement comme le bot (HMAC de « horodatage.corps »).
     *
     * @param  array<string, mixed>  $payload
     */
    private function signed(string $endpoint, array $payload, ?int $timestamp = null, ?string $secret = null): TestResponse
    {
        $body = (string) json_encode($payload);
        $timestamp ??= now()->getTimestamp();
        $signature = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, $secret ?? self::SECRET);

        return $this->call('POST', "/api/integrations/discord/{$endpoint}", [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_PORTAL_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_PORTAL_SIGNATURE' => $signature,
        ], $body);
    }

    /**
     * @return array<string, mixed>
     */
    private function heartbeat(): array
    {
        return ['version' => '3.8.0', 'started_at' => now()->subHour()->toIso8601String(), 'guild_count' => 2, 'member_count' => 150, 'active_modules' => 14];
    }

    /**
     * @return array<string, mixed>
     */
    private function command(string $name, string $module = 'moderation'): array
    {
        return [
            'module' => $module,
            'name' => $name,
            'description' => "Commande {$name}",
            'permission' => 'Accessible à tous les membres.',
            'usage' => "{$name} [raison]",
            'options' => [['name' => 'raison', 'type' => 'texte, 300 caractères max.', 'description' => 'Raison']],
            'subcommands' => [],
        ];
    }

    public function test_a_signed_heartbeat_puts_the_bot_online(): void
    {
        $this->signed('heartbeat', $this->heartbeat())->assertNoContent();

        $status = BotStatus::query()->sole();
        $this->assertTrue($status->isLive());
        $this->assertSame('3.8.0', $status->version);
        $this->assertSame(150, $status->member_count);

        $this->get('/bot')->assertOk()->assertInertia(fn (Assert $page) => $page->where('status.state', 'online')->etc());

        $this->travel(4)->minutes();
        $this->assertSame('offline', $status->refresh()->state());
    }

    public function test_bad_signatures_and_old_timestamps_are_refused(): void
    {
        $this->signed('heartbeat', $this->heartbeat(), secret: str_repeat('z', 40))->assertUnauthorized();
        $this->signed('heartbeat', $this->heartbeat(), timestamp: now()->subMinutes(6)->getTimestamp())->assertUnauthorized();
        $this->signed('heartbeat', $this->heartbeat(), timestamp: now()->addMinutes(6)->getTimestamp())->assertUnauthorized();
        $this->postJson('/api/integrations/discord/heartbeat', $this->heartbeat())->assertUnauthorized();

        // Corps modifié après signature.
        $body = (string) json_encode($this->heartbeat());
        $ts = now()->getTimestamp();
        $this->call('POST', '/api/integrations/discord/heartbeat', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_PORTAL_TIMESTAMP' => (string) $ts,
            'HTTP_X_PORTAL_SIGNATURE' => 'sha256='.hash_hmac('sha256', $ts.'.'.$body, self::SECRET),
        ], str_replace('150', '999999', $body))->assertUnauthorized();

        $this->assertSame(0, BotStatus::query()->count());
    }

    public function test_without_secret_the_endpoints_do_not_exist(): void
    {
        config(['services.discord_bot.secret' => '']);
        $this->signed('heartbeat', $this->heartbeat(), secret: '')->assertNotFound();

        config(['services.discord_bot.secret' => 'trop-court']);
        $this->signed('heartbeat', $this->heartbeat(), secret: 'trop-court')->assertNotFound();
    }

    public function test_invalid_data_is_rejected(): void
    {
        $this->signed('heartbeat', [...$this->heartbeat(), 'guild_count' => -1])->assertUnprocessable();
        $this->signed('heartbeat', [...$this->heartbeat(), 'version' => '<script>'])->assertUnprocessable();
        $this->signed('commands', ['commands' => []])->assertUnprocessable();
        $this->signed('commands', ['commands' => [[...$this->command('/ban'), 'html' => 'x']]])->assertUnprocessable();
        $this->signed('commands', ['commands' => [$this->command('ban sans barre')]])->assertUnprocessable();
        $this->signed('commands', ['commands' => [$this->command('/ban'), $this->command('/ban')]])->assertUnprocessable();
    }

    public function test_the_route_is_rate_limited(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->signed('heartbeat', $this->heartbeat())->assertNoContent();
        }

        $this->signed('heartbeat', $this->heartbeat())->assertTooManyRequests();
    }

    public function test_commands_are_synchronised_without_losing_manual_ones(): void
    {
        $imported = BotCommand::query()->create(['module' => 'moderation', 'name' => '/ban', 'description' => 'Ancienne', 'source' => DataSource::Manual, 'position' => 7]);
        BotCommand::query()->create(['module' => 'divers', 'name' => '/manuelle', 'description' => 'Saisie', 'source' => DataSource::Manual]);
        BotCommand::query()->create(['module' => 'fun', 'name' => '/retiree', 'description' => 'Plus dans le bot', 'source' => DataSource::Bot]);

        $sub = [...$this->command('/role', 'administration'), 'usage' => null, 'options' => [], 'subcommands' => [
            ['name' => '/role add', 'description' => 'Ajoute un rôle.', 'usage' => '/role add role', 'options' => [['name' => 'role', 'type' => 'rôle, obligatoire', 'description' => 'Rôle']]],
        ]];

        $this->signed('commands', ['commands' => [$this->command('/ban'), $sub]])
            ->assertOk()
            ->assertExactJson(['created' => 1, 'updated' => 1, 'removed' => 1]);

        $ban = $imported->refresh();
        $this->assertSame(DataSource::Bot, $ban->source);
        $this->assertSame('Commande /ban', $ban->description);
        $this->assertSame(7, $ban->position);
        $this->assertSame('/ban [raison]', $ban->options['usage'] ?? null);
        $this->assertNotNull($ban->synced_at);
        $this->assertSame('/role add', BotCommand::query()->where('name', '/role')->sole()->options['subcommands'][0]['name'] ?? null);
        $this->assertSame(['/ban', '/manuelle', '/role'], BotCommand::query()->orderBy('name')->pluck('name')->all());

        $this->get('/bot/commandes')->assertOk()->assertInertia(fn (Assert $page) => $page->has('modules', 3));
    }

    public function test_the_admin_sees_whether_the_link_is_configured(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/bot')
            ->assertInertia(fn (Assert $page) => $page->where('status.link_configured', true)->where('status.state', 'unknown'))
            ->assertDontSee(self::SECRET, false);

        config(['services.discord_bot.secret' => null]);
        $this->actingAs($admin)->get('/admin/bot')
            ->assertInertia(fn (Assert $page) => $page->where('status.link_configured', false));
    }
}
