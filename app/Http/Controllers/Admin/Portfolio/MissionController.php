<?php

namespace App\Http\Controllers\Admin\Portfolio;

use App\Enums\CategoryScope;
use App\Enums\MissionContext;
use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Competency;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Mission;
use App\Models\Technology;
use App\Support\CategoryOptions;
use App\Support\Terms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Missions du portfolio (stages, projets de formation…), rédigées section par section.
 */
class MissionController extends Controller
{
    /** Sections rédigées en Markdown, dans l'ordre de la page publique. */
    public const SECTIONS = [
        'context_text' => 'Contexte',
        'objectives' => 'Objectifs',
        'work_done' => 'Travail réalisé',
        'problem' => 'Difficultés rencontrées',
        'solutions' => 'Solutions apportées',
        'results' => 'Résultats',
        'personal_review' => 'Bilan personnel',
    ];

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'context' => (string) $request->query('context', ''),
        ];

        $missions = Mission::query()
            ->with(['experience.organization', 'category:id,name'])
            ->when($filters['q'] !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($filters['q'], '%_\\').'%'))
            ->when($filters['status'] === 'draft', fn ($q) => $q->where('status', PublicationStatus::Draft->value))
            ->when($filters['status'] === 'published', fn ($q) => $q->published())
            ->when(MissionContext::tryFrom($filters['context']) !== null, fn ($q) => $q->where('context', $filters['context']))
            ->ordered()
            ->get()
            ->map(fn (Mission $m): array => [
                'id' => $m->id,
                'title' => $m->title,
                'context' => $m->context->label(),
                'attached_to' => $m->experience?->organization->name ?? $m->category?->name,
                'is_published' => $m->isPublished(),
                'is_featured' => $m->is_featured,
                'position' => $m->position,
                'public_url' => $m->isPublished() ? route('portfolio.missions.show', $m, absolute: false) : null,
                'edit_url' => route('admin.portfolio.missions.edit', $m->id, absolute: false),
            ])->values()->all();

        return Inertia::render('admin/portfolio/missions/index', [
            'seo' => ['title' => 'Missions · Administration'],
            'missions' => $missions,
            'filters' => $filters,
            'contexts' => $this->contexts(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/portfolio/missions/form', [
            ...$this->formOptions(),
            'seo' => ['title' => 'Nouvelle mission · Administration'],
            'mission' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mission = DB::transaction(function () use ($request): Mission {
            $data = $this->validated($request);
            $mission = Mission::query()->create($data['attributes']);
            $this->syncRelations($mission, $data);

            return $mission;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mission créée.']);

        return to_route('admin.portfolio.missions.edit', $mission->id);
    }

    public function edit(Mission $mission): Response
    {
        $mission->load(['technologies:id,name', 'competencies:id']);

        return Inertia::render('admin/portfolio/missions/form', [
            ...$this->formOptions(),
            'seo' => ['title' => $mission->title.' · Administration'],
            'mission' => [
                'id' => $mission->id,
                'title' => $mission->title,
                'slug' => $mission->slug,
                'context' => $mission->context->value,
                'experience_id' => $mission->experience_id,
                'education_id' => $mission->education_id,
                'category_id' => $mission->category_id,
                'period_start' => $mission->period_start?->toDateString(),
                'period_end' => $mission->period_end?->toDateString(),
                'period_label' => $mission->period_label,
                ...collect(self::SECTIONS)->mapWithKeys(fn (string $label, string $key): array => [$key => $mission->getAttribute($key)])->all(),
                'technologies' => $mission->technologies->pluck('name')->sortBy(fn (string $n) => mb_strtolower($n))->values()->all(),
                'competency_ids' => $mission->competencies->pluck('id')->values()->all(),
                'is_featured' => $mission->is_featured,
                'status' => $mission->status->value,
                'published_at' => $mission->published_at?->format('Y-m-d\TH:i'),
                'position' => $mission->position,
                'seo_title' => $mission->seo_title,
                'seo_description' => $mission->seo_description,
                'is_published' => $mission->isPublished(),
                'public_url' => $mission->isPublished() ? route('portfolio.missions.show', $mission, absolute: false) : null,
                'updated_at' => $mission->updated_at?->toIso8601String(),
            ],
        ]);
    }

    public function update(Request $request, Mission $mission): RedirectResponse
    {
        DB::transaction(function () use ($request, $mission): void {
            $data = $this->validated($request, $mission);
            $mission->update($data['attributes']);
            $this->syncRelations($mission, $data);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mission enregistrée.']);

        return to_route('admin.portfolio.missions.edit', $mission->id);
    }

    public function destroy(Mission $mission): RedirectResponse
    {
        $mission->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$mission->title} » a été supprimée."]);

        return to_route('admin.portfolio.missions.index');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function contexts(): array
    {
        return array_map(fn (MissionContext $c): array => ['value' => $c->value, 'label' => $c->label()], MissionContext::cases());
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'sections' => collect(self::SECTIONS)->map(fn (string $label, string $key): array => ['value' => $key, 'label' => $label])->values()->all(),
            'contexts' => $this->contexts(),
            'statuses' => array_map(fn (PublicationStatus $s): array => ['value' => $s->value, 'label' => $s->label()], PublicationStatus::cases()),
            'experiences' => Experience::query()->with('organization')->ordered()->get()
                ->map(fn (Experience $e): array => ['value' => $e->id, 'label' => $e->organization->name.' · '.$e->role])->values()->all(),
            'educations' => Education::query()->ordered()->get()
                ->map(fn (Education $e): array => ['value' => $e->id, 'label' => $e->title])->values()->all(),
            'categories' => CategoryOptions::flat(CategoryScope::Mission),
            'competencies' => Competency::query()->ordered()->get()
                ->map(fn (Competency $c): array => ['value' => $c->id, 'label' => trim(($c->code ?? '').' '.$c->label)])->values()->all(),
            'technology_suggestions' => Technology::query()->orderBy('name')->limit(300)->pluck('name')->values()->all(),
        ];
    }

    /**
     * @return array{attributes: array<string, mixed>, technologies: array<int, mixed>, competency_ids: array<int, mixed>}
     */
    private function validated(Request $request, ?Mission $mission = null): array
    {
        $sections = array_fill_keys(array_keys(self::SECTIONS), ['nullable', 'string', 'max:30000']);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('missions', 'slug')->ignore($mission?->id)],
            'context' => ['required', Rule::enum(MissionContext::class)],
            'experience_id' => ['nullable', 'integer', Rule::exists('experiences', 'id')->whereNull('deleted_at')],
            'education_id' => ['nullable', 'integer', Rule::exists('educations', 'id')],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('scope', CategoryScope::Mission->value)],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', Rule::when($request->filled('period_start'), 'after_or_equal:period_start')],
            'period_label' => ['nullable', 'string', 'max:255'],
            ...$sections,
            'technologies' => ['array', 'max:30'],
            'technologies.*' => ['string', 'max:60', 'distinct:ignore_case'],
            'competency_ids' => ['array'],
            'competency_ids.*' => ['integer', 'distinct', Rule::exists('competencies', 'id')],
            'is_featured' => ['boolean'],
            'status' => ['required', Rule::enum(PublicationStatus::class)],
            'published_at' => ['nullable', 'date'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ], [
            'slug.regex' => "L'adresse ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.",
        ], [
            'title' => 'titre', 'slug' => 'adresse', 'context' => 'cadre', 'experience_id' => 'expérience',
            'education_id' => 'formation', 'category_id' => 'catégorie', 'period_start' => 'début', 'period_end' => 'fin',
            'period_label' => 'période affichée', 'technologies' => 'technologies', 'technologies.*' => 'technologie',
            'competency_ids' => 'compétences', 'status' => 'statut', 'published_at' => 'date de publication',
            'position' => 'position', 'seo_title' => 'titre pour les moteurs de recherche',
            'seo_description' => 'description pour les moteurs de recherche',
            ...array_map('mb_strtolower', self::SECTIONS),
        ]);

        $attributes = collect($data)->except(['slug', 'position', 'technologies', 'competency_ids'])->all();
        $attributes['is_featured'] = $request->boolean('is_featured');

        if ($request->filled('slug')) {
            $attributes['slug'] = $data['slug'];
        }

        if ($request->filled('position')) {
            $attributes['position'] = $request->integer('position');
        }

        if ($attributes['status'] === PublicationStatus::Draft->value) {
            $attributes['published_at'] = null;
        }

        return [
            'attributes' => $attributes,
            'technologies' => $data['technologies'] ?? [],
            'competency_ids' => $data['competency_ids'] ?? [],
        ];
    }

    /**
     * @param  array{technologies: array<int, mixed>, competency_ids: array<int, mixed>}  $data
     */
    private function syncRelations(Mission $mission, array $data): void
    {
        $mission->technologies()->sync(Terms::ids(Technology::class, $data['technologies']));
        $mission->competencies()->sync(array_map('intval', $data['competency_ids']));
    }
}
