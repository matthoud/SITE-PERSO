<?php

namespace App\Http\Controllers\Public;

use App\Enums\HomeBlockType;
use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityEvent;
use App\Models\BotRelease;
use App\Models\BotStatus;
use App\Models\Documentation;
use App\Models\GithubRepository;
use App\Models\HomeBlock;
use App\Models\Project;
use App\Models\Service;
use App\Models\ServiceDailyStat;
use App\Support\Sections;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page d'accueil du portail : une suite de blocs réglables dans l'admin.
 * Un bloc sans contenu n'est pas envoyé, pour ne jamais afficher de rubrique vide.
 * Aucun bloc ne lit les tables du portfolio (voir HomeBlockType).
 */
class HomeController extends Controller
{
    /** Titre du bloc de présentation quand aucun n'est saisi. */
    public const DEFAULT_HEADING = 'Tout ce que je construis et fais tourner, au même endroit.';

    public function __invoke(): Response
    {
        $blocks = HomeBlock::query()
            ->where('is_visible', true)
            ->ordered()
            ->get()
            ->map(fn (HomeBlock $block): ?array => $this->present($block))
            ->filter()
            ->values();

        return Inertia::render('home/index', [
            'blocks' => $blocks,
        ]);
    }

    /**
     * Contenu d'un bloc, ou null s'il n'a rien à montrer (l'admin s'en sert pour le signaler).
     *
     * @return array{id: int, type: string, title: string|null, data: array<string, mixed>}|null
     */
    public function present(HomeBlock $block): ?array
    {
        /** @var array<string, mixed> $settings */
        $settings = $block->settings ?? [];
        $limit = max(1, min(12, (int) ($settings['limit'] ?? $block->type->defaultLimit() ?? 3)));

        $data = match ($block->type) {
            HomeBlockType::Intro => $this->intro($settings),
            HomeBlockType::FeaturedProjects => $this->projects(Project::query()->where('is_featured', true)->ordered(), $limit),
            HomeBlockType::LatestProjects => $this->projects(Project::query()->latest('published_at'), $limit),
            HomeBlockType::LatestDocumentations => $this->documentations($limit),
            HomeBlockType::BotNews => $this->bot(),
            HomeBlockType::ServicesStatus => $this->services(),
            HomeBlockType::Shortcuts => $this->shortcuts(),
            HomeBlockType::GithubRepositories => $this->repositories($limit),
            HomeBlockType::ActivityFeed => $this->activity($limit),
        };

        if ($data === null) {
            return null;
        }

        return [
            'id' => $block->id,
            'type' => $block->type->value,
            'title' => $block->title,
            'data' => $data,
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function intro(array $settings): array
    {
        $services = Service::query()->where('is_public', true)->get();
        $operational = $services->filter(fn (Service $s): bool => $s->displayStatus() === ServiceStatus::Operational)->count();

        $uptime = $services->isEmpty() ? null : ServiceDailyStat::query()
            ->whereIn('service_id', $services->modelKeys())
            ->where('date', '>=', now()->subDays(30)->toDateString())
            ->avg('uptime_percent');

        $bot = BotStatus::query()->first();

        $links = array_values(array_filter([
            ($href = Sections::href('projects')) ? ['label' => 'Explorer les projets', 'href' => $href, 'primary' => true] : null,
            ($href = Sections::href('docs')) ? ['label' => 'Lire les documentations', 'href' => $href, 'primary' => false] : null,
        ]));

        return [
            'heading' => $settings['heading'] ?? self::DEFAULT_HEADING,
            'text' => $settings['text'] ?? app(SiteSettings::class)->get('description'),
            'portfolio_href' => Sections::href('portfolio'),
            'links' => $links,
            'ecosystem' => [
                'services_total' => $services->count(),
                'services_operational' => $operational,
                'uptime_30d' => $uptime === null ? null : round((float) $uptime, 1),
                'bot' => $bot === null || $bot->last_heartbeat_at === null ? 'unknown' : ($bot->isLive() ? 'online' : 'offline'),
                'services_href' => Sections::href('services'),
            ],
        ];
    }

    /**
     * @param  Builder<Project>  $query
     * @return array{items: array<int, array<string, mixed>>, href: string|null}|null
     */
    private function projects(Builder $query, int $limit): ?array
    {
        $projects = $query->published()->with('technologies:id,name')->limit($limit)->get();

        if ($projects->isEmpty()) {
            return null;
        }

        $showRoute = Route::has('projects.show');

        return [
            'href' => Sections::href('projects'),
            'items' => $projects->map(fn (Project $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'summary' => $p->summary,
                'state' => ['value' => $p->state->value, 'label' => $p->state->label()],
                'technologies' => $p->technologies->take(3)->pluck('name')->all(),
                'updated_at' => $p->last_update_at?->toDateString(),
                'href' => $showRoute ? route('projects.show', $p, absolute: false) : null,
            ])->all(),
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, href: string|null}|null
     */
    private function documentations(int $limit): ?array
    {
        // L'accueil est une page publique : même connecté, il ne montre que les docs publiques.
        $docs = Documentation::query()->visibleTo(null)
            ->with('category:id,name,slug')
            ->latest('published_at')
            ->limit($limit)
            ->get();

        if ($docs->isEmpty()) {
            return null;
        }

        $showRoute = Route::has('docs.show');

        return [
            'href' => Sections::href('docs'),
            'items' => $docs->map(fn (Documentation $d): array => [
                'id' => $d->id,
                'title' => $d->title,
                'category' => $d->category?->name,
                'published_at' => $d->published_at?->toDateString(),
                'href' => $showRoute ? $d->path() : null,
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function bot(): ?array
    {
        $status = BotStatus::query()->first();
        $release = BotRelease::query()->published()->latest('released_at')->first();

        if ($release === null && $status?->last_heartbeat_at === null) {
            return null;
        }

        $live = $status?->isLive() ?? false;

        return [
            'href' => Sections::href('bot'),
            'state' => $status?->state() ?? 'unknown',
            'online_since' => $live ? $status->started_at?->toIso8601String() : null,
            'version' => $status->version ?? $release?->version,
            'guild_count' => $status?->guild_count,
            'member_count' => $status?->member_count,
            'release' => $release === null ? null : [
                'version' => $release->version,
                'title' => $release->title,
                'released_at' => $release->released_at?->toDateString(),
            ],
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, href: string|null}|null
     */
    private function services(): ?array
    {
        $services = Service::query()->where('is_public', true)->ordered()->get();
        $showRoute = Route::has('services.show');

        if ($services->isEmpty()) {
            return null;
        }

        return [
            'href' => Sections::href('services'),
            'items' => $services->map(function (Service $s) use ($showRoute): array {
                $status = $s->displayStatus();

                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'status' => ['value' => $status->value, 'label' => $status->label()],
                    'response_ms' => $status === ServiceStatus::Operational || $status === ServiceStatus::Degraded ? $s->last_response_ms : null,
                    'href' => $showRoute ? route('services.show', $s, absolute: false) : null,
                ];
            })->all(),
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>}|null
     */
    private function shortcuts(): ?array
    {
        $items = array_map(fn (array $s): array => [
            'label' => $s['label'],
            'description' => $s['description'],
            'path' => $s['href'],
            'href' => $s['href'],
            'external' => false,
        ], Sections::available());

        $github = app(SiteSettings::class)->get('github_url');
        if (is_string($github) && $github !== '') {
            $items[] = ['label' => 'GitHub', 'description' => 'Mes dépôts publics', 'path' => 'github ↗', 'href' => $github, 'external' => true];
        }

        return $items === [] ? null : ['items' => $items];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>}|null
     */
    private function repositories(int $limit): ?array
    {
        $repos = GithubRepository::query()
            ->where('is_archived', false)
            ->latest('pushed_at')
            ->limit($limit)
            ->get();

        if ($repos->isEmpty()) {
            return null;
        }

        return [
            'items' => $repos->map(fn (GithubRepository $r): array => [
                'id' => $r->id,
                'name' => $r->name,
                'description' => $r->description,
                'language' => $r->language,
                'stars' => $r->stargazers_count,
                'href' => $r->html_url,
                'pushed_at' => $r->pushed_at?->toDateString(),
            ])->all(),
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>}|null
     */
    private function activity(int $limit): ?array
    {
        $events = ActivityEvent::query()
            ->where('is_public', true)
            ->latest('occurred_at')
            ->limit($limit)
            ->get();

        if ($events->isEmpty()) {
            return null;
        }

        return [
            'items' => $events->map(fn (ActivityEvent $e): array => [
                'id' => $e->id,
                'title' => $e->title,
                'kind' => $e->subject_type,
                'occurred_at' => $e->occurred_at->toDateString(),
            ])->all(),
        ];
    }
}
