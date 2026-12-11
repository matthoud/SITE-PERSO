<?php

namespace App\Http\Controllers\Bot;

use App\Http\Controllers\Controller;
use App\Models\BotCommand;
use App\Models\BotFeature;
use App\Models\BotProfile;
use App\Models\BotRelease;
use App\Models\BotStatus;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Rubrique publique du bot Discord. Le portail ne lit jamais la base du bot :
 * l'état vient du signal signé du bot (routes/integrations.php), le reste est saisi dans le portail
 * ou repris du dépôt du bot (BotImportSeeder).
 */
class BotController extends Controller
{
    public function index(): Response
    {
        $profile = BotProfile::query()->first();
        $commands = BotCommand::query()->get(['id', 'module']);
        $features = BotFeature::query()->published()->ordered()->get();

        return Inertia::render('bot/index', [
            'seo' => [
                'title' => 'Bot Discord',
                'description' => $profile->description ?? 'Présentation, commandes et évolutions de mon bot Discord.',
            ],
            'profile' => $profile === null ? null : [
                'description' => $profile->description,
                'objectives_html' => $profile->objectives === null ? null : Markdown::toHtml($profile->objectives),
                'invite_url' => $profile->invite_url,
            ],
            'status' => $this->status(),
            'counts' => [
                'commands' => $commands->count(),
                'modules' => $commands->pluck('module')->unique()->count(),
                'releases' => BotRelease::query()->published()->count(),
            ],
            'modules' => $features->where('is_upcoming', false)->values()->map(fn (BotFeature $f): array => [
                'key' => $f->module,
                'title' => $f->title,
                'description' => $f->description,
                'requires_activation' => $f->requires_activation,
                'commands_count' => $commands->where('module', $f->module)->count(),
            ])->all(),
            'upcoming' => $features->where('is_upcoming', true)->values()->map(fn (BotFeature $f): array => [
                'id' => $f->id,
                'title' => $f->title,
                'description' => $f->description,
            ])->all(),
            'releases' => $this->releasesList(3),
        ]);
    }

    public function commands(): Response
    {
        $labels = BotFeature::query()->published()->where('is_upcoming', false)->ordered()->get()->keyBy('module');
        $commands = BotCommand::query()->ordered()->get();
        $order = $labels->keys()->flip();

        // Modules dans l'ordre de la présentation ; une commande d'un module inconnu passe à la fin.
        $modules = $commands->groupBy('module')
            ->sortBy(fn (Collection $items, string $module): int => (int) $order->get($module, PHP_INT_MAX))
            ->map(fn (Collection $items, string $module): array => [
                'key' => $module,
                'title' => $labels->get($module)->title ?? ucfirst($module),
                'description' => $labels->get($module)?->description,
                'requires_activation' => (bool) $labels->get($module)?->requires_activation,
                'commands' => $items->map(fn (BotCommand $c): array => [
                    'name' => $c->name,
                    'description' => $c->description,
                    'permission' => $c->options['permission'] ?? null,
                    'usage' => $c->options['usage'] ?? null,
                    'options' => $c->options['options'] ?? [],
                    'subcommands' => $c->options['subcommands'] ?? [],
                ])->values()->all(),
            ])->values()->all();

        return Inertia::render('bot/commands', [
            'seo' => [
                'title' => 'Commandes · Bot Discord',
                'description' => 'Liste des commandes du bot Discord, par module, avec leurs options.',
            ],
            'modules' => $modules,
            'total' => $commands->count(),
        ]);
    }

    public function releases(): Response
    {
        return Inertia::render('bot/releases', [
            'seo' => [
                'title' => 'Évolutions · Bot Discord',
                'description' => 'Historique des versions du bot Discord.',
            ],
            'releases' => $this->releasesList(null),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function status(): array
    {
        $status = BotStatus::query()->first();
        $state = $status?->state() ?? 'unknown';

        return [
            'state' => $state,
            'version' => $status?->version,
            'online_since' => $state === 'online' ? $status?->started_at?->toIso8601String() : null,
            'last_seen' => $status?->last_heartbeat_at?->toIso8601String(),
            'guild_count' => $status?->guild_count,
            'member_count' => $status?->member_count,
        ];
    }

    /**
     * @return array<int, array{version: string, title: string|null, released_at: string|null, notes_html: string|null}>
     */
    private function releasesList(?int $limit): array
    {
        return BotRelease::query()->published()
            ->orderByDesc('released_at')->orderByDesc('id')
            ->when($limit !== null, fn ($q) => $q->limit((int) $limit))
            ->get()
            ->map(fn (BotRelease $r): array => [
                'version' => $r->version,
                'title' => $r->title,
                'released_at' => $r->released_at?->toIso8601String(),
                'notes_html' => $r->notes_md === null || trim($r->notes_md) === '' ? null : Markdown::toHtml($r->notes_md),
            ])->values()->all();
    }
}
