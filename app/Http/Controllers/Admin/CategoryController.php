<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryScope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Support\CategoryOptions;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Catégories d'un domaine (documentations, projets, services…), gérées sur
 * une seule page : l'URL porte le domaine, jamais mélangé avec les autres.
 */
class CategoryController extends Controller
{
    /** Domaines administrables ici : libellé, rubrique parente (fil d'Ariane, retour) et relation comptée. */
    private const SCOPES = [
        'doc' => ['label' => 'Catégories des documentations', 'section' => 'Documentations', 'back' => 'admin.docs.index', 'relation' => 'documentations'],
        'project' => ['label' => 'Catégories des projets', 'section' => 'Projets', 'back' => 'admin.projects.index', 'relation' => 'projects'],
        'service' => ['label' => 'Catégories des services', 'section' => 'Services', 'back' => 'admin.services.index', 'relation' => 'services'],
        'mission' => ['label' => 'Catégories des missions', 'section' => 'Portfolio', 'back' => 'admin.portfolio.missions.index', 'relation' => 'missions'],
        'note' => ['label' => 'Catégories des notes', 'section' => 'Notes', 'back' => 'space.notes.index', 'relation' => 'notes'],
    ];

    public function index(string $scope): Response
    {
        $config = $this->config($scope);
        $counts = Category::query()->where('scope', $scope)->withCount([$config['relation'], 'children'])->get()->keyBy('id');

        return Inertia::render('admin/categories/index', [
            'seo' => ['title' => $config['label'].' · Administration'],
            'scope' => $scope,
            'label' => $config['label'],
            'section' => $config['section'],
            'back_url' => route($config['back'], absolute: false),
            'categories' => array_map(fn (array $c): array => [
                ...$c,
                'items_count' => (int) ($counts->get($c['id'])?->getAttribute($config['relation'].'_count') ?? 0),
                'children_count' => (int) ($counts->get($c['id'])?->getAttribute('children_count') ?? 0),
            ], CategoryOptions::flat(CategoryScope::from($scope))),
        ]);
    }

    public function store(CategoryRequest $request, string $scope): RedirectResponse
    {
        $this->config($scope);
        Category::query()->create([...$this->attributes($request), 'scope' => $scope]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Catégorie ajoutée.']);

        return to_route('admin.categories.index', $scope);
    }

    public function update(CategoryRequest $request, string $scope, Category $category): RedirectResponse
    {
        $this->owned($scope, $category);
        $category->update($this->attributes($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Catégorie enregistrée.']);

        return to_route('admin.categories.index', $scope);
    }

    /**
     * Les contenus de la catégorie deviennent « sans catégorie » et ses
     * sous-catégories remontent à la racine (clés étrangères nullOnDelete).
     */
    public function destroy(string $scope, Category $category): RedirectResponse
    {
        $this->owned($scope, $category);
        $category->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "Catégorie « {$category->name} » supprimée."]);

        return to_route('admin.categories.index', $scope);
    }

    /**
     * @return array{label: string, section: string, back: string, relation: string}
     */
    private function config(string $scope): array
    {
        abort_unless(isset(self::SCOPES[$scope]), 404);

        return self::SCOPES[$scope];
    }

    private function owned(string $scope, Category $category): void
    {
        $this->config($scope);
        abort_unless($category->scope->value === $scope, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(CategoryRequest $request): array
    {
        $data = $request->safe()->except('slug');
        $data['position'] = (int) ($data['position'] ?? 0);
        $slug = $request->string('slug')->trim()->toString();

        if ($slug !== '') {
            $data['slug'] = $slug;
        }

        return $data;
    }
}
