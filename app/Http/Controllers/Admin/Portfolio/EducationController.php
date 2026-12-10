<?php

namespace App\Http\Controllers\Admin\Portfolio;

use App\Enums\EducationType;
use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Education;
use App\Models\Institution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Formations, diplômes et certifications, modifiés directement dans la liste.
 */
class EducationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/portfolio/educations', [
            'seo' => ['title' => 'Formations · Administration'],
            'educations' => Education::query()->with('institution')->ordered()->get()
                ->map(fn (Education $e): array => [
                    'id' => $e->id,
                    'institution_id' => $e->institution_id,
                    'institution' => $e->institution?->name,
                    'type' => $e->type->value,
                    'title' => $e->title,
                    'speciality' => $e->speciality,
                    'start_date' => $e->start_date?->toDateString(),
                    'end_date' => $e->end_date?->toDateString(),
                    'period_label' => $e->period_label,
                    'is_obtained' => $e->is_obtained,
                    'description' => $e->description,
                    'status' => $e->status->value,
                    'position' => $e->position,
                ])->values()->all(),
            'institutions' => Institution::query()->orderBy('name')->get(['id', 'name', 'city'])
                ->map(fn (Institution $i): array => ['value' => $i->id, 'label' => trim($i->name.', '.$i->city, ', ')])->values()->all(),
            'types' => array_map(fn (EducationType $t): array => ['value' => $t->value, 'label' => $t->label()], EducationType::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Education::query()->create($this->validated($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Formation ajoutée.']);

        return to_route('admin.portfolio.educations.index');
    }

    public function update(Request $request, Education $education): RedirectResponse
    {
        $education->update($this->validated($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Formation enregistrée.']);

        return to_route('admin.portfolio.educations.index');
    }

    public function destroy(Education $education): RedirectResponse
    {
        $education->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$education->title} » a été supprimée."]);

        return to_route('admin.portfolio.educations.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'institution_id' => ['nullable', 'integer', Rule::exists('institutions', 'id')],
            'type' => ['required', Rule::enum(EducationType::class)],
            'title' => ['required', 'string', 'max:255'],
            'speciality' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', Rule::when($request->filled('start_date'), 'after_or_equal:start_date')],
            'period_label' => ['nullable', 'string', 'max:255'],
            // null : non précisé ; rien n'est supposé.
            'is_obtained' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:20000'],
            'status' => ['required', Rule::enum(PublicationStatus::class)],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [], [
            'institution_id' => 'établissement', 'type' => 'type', 'title' => 'intitulé', 'speciality' => 'spécialité',
            'start_date' => 'début', 'end_date' => 'fin', 'period_label' => 'période affichée', 'is_obtained' => 'obtention',
            'description' => 'description', 'status' => 'statut', 'position' => 'position',
        ]);

        if (! $request->filled('position')) {
            unset($data['position']);
        }

        return $data;
    }
}
