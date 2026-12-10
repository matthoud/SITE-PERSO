<?php

namespace App\Http\Controllers\Projects;

use App\Enums\ProjectState;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Documentation;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\User;
use App\Support\Markdown;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Rubrique publique des projets. Seuls les projets publiés sont visibles ; un
 * dépôt GitHub n'apparaît que s'il a été lié à un projet dans l'administration
 * (la synchronisation ne récupère que les dépôts publics).
 */
class ProjectController extends Controller
{
    public function index(): Response
    {
        $projects = Project::query()->published()
            ->with(['technologies:id,name', 'category:id,name,slug'])
            ->orderByDesc('is_featured')
            ->ordered()
            ->get();

        return Inertia::render('projects/index', [
            'seo' => [
                'title' => 'Projets',
                'description' => 'Applications, scripts et expériences : état, technologies et évolutions de chaque projet.',
            ],
            'projects' => $projects->map(fn (Project $p): array => $this->summary($p))->values()->all(),
            // Filtres : seulement les valeurs réellement utilisées.
            'states' => collect(ProjectState::cases())
                ->filter(fn (ProjectState $s): bool => $projects->contains('state', $s))
                ->map(fn (ProjectState $s): array => ['value' => $s->value, 'label' => $s->label()])
                ->values()->all(),
            'categories' => $projects->pluck('category')->filter()->unique('id')
                ->map(fn (Category $c): array => ['value' => $c->slug, 'label' => $c->name])
                ->sortBy('label')->values()->all(),
        ]);
    }

    public function show(Request $request, Project $project): Response
    {
        abort_unless($project->isPublished(), 404);

        $user = $request->user();
        $project->load([
            'technologies:id,name',
            'category:id,name,slug',
            'githubRepository',
            'updates' => fn ($q) => $q->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
                ->orderByDesc('published_at')->orderByDesc('id'),
            'documentations' => fn ($q) => $q->visibleTo($user instanceof User ? $user : null)->with('category')->ordered(),
        ]);

        $repo = $project->githubRepository;

        return Inertia::render('projects/show', [
            'seo' => [
                'title' => $project->seo_title ?? $project->name,
                'description' => $project->seo_description ?? $project->summary ?? Str::limit(strip_tags(Markdown::toHtml((string) $project->description)), 300),
            ],
            'project' => [
                ...$this->summary($project),
                'started_at' => $project->started_at?->toDateString(),
                'description_html' => $this->markdown($project->description),
                'objectives_html' => $this->markdown($project->objectives),
                'repository_url' => $repo->html_url ?? $project->repository_url,
                'demo_url' => $project->demo_url,
            ],
            'repository' => $repo === null ? null : [
                'full_name' => $repo->full_name,
                'description' => $repo->description,
                'html_url' => $repo->html_url,
                'language' => $repo->language,
                'languages' => $this->languages($repo->languages),
                'stars' => $repo->stargazers_count,
                'is_archived' => $repo->is_archived,
                'pushed_at' => $repo->pushed_at?->toIso8601String(),
            ],
            'updates' => $project->updates->map(fn (ProjectUpdate $u): array => [
                'id' => $u->id,
                'version' => $u->version,
                'title' => $u->title,
                'body_html' => $this->markdown($u->body),
                'published_at' => $u->published_at?->toIso8601String(),
            ])->values()->all(),
            'documentations' => $project->documentations->map(fn (Documentation $d): array => [
                'title' => $d->title,
                'href' => $d->path(),
            ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Project $project): array
    {
        return [
            'id' => $project->id,
            'name' => $project->name,
            'slug' => $project->slug,
            'summary' => $project->summary,
            'state' => ['value' => $project->state->value, 'label' => $project->state->label()],
            'category' => $project->category === null ? null : ['value' => $project->category->slug, 'label' => $project->category->name],
            'technologies' => $project->technologies->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->pluck('name')->values()->all(),
            'updated_at' => $project->last_update_at?->toDateString(),
            'is_featured' => $project->is_featured,
            'href' => route('projects.show', $project, absolute: false),
        ];
    }

    private function markdown(?string $text): ?string
    {
        return $text === null || trim($text) === '' ? null : Markdown::toHtml($text);
    }

    /**
     * Répartition des langages en pourcentages (GitHub donne des octets).
     *
     * @param  array<string, int>|null  $languages
     * @return list<array{name: string, percent: float}>
     */
    private function languages(?array $languages): array
    {
        $total = array_sum($languages ?? []);

        if ($total <= 0) {
            return [];
        }

        arsort($languages);
        $list = [];

        foreach ($languages as $name => $bytes) {
            $list[] = ['name' => (string) $name, 'percent' => round($bytes * 100 / $total, 1)];
        }

        return $list;
    }
}
