<?php

namespace App\Http\Controllers\Portfolio;

use App\Enums\DocumentVisibility;
use App\Enums\MissionContext;
use App\Http\Controllers\Controller;
use App\Models\Competency;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Mission;
use App\Models\Page;
use App\Models\PortfolioDocument;
use App\Models\PortfolioProfile;
use App\Models\SkillCategory;
use App\Models\Technology;
use App\Support\Markdown;
use App\Support\Period;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Portfolio : qui je suis. Ne lit que les tables du portfolio et les
 * référentiels partagés (technologies, compétences du BTS).
 */
class PortfolioController extends Controller
{
    public function index(): Response
    {
        $profile = PortfolioProfile::query()->first();
        $missions = $this->publishedMissions()->get();

        return Inertia::render('portfolio/index', [
            'seo' => [
                'title' => 'Portfolio',
                'description' => $profile?->presentation !== null
                    ? Str::limit(strtok($profile->presentation, "\n") ?: '', 300)
                    : 'Parcours, expériences, compétences et missions.',
            ],
            'profile' => $profile === null ? null : [
                'full_name' => $profile->full_name,
                'headline' => $profile->headline,
                'presentation_html' => Markdown::toHtml($profile->presentation),
            ],
            'educations' => Education::query()->published()->ordered()->with('institution')->get()
                ->map(fn (Education $e): array => [
                    'id' => $e->id,
                    'title' => $e->title,
                    'speciality' => $e->speciality,
                    'place' => $e->institution === null ? null : trim($e->institution->name.', '.$e->institution->city, ', '),
                    'period' => Period::years($e->start_date, $e->end_date, $e->period_label),
                ])->values()->all(),
            'experiences' => $this->publishedExperiences()->withCount(['missions' => fn ($q) => $q->published()])->get()
                ->map(fn (Experience $e): array => $this->experienceSummary($e))->values()->all(),
            'skills' => $this->skills(),
            'technologies' => $this->technologies(),
            'competencies' => $this->competencies(),
            'missions' => $missions->map(fn (Mission $m): array => $this->missionSummary($m))->values()->all(),
            'contexts' => collect(MissionContext::cases())
                ->filter(fn (MissionContext $c): bool => $missions->contains('context', $c))
                ->map(fn (MissionContext $c): array => ['value' => $c->value, 'label' => $c->label()])
                ->values()->all(),
            'pages' => $this->pages(),
            'documents' => PortfolioDocument::query()
                ->where('visibility', DocumentVisibility::Public->value)
                ->whereNotNull('media_id')
                ->with('file')
                ->ordered()
                ->get()
                ->map(fn (PortfolioDocument $d): array => [
                    'id' => $d->id,
                    'title' => $d->title,
                    'description' => $d->description,
                    'extension' => strtoupper(pathinfo($d->file->path ?? '', PATHINFO_EXTENSION)),
                    'size' => $d->file?->size,
                    'url' => $d->file?->url(),
                ])->values()->all(),
        ]);
    }

    public function mission(Mission $mission): Response
    {
        abort_unless($mission->isPublished(), 404);
        $mission->load(['technologies:id,name', 'competencies', 'category', 'experience.organization', 'education']);

        $siblings = Mission::query()->published()->ordered()->get(['id', 'slug', 'title']);
        $index = $siblings->search(fn (Mission $m): bool => $m->id === $mission->id);
        $link = fn (?Mission $m): ?array => $m === null ? null : ['title' => $m->title, 'href' => route('portfolio.missions.show', $m, absolute: false)];

        return Inertia::render('portfolio/mission', [
            'pages' => $this->pages(),
            'seo' => [
                'title' => $mission->seo_title ?? $mission->title,
                'description' => $mission->seo_description ?? Str::limit((string) ($mission->context_text ?? $mission->objectives), 300),
            ],
            'mission' => [
                ...$this->missionSummary($mission),
                'period_long' => Period::long($mission->period_start, $mission->period_end, $mission->period_label),
                'context_html' => Markdown::toHtml($mission->context_text),
                'objectives_html' => Markdown::toHtml($mission->objectives),
                'work_done_html' => Markdown::toHtml($mission->work_done),
                'problem_html' => Markdown::toHtml($mission->problem),
                'solutions_html' => Markdown::toHtml($mission->solutions),
                'results_html' => Markdown::toHtml($mission->results),
                'review_html' => Markdown::toHtml($mission->personal_review),
                'competencies' => $mission->competencies->sortBy('position')->pluck('label')->values()->all(),
                'experience' => $mission->experience !== null && $mission->experience->isPublished() ? [
                    'name' => $mission->experience->organization->name,
                    'href' => route('portfolio.experiences.show', $mission->experience, absolute: false),
                ] : null,
            ],
            'previous' => $link($index === false || $index === 0 ? null : $siblings[$index - 1]),
            'next' => $link($index === false ? null : $siblings[$index + 1] ?? null),
        ]);
    }

    public function experience(Experience $experience): Response
    {
        abort_unless($experience->isPublished(), 404);
        $experience->load('organization');

        $missions = $experience->missions()->published()->ordered()->with(['technologies:id,name', 'category', 'experience.organization'])->get();

        return Inertia::render('portfolio/experience', [
            'pages' => $this->pages(),
            'seo' => [
                'title' => $experience->type->label().' · '.$experience->organization->name,
                'description' => Str::limit((string) ($experience->description ?? $experience->organization->description), 300),
            ],
            'experience' => [
                ...$this->experienceSummary($experience),
                'description_html' => Markdown::toHtml($experience->description),
                'organization' => [
                    'name' => $experience->organization->name,
                    'city' => $experience->organization->city,
                    'url' => $experience->organization->url,
                    'description_html' => Markdown::toHtml($experience->organization->description),
                ],
            ],
            'missions' => $missions->map(fn (Mission $m): array => $this->missionSummary($m))->values()->all(),
        ]);
    }

    public function page(string $slug): Response
    {
        $page = Page::query()->where('section', 'portfolio')->where('slug', $slug)->published()->firstOrFail();

        return Inertia::render('portfolio/page', [
            'pages' => $this->pages(),
            'seo' => [
                'title' => $page->seo_title ?? $page->title,
                'description' => $page->seo_description ?? Str::limit(strip_tags((string) Markdown::toHtml($page->body)), 300),
            ],
            'page' => [
                'title' => $page->title,
                'body_html' => Markdown::toHtml($page->body),
            ],
        ]);
    }

    /**
     * @return Builder<Mission>
     */
    private function publishedMissions(): Builder
    {
        return Mission::query()->published()
            ->with(['technologies:id,name', 'category', 'experience.organization'])
            ->ordered();
    }

    /**
     * @return Builder<Experience>
     */
    private function publishedExperiences(): Builder
    {
        return Experience::query()->published()->ordered()->with('organization');
    }

    /**
     * @return array<string, mixed>
     */
    private function missionSummary(Mission $mission): array
    {
        $group = match (true) {
            $mission->category !== null => 'BTS SIO · '.$mission->category->name,
            $mission->experience !== null => $mission->context->label().' · '.$mission->experience->organization->name,
            default => $mission->context->label(),
        };

        return [
            'id' => $mission->id,
            'slug' => $mission->slug,
            'title' => $mission->title,
            'context' => ['value' => $mission->context->value, 'label' => $mission->context->label()],
            'group' => $group,
            'period' => Period::short($mission->period_start, $mission->period_end, $mission->period_label),
            'technologies' => $mission->technologies->pluck('name')->sortBy(fn (string $name) => mb_strtolower($name))->values()->all(),
            'href' => route('portfolio.missions.show', $mission, absolute: false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function experienceSummary(Experience $experience): array
    {
        return [
            'id' => $experience->id,
            'organization' => $experience->organization->name,
            'city' => $experience->organization->city,
            'type' => ['value' => $experience->type->value, 'label' => $experience->type->label()],
            'role' => $experience->role,
            'department' => $experience->department,
            'period' => Period::long($experience->start_date, $experience->end_date, $experience->period_label),
            'summary' => $experience->description === null && $experience->organization->description !== null
                ? $experience->organization->description
                : $experience->description,
            'missions_count' => $experience->missions_count ?? null,
            'href' => route('portfolio.experiences.show', $experience, absolute: false),
        ];
    }

    /**
     * Compétences saisies dans l'admin, par catégorie. Le niveau n'est envoyé
     * que s'il a été renseigné : aucun niveau n'est déduit.
     *
     * @return array<int, array<string, mixed>>
     */
    private function skills(): array
    {
        return SkillCategory::query()->ordered()
            ->with(['skills' => fn ($q) => $q->ordered()])
            ->get()
            ->filter(fn (SkillCategory $c): bool => $c->skills->isNotEmpty())
            ->map(fn (SkillCategory $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'skills' => $c->skills->map(fn ($s): array => ['id' => $s->id, 'name' => $s->name, 'level' => $s->level])->values()->all(),
            ])->values()->all();
    }

    /**
     * Technologies réellement citées dans les missions publiées, de la plus utilisée à la moins utilisée.
     *
     * @return array<int, array{name: string, count: int}>
     */
    private function technologies(): array
    {
        return Technology::query()
            ->whereHas('missions', fn ($q) => $q->published())
            ->withCount(['missions' => fn ($q) => $q->published()])
            ->orderByDesc('missions_count')
            ->orderBy('name')
            ->get()
            ->map(fn (Technology $t): array => ['name' => $t->name, 'count' => (int) $t->missions_count])
            ->values()->all();
    }

    /**
     * Compétences du référentiel BTS et missions publiées qui les ont travaillées.
     *
     * @return array<int, array<string, mixed>>
     */
    private function competencies(): array
    {
        return Competency::query()->ordered()
            ->with(['missions' => fn (BelongsToMany $q) => $q->published()->ordered()->select('missions.id', 'missions.slug', 'missions.title')])
            ->get()
            ->filter(fn (Competency $c): bool => $c->missions->isNotEmpty())
            ->map(fn (Competency $c): array => [
                'id' => $c->id,
                'label' => $c->label,
                'missions' => $c->missions->map(fn (Mission $m): array => [
                    'title' => $m->title,
                    'href' => route('portfolio.missions.show', $m, absolute: false),
                ])->values()->all(),
            ])->values()->all();
    }

    /**
     * @return array<int, array{title: string, href: string}>
     */
    private function pages(): array
    {
        return Page::query()->where('section', 'portfolio')->published()->ordered()->get(['id', 'slug', 'title'])
            ->map(fn (Page $p): array => ['title' => $p->title, 'href' => route('portfolio.pages.show', $p->slug, absolute: false)])
            ->values()->all();
    }
}
