<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectUpdateRequest;
use App\Models\Project;
use App\Models\ProjectUpdate;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Historique des évolutions d'un projet, géré depuis sa fiche d'administration.
 * Une date future programme l'évolution : elle n'apparaît qu'une fois la date passée.
 */
class ProjectUpdateController extends Controller
{
    public function store(ProjectUpdateRequest $request, Project $project): RedirectResponse
    {
        $update = $project->updates()->create($this->attributes($request));
        $this->touchProject($project, $update);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Évolution ajoutée.']);

        return to_route('admin.projects.edit', $project->id);
    }

    public function update(ProjectUpdateRequest $request, Project $project, ProjectUpdate $update): RedirectResponse
    {
        $this->owned($project, $update);
        $update->update($this->attributes($request));
        $this->touchProject($project, $update);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Évolution enregistrée.']);

        return to_route('admin.projects.edit', $project->id);
    }

    public function destroy(Project $project, ProjectUpdate $update): RedirectResponse
    {
        $this->owned($project, $update);
        $update->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Évolution supprimée.']);

        return to_route('admin.projects.edit', $project->id);
    }

    private function owned(Project $project, ProjectUpdate $update): void
    {
        abort_unless($update->project_id === $project->id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ProjectUpdateRequest $request): array
    {
        $data = $request->validated();
        $data['published_at'] = $request->filled('published_at') ? $request->date('published_at') : now();

        return $data;
    }

    /**
     * La date « dernière mise à jour » du projet suit sa plus récente évolution
     * déjà parue ; elle n'est jamais reculée.
     */
    private function touchProject(Project $project, ProjectUpdate $update): void
    {
        $date = $update->published_at;

        if ($date === null || $date->isFuture()) {
            return;
        }

        $day = CarbonImmutable::parse($date->toDateString());

        if ($project->last_update_at === null || $project->last_update_at->lt($day)) {
            $project->update(['last_update_at' => $day]);
        }
    }
}
