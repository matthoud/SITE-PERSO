<?php

namespace App\Http\Controllers\Admin\Portfolio;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\Technology;
use App\Support\Terms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Compétences affichées sur le portfolio, par catégorie. Le niveau (1 à 5)
 * est facultatif : vide, aucun niveau n'est affiché ni déduit.
 */
class SkillController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/portfolio/skills', [
            'seo' => ['title' => 'Compétences · Administration'],
            'categories' => SkillCategory::query()->ordered()
                ->with(['skills' => fn ($q) => $q->ordered()->with('technologies:id,name')])
                ->get()
                ->map(fn (SkillCategory $c): array => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'description' => $c->description,
                    'position' => $c->position,
                    'skills' => $c->skills->map(fn (Skill $s): array => [
                        'id' => $s->id,
                        'skill_category_id' => $s->skill_category_id,
                        'name' => $s->name,
                        'description' => $s->description,
                        'level' => $s->level,
                        'position' => $s->position,
                        'technologies' => $s->technologies->pluck('name')->values()->all(),
                    ])->values()->all(),
                ])->values()->all(),
            'technology_suggestions' => Technology::query()->orderBy('name')->limit(300)->pluck('name')->values()->all(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        SkillCategory::query()->create($this->category($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Catégorie ajoutée.']);

        return to_route('admin.portfolio.skills.index');
    }

    public function updateCategory(Request $request, SkillCategory $category): RedirectResponse
    {
        $category->update($this->category($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Catégorie enregistrée.']);

        return to_route('admin.portfolio.skills.index');
    }

    /**
     * Supprime aussi les compétences de la catégorie (clé étrangère cascadeOnDelete).
     */
    public function destroyCategory(SkillCategory $category): RedirectResponse
    {
        $category->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "Catégorie « {$category->name} » supprimée."]);

        return to_route('admin.portfolio.skills.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->skill($request);
        $skill = Skill::query()->create($data['attributes']);
        $skill->technologies()->sync(Terms::ids(Technology::class, $data['technologies']));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Compétence ajoutée.']);

        return to_route('admin.portfolio.skills.index');
    }

    public function update(Request $request, Skill $skill): RedirectResponse
    {
        $data = $this->skill($request);
        $skill->update($data['attributes']);
        $skill->technologies()->sync(Terms::ids(Technology::class, $data['technologies']));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Compétence enregistrée.']);

        return to_route('admin.portfolio.skills.index');
    }

    public function destroy(Skill $skill): RedirectResponse
    {
        $skill->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$skill->name} » a été supprimée."]);

        return to_route('admin.portfolio.skills.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function category(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [], ['name' => 'nom', 'description' => 'description', 'position' => 'position']);

        if (! $request->filled('position')) {
            unset($data['position']);
        }

        return $data;
    }

    /**
     * @return array{attributes: array<string, mixed>, technologies: array<int, mixed>}
     */
    private function skill(Request $request): array
    {
        $data = $request->validate([
            'skill_category_id' => ['required', 'integer', Rule::exists('skill_categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'level' => ['nullable', 'integer', 'between:1,5'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'technologies' => ['array', 'max:20'],
            'technologies.*' => ['string', 'max:60', 'distinct:ignore_case'],
        ], [], [
            'skill_category_id' => 'catégorie', 'name' => 'nom', 'description' => 'description', 'level' => 'niveau',
            'position' => 'position', 'technologies' => 'technologies', 'technologies.*' => 'technologie',
        ]);

        $attributes = collect($data)->except(['technologies', 'position'])->all();

        if ($request->filled('position')) {
            $attributes['position'] = $request->integer('position');
        }

        return ['attributes' => $attributes, 'technologies' => $data['technologies'] ?? []];
    }
}
