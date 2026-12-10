<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryScope;
use App\Enums\ProjectState;
use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequest;
use App\Models\Documentation;
use App\Models\GithubRepository;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\Technology;
use App\Support\CategoryOptions;
use App\Support\Terms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration des projets : fiche, technologies, documentations liées,
 * dépôt GitHub (uniquement parmi les dépôts publics déjà synchronisés) et
 * historique des évolutions.
 */
class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'state' => (string) $request->query('state', ''),
            'category' => (string) $request->query('category', ''),
        ];

        $projects = Project::query()
            ->with('category:id,name')
            ->withCount('updates')
            ->when($filters['q'] !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($filters['q'], '%_\\').'%'))
            ->when($filters['status'] === 'draft', fn ($q) => $q->where('status', PublicationStatus::Draft->value))
            ->when($filters['status'] === 'published', fn ($q) => $q->published())
            ->when($filters['status'] === 'scheduled', fn ($q) => $q->where('status', PublicationStatus::Published->value)->where('published_at', '>', now()))
            ->when(ProjectState::tryFrom($filters['state']) !== null, fn ($q) => $q->where('state', $filters['state']))
            ->when($filters['category'] === 'none', fn ($q) => $q->whereNull('category_id'))
            ->when(ctype_digit($filters['category']), fn ($q) => $q->where('category_id', (int) $filters['category']))
            ->orderByDesc('is_featured')
            ->ordered()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Project $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'category' => $p->category?->name,
                'state' => ['value' => $p->state->value, 'label' => $p->state->label()],
                'publication' => $this->publication($p),
                'is_featured' => $p->is_featured,
                'position' => $p->position,
                'updates_count' => (int) $p->getAttribute('updates_count'),
                'updated_at' => $p->updated_at?->toIso8601String(),
                'public_url' => $p->isPublished() ? route('projects.show', $p, absolute: false) : null,
                'edit_url' => route('admin.projects.edit', $p->id, absolute: false),
            ]);

        return Inertia::render('admin/projects/index', [
            'seo' => ['title' => 'Projets · Administration'],
            'projects' => $projects,
            'filters' => $filters,
            'categories' => CategoryOptions::flat(CategoryScope::Project),
            'states' => $this->states(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/projects/form', [
            ...$this->formOptions(),
            'seo' => ['title' => 'Nouveau projet · Administration'],
            'project' => null,
            'updates' => [],
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $project = DB::transaction(function () use ($request): Project {
            $project = Project::query()->create($this->attributes($request));
            $this->syncRelations($project, $request);

            return $project;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Projet créé.']);

        return to_route('admin.projects.edit', $project->id);
    }

    public function edit(Project $project): Response
    {
        $project->load(['technologies:id,name', 'documentations:id', 'updates' => fn ($q) => $q->orderByDesc('published_at')->orderByDesc('id')]);

        return Inertia::render('admin/projects/form', [
            ...$this->formOptions(),
            'seo' => ['title' => $project->name.' · Administration'],
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
                'slug' => $project->slug,
                'category_id' => $project->category_id,
                'summary' => $project->summary,
                'description' => $project->description,
                'objectives' => $project->objectives,
                'state' => $project->state->value,
                'started_at' => $project->started_at?->toDateString(),
                'last_update_at' => $project->last_update_at?->toDateString(),
                'repository_url' => $project->repository_url,
                'demo_url' => $project->demo_url,
                'github_repository_id' => $project->github_repository_id,
                'is_featured' => $project->is_featured,
                'status' => $project->status->value,
                'published_at' => $project->published_at?->format('Y-m-d\TH:i'),
                'position' => $project->position,
                'technologies' => $project->technologies->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->pluck('name')->values()->all(),
                'documentation_ids' => $project->documentations->pluck('id')->values()->all(),
                'seo_title' => $project->seo_title,
                'seo_description' => $project->seo_description,
                'publication' => $this->publication($project),
                'public_url' => $project->isPublished() ? route('projects.show', $project, absolute: false) : null,
                'updated_at' => $project->updated_at?->toIso8601String(),
            ],
            'updates' => $project->updates->map(fn (ProjectUpdate $u): array => [
                'id' => $u->id,
                'version' => $u->version,
                'title' => $u->title,
                'body' => $u->body,
                'published_at' => $u->published_at?->format('Y-m-d\TH:i'),
                'is_future' => $u->published_at !== null && $u->published_at->isFuture(),
                'url' => route('admin.projects.updates.update', [$project->id, $u->id], absolute: false),
            ])->values()->all(),
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        DB::transaction(function () use ($request, $project): void {
            $project->update($this->attributes($request));
            $this->syncRelations($project, $request);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Projet enregistré.']);

        return to_route('admin.projects.edit', $project->id);
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$project->name} » a été supprimé."]);

        return to_route('admin.projects.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => CategoryOptions::flat(CategoryScope::Project),
            'states' => $this->states(),
            'statuses' => array_map(fn (PublicationStatus $s): array => ['value' => $s->value, 'label' => $s->label()], PublicationStatus::cases()),
            'technology_suggestions' => Technology::query()->orderBy('name')->limit(300)->pluck('name')->values()->all(),
            'documentations' => Documentation::query()->orderBy('title')->get(['id', 'title', 'visibility', 'status', 'published_at'])
                ->map(fn (Documentation $d): array => [
                    'id' => $d->id,
                    'title' => $d->title,
                    'is_private' => $d->visibility->value === 'private',
                    'is_published' => $d->isPublished(),
                ])->values()->all(),
            // Cache des dépôts publics (rempli par portal:sync-github, toutes les heures).
            'repositories' => GithubRepository::query()->orderBy('full_name')->get(['id', 'full_name', 'is_archived'])
                ->map(fn (GithubRepository $r): array => ['id' => $r->id, 'full_name' => $r->full_name, 'is_archived' => $r->is_archived])
                ->values()->all(),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function states(): array
    {
        return array_map(fn (ProjectState $s): array => ['value' => $s->value, 'label' => $s->label()], ProjectState::cases());
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ProjectRequest $request): array
    {
        $data = $request->safe()->except(['technologies', 'documentation_ids', 'slug', 'position']);
        $data['is_featured'] = $request->boolean('is_featured');
        $slug = $request->string('slug')->trim()->toString();

        if ($slug !== '') {
            $data['slug'] = $slug;
        }

        // Position vide : le trait Sortable place un nouveau projet en dernier.
        if ($request->filled('position')) {
            $data['position'] = $request->integer('position');
        }

        if (($data['status'] ?? null) === PublicationStatus::Draft->value) {
            $data['published_at'] = null;
        }

        return $data;
    }

    private function syncRelations(Project $project, ProjectRequest $request): void
    {
        $project->technologies()->sync(Terms::ids(Technology::class, $request->array('technologies')));
        $project->documentations()->sync(array_map('intval', $request->array('documentation_ids')));
    }

    /**
     * @return array{value: string, label: string}
     */
    private function publication(Project $project): array
    {
        return match (true) {
            $project->status === PublicationStatus::Draft => ['value' => 'draft', 'label' => 'Brouillon'],
            $project->published_at !== null && $project->published_at->isFuture() => ['value' => 'scheduled', 'label' => 'Programmé'],
            default => ['value' => 'published', 'label' => 'Publié'],
        };
    }
}
