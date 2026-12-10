<?php

namespace App\Http\Controllers\Admin\Bot;

use App\Enums\DataSource;
use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\BotRelease;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Versions du bot et leurs patchnotes, affichées sur /bot/evolutions.
 * Saisies ici en attendant le système de patchnotes prévu dans le bot.
 */
class BotReleaseController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/bot/releases', [
            'seo' => ['title' => 'Versions du bot · Administration'],
            'releases' => BotRelease::query()->orderByDesc('released_at')->orderByDesc('id')->get()
                ->map(fn (BotRelease $r): array => [
                    'id' => $r->id,
                    'version' => $r->version,
                    'title' => $r->title,
                    'released_at' => $r->released_at?->toIso8601String(),
                    'status' => $this->status($r),
                    'has_notes' => trim((string) $r->notes_md) !== '',
                    'source' => $r->source->label(),
                    'edit_url' => route('admin.bot.releases.edit', $r->id, absolute: false),
                ])->values()->all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/bot/release-form', [
            'seo' => ['title' => 'Nouvelle version du bot · Administration'],
            'release' => null,
            'statuses' => $this->statuses(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $release = BotRelease::query()->create([...$this->validated($request), 'source' => DataSource::Manual]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Version ajoutée.']);

        return to_route('admin.bot.releases.edit', $release->id);
    }

    public function edit(BotRelease $release): Response
    {
        return Inertia::render('admin/bot/release-form', [
            'seo' => ['title' => "Version {$release->version} · Administration"],
            'release' => [
                'id' => $release->id,
                'version' => $release->version,
                'title' => $release->title,
                'notes_md' => $release->notes_md,
                'released_at' => $release->released_at?->format('Y-m-d\TH:i'),
                'status' => $release->status->value,
                'source' => $release->source->label(),
                'updated_at' => $release->updated_at?->toIso8601String(),
            ],
            'statuses' => $this->statuses(),
        ]);
    }

    public function update(Request $request, BotRelease $release): RedirectResponse
    {
        $release->update($this->validated($request, $release));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Version enregistrée.']);

        return to_route('admin.bot.releases.edit', $release->id);
    }

    public function destroy(BotRelease $release): RedirectResponse
    {
        $release->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "La version {$release->version} a été supprimée."]);

        return to_route('admin.bot.releases.index');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statuses(): array
    {
        return array_map(fn (PublicationStatus $s): array => ['value' => $s->value, 'label' => $s->label()], PublicationStatus::cases());
    }

    /**
     * @return array{value: string, label: string}
     */
    private function status(BotRelease $release): array
    {
        return $release->isPublished()
            ? ['value' => 'published', 'label' => 'Publiée']
            : ['value' => 'draft', 'label' => 'Brouillon'];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?BotRelease $release = null): array
    {
        $data = $request->validate([
            'version' => ['required', 'string', 'max:40', Rule::unique('bot_releases', 'version')->ignore($release?->id)],
            'title' => ['nullable', 'string', 'max:255'],
            'notes_md' => ['nullable', 'string', 'max:100000'],
            'released_at' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(PublicationStatus::class)],
        ], [], [
            'version' => 'version', 'title' => 'titre', 'notes_md' => 'notes de version',
            'released_at' => 'date de sortie', 'status' => 'statut',
        ]);
        $data['released_at'] = $request->filled('released_at') ? $request->date('released_at') : null;

        return $data;
    }
}
