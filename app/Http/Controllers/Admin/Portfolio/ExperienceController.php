<?php

namespace App\Http\Controllers\Admin\Portfolio;

use App\Enums\ExperienceType;
use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Experience;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Expériences (stages, alternance, emplois), modifiées directement dans la liste.
 */
class ExperienceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/portfolio/experiences', [
            'seo' => ['title' => 'Expériences · Administration'],
            'experiences' => Experience::query()->with('organization')->withCount('missions')->ordered()->get()
                ->map(fn (Experience $e): array => [
                    'id' => $e->id,
                    'organization_id' => $e->organization_id,
                    'organization' => $e->organization->name,
                    'type' => $e->type->value,
                    'role' => $e->role,
                    'department' => $e->department,
                    'start_date' => $e->start_date?->toDateString(),
                    'end_date' => $e->end_date?->toDateString(),
                    'period_label' => $e->period_label,
                    'description' => $e->description,
                    'status' => $e->status->value,
                    'is_published' => $e->isPublished(),
                    'position' => $e->position,
                    'slug' => $e->slug,
                    'missions_count' => (int) $e->missions_count,
                    'public_url' => $e->isPublished() ? route('portfolio.experiences.show', $e, absolute: false) : null,
                ])->values()->all(),
            'organizations' => Organization::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Organization $o): array => ['value' => $o->id, 'label' => $o->name])->values()->all(),
            'types' => array_map(fn (ExperienceType $t): array => ['value' => $t->value, 'label' => $t->label()], ExperienceType::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Experience::query()->create($this->validated($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Expérience ajoutée.']);

        return to_route('admin.portfolio.experiences.index');
    }

    public function update(Request $request, Experience $experience): RedirectResponse
    {
        $experience->update($this->validated($request, $experience));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Expérience enregistrée.']);

        return to_route('admin.portfolio.experiences.index');
    }

    public function destroy(Experience $experience): RedirectResponse
    {
        $experience->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Expérience supprimée.']);

        return to_route('admin.portfolio.experiences.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Experience $experience = null): array
    {
        $data = $request->validate([
            'organization_id' => ['required', 'integer', Rule::exists('organizations', 'id')],
            'type' => ['required', Rule::enum(ExperienceType::class)],
            'role' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', Rule::when($request->filled('start_date'), 'after_or_equal:start_date')],
            'period_label' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'status' => ['required', Rule::enum(PublicationStatus::class)],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('experiences', 'slug')->ignore($experience?->id)],
        ], [
            'slug.regex' => "L'adresse ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.",
        ], [
            'organization_id' => 'organisation', 'type' => 'type', 'role' => 'poste', 'department' => 'service',
            'start_date' => 'début', 'end_date' => 'fin', 'period_label' => 'période affichée', 'description' => 'description',
            'status' => 'statut', 'position' => 'position', 'slug' => 'adresse',
        ]);

        foreach (['slug', 'position'] as $key) {
            if (! $request->filled($key)) {
                unset($data[$key]);
            }
        }

        if (! isset($data['slug']) && $experience === null) {
            // Adresse calculée à partir de l'organisation et du type (ex. « pole-universitaire-stage »).
            $organization = Organization::query()->whereKey($data['organization_id'])->firstOrFail();
            $data['slug'] = (new Experience)->uniqueSlug($organization->name.' '.ExperienceType::from($data['type'])->label());
        }

        return $data;
    }
}
