<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GithubRepository;
use App\Models\Project;
use App\Services\Github\GithubSync;
use App\Services\Github\GithubSyncException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dépôts GitHub publics en cache : état de la synchronisation et projets
 * liés. Le lien dépôt ↔ projet se fait sur la fiche du projet.
 * Le jeton n'est jamais envoyé : seulement « présent ou non ».
 */
class GithubController extends Controller
{
    public function index(GithubSync $sync): Response
    {
        return Inertia::render('admin/github', [
            'username' => $sync->username(),
            'has_token' => $sync->hasToken(),
            'sync_enabled' => (bool) config('portal.github.sync_enabled'),
            'last_run' => $sync->lastRun(),
            'repositories' => GithubRepository::query()
                ->with('projects:id,github_repository_id,name')
                ->orderByDesc('pushed_at')
                ->get()
                ->map(fn (GithubRepository $r): array => [
                    'id' => $r->id,
                    'full_name' => $r->full_name,
                    'description' => $r->description,
                    'html_url' => $r->html_url,
                    'language' => $r->language,
                    'stars' => $r->stargazers_count,
                    'is_archived' => $r->is_archived,
                    'pushed_at' => $r->pushed_at?->toIso8601String(),
                    'projects' => $r->projects->map(fn (Project $p): array => [
                        'name' => $p->name,
                        'href' => route('admin.projects.edit', $p->id, absolute: false),
                    ])->values()->all(),
                ])->all(),
        ]);
    }

    public function sync(GithubSync $sync): RedirectResponse
    {
        try {
            $counts = $sync->sync();
            Inertia::flash('toast', ['type' => 'success', 'message' => "Synchronisé : {$counts['added']} ajouté(s), {$counts['updated']} mis à jour, {$counts['removed']} retiré(s)."]);
        } catch (GithubSyncException $e) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);
        }

        return to_route('admin.github.index');
    }
}
