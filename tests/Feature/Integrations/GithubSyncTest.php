<?php

namespace Tests\Feature\Integrations;

use App\Enums\ProjectState;
use App\Enums\PublicationStatus;
use App\Models\GithubRepository;
use App\Models\Project;
use App\Models\User;
use App\Services\Github\GithubSync;
use App\Support\SiteSettings;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GithubSyncTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<list<array<string, mixed>>> pages renvoyées par la liste des dépôts */
    private array $pages = [[]];

    private ?PromiseInterface $failure = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['portal.github.username' => 'compte-test', 'services.github.token' => null]);

        // Une seule simulation (un second Http::fake ne remplacerait pas la première).
        Http::fake(function (Request $request): PromiseInterface {
            if ($this->failure !== null) {
                return $this->failure;
            }
            if (str_contains($request->url(), '/languages')) {
                return Http::response(['PHP' => 9000, 'TypeScript' => 1000]);
            }
            if (str_contains($request->url(), 'api.github.com/users/compte-test/repos')) {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

                return Http::response($this->pages[(int) ($query['page'] ?? 1) - 1] ?? []);
            }

            return Http::response(['message' => 'Not Found'], 404);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function repo(int $id, string $name, array $overrides = []): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'full_name' => "compte-test/{$name}",
            'description' => "Dépôt {$name}",
            'html_url' => "https://github.com/compte-test/{$name}",
            'homepage' => null,
            'language' => 'PHP',
            'stargazers_count' => 2,
            'archived' => false,
            'fork' => false,
            'private' => false,
            'visibility' => 'public',
            'pushed_at' => '2026-12-01T10:00:00Z',
            ...$overrides,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $repos
     */
    private function fakeGithub(array $repos): void
    {
        $this->pages = [$repos];
    }

    public function test_only_public_non_fork_repositories_are_cached(): void
    {
        $this->fakeGithub([
            $this->repo(1, 'portail'),
            $this->repo(2, 'secret', ['private' => true, 'visibility' => 'private']),
            $this->repo(3, 'interne', ['visibility' => 'internal']),
            $this->repo(4, 'copie', ['fork' => true]),
            $this->repo(5, 'piege', ['html_url' => 'https://exemple.test/piege']),
            $this->repo(6, 'site', ['homepage' => 'javascript:alert(1)']),
        ]);

        $this->artisan('portal:sync-github')->assertSuccessful();

        $this->assertSame(['compte-test/portail', 'compte-test/site'], GithubRepository::query()->orderBy('name')->pluck('full_name')->all());
        $repo = GithubRepository::query()->where('github_id', 1)->sole();
        $this->assertSame(['PHP' => 9000, 'TypeScript' => 1000], $repo->languages);
        $this->assertNotNull($repo->synced_at);
        $this->assertNull(GithubRepository::query()->where('github_id', 6)->value('homepage'));

        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'users/compte-test/repos') && str_contains($r->url(), 'type=owner') && ! $r->hasHeader('Authorization'));
        Http::assertNotSent(fn (Request $r): bool => str_contains($r->url(), 'secret/languages'));
    }

    public function test_the_token_is_sent_to_github_only(): void
    {
        config(['services.github.token' => 'jeton-de-test-123']);
        $this->fakeGithub([$this->repo(1, 'portail')]);

        $this->artisan('portal:sync-github')->assertSuccessful();

        Http::assertSent(fn (Request $r): bool => str_starts_with($r->url(), 'https://api.github.com/') && $r->hasHeader('Authorization', 'Bearer jeton-de-test-123'));

        $this->actingAs(User::factory()->create())
            ->get('/admin/github')
            ->assertOk()
            ->assertDontSee('jeton-de-test-123', false)
            ->assertInertia(fn (Assert $page) => $page->component('admin/github')->where('has_token', true)->has('repositories', 1));
    }

    public function test_the_account_can_come_from_the_site_settings(): void
    {
        config(['portal.github.username' => null]);
        app(SiteSettings::class)->save(['github_url' => 'https://github.com/compte-test']);
        $this->fakeGithub([$this->repo(1, 'portail')]);

        $this->artisan('portal:sync-github')->assertSuccessful();

        $this->assertSame(1, GithubRepository::query()->count());
    }

    public function test_without_account_nothing_is_requested(): void
    {
        config(['portal.github.username' => null]);

        $this->artisan('portal:sync-github')->assertFailed();

        Http::assertNothingSent();
        $this->assertFalse(app(GithubSync::class)->lastRun()['ok'] ?? true);
    }

    public function test_a_repository_gone_private_is_removed_and_unlinked(): void
    {
        $this->fakeGithub([$this->repo(1, 'portail'), $this->repo(2, 'ancien')]);
        $this->artisan('portal:sync-github')->assertSuccessful();
        $project = Project::query()->create([
            'name' => 'Projet lié',
            'state' => ProjectState::Development,
            'status' => PublicationStatus::Draft,
            'github_repository_id' => GithubRepository::query()->where('github_id', 2)->value('id'),
        ]);

        $this->fakeGithub([$this->repo(1, 'portail'), $this->repo(2, 'ancien', ['private' => true, 'visibility' => 'private'])]);
        $this->artisan('portal:sync-github')->assertSuccessful();

        $this->assertSame([1], GithubRepository::query()->pluck('github_id')->all());
        $this->assertNull($project->refresh()->github_repository_id);
    }

    public function test_languages_are_only_refetched_when_the_repository_changed(): void
    {
        $this->fakeGithub([$this->repo(1, 'portail', ['stargazers_count' => 2])]);
        $this->artisan('portal:sync-github');

        $sent = count(Http::recorded());
        $this->fakeGithub([$this->repo(1, 'portail', ['stargazers_count' => 5])]);
        $this->artisan('portal:sync-github')->assertSuccessful();

        $this->assertSame($sent + 1, count(Http::recorded()));
        $this->assertSame(5, GithubRepository::query()->sole()->stargazers_count);
    }

    public function test_an_error_keeps_the_cache_untouched(): void
    {
        $this->fakeGithub([$this->repo(1, 'portail')]);
        $this->artisan('portal:sync-github');

        $this->failure = Http::response(['message' => 'API rate limit exceeded'], 403, ['X-RateLimit-Remaining' => '0']);
        $this->artisan('portal:sync-github')->assertFailed();

        $this->assertSame(1, GithubRepository::query()->count());
        $run = app(GithubSync::class)->lastRun();
        $this->assertNotNull($run);
        $this->assertFalse($run['ok']);
        $this->assertStringContainsString('Limite de requêtes', $run['message']);
    }

    public function test_all_pages_are_read(): void
    {
        $first = array_map(fn (int $i): array => $this->repo($i, "depot-{$i}"), range(1, 100));
        $this->pages = [$first, [$this->repo(101, 'dernier')]];

        $this->artisan('portal:sync-github')->assertSuccessful();

        $this->assertSame(101, GithubRepository::query()->count());
    }

    public function test_the_sync_can_be_disabled(): void
    {
        config(['portal.github.sync_enabled' => false]);

        $this->artisan('portal:sync-github')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_the_admin_page_is_reserved_to_the_admin(): void
    {
        $this->fakeGithub([$this->repo(1, 'portail')]);

        $this->get('/admin/github')->assertRedirect('/login');
        $this->post('/admin/github/synchroniser')->assertRedirect('/login');
        $editor = User::factory()->editor()->create();
        $this->actingAs($editor)->get('/admin/github')->assertForbidden();
        $this->actingAs($editor)->post('/admin/github/synchroniser')->assertForbidden();
        Http::assertNothingSent();

        $this->actingAs(User::factory()->create())
            ->post('/admin/github/synchroniser')
            ->assertRedirect('/admin/github');

        $this->assertSame(1, GithubRepository::query()->count());
        $this->get('/admin/github')->assertInertia(fn (Assert $page) => $page
            ->where('username', 'compte-test')
            ->where('has_token', false)
            ->where('last_run.ok', true)
            ->where('repositories.0.full_name', 'compte-test/portail'));
    }

    public function test_the_sync_is_scheduled(): void
    {
        $commands = collect(app(Schedule::class)->events())->map(fn (Event $e): string => (string) $e->command);

        $this->assertTrue($commands->contains(fn (string $c): bool => str_contains($c, 'portal:sync-github')));
    }
}
