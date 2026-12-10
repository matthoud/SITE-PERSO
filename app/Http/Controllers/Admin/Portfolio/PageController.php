<?php

namespace App\Http\Controllers\Admin\Portfolio;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pages libres du portfolio (ex. /portfolio/bts-sio).
 */
class PageController extends Controller
{
    /** Adresses déjà prises par les routes du portfolio. */
    private const RESERVED = ['missions', 'experiences'];

    public function index(): Response
    {
        return Inertia::render('admin/portfolio/pages/index', [
            'seo' => ['title' => 'Pages du portfolio · Administration'],
            'pages' => $this->query()->ordered()->get()->map(fn (Page $p): array => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'position' => $p->position,
                'is_published' => $p->isPublished(),
                'public_url' => $p->isPublished() ? route('portfolio.pages.show', $p->slug, absolute: false) : null,
                'edit_url' => route('admin.portfolio.pages.edit', $p->id, absolute: false),
            ])->values()->all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/portfolio/pages/form', [
            'seo' => ['title' => 'Nouvelle page · Administration'],
            'page' => null,
            'statuses' => $this->statuses(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $page = Page::query()->create([...$this->validated($request), 'section' => 'portfolio']);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Page créée.']);

        return to_route('admin.portfolio.pages.edit', $page->id);
    }

    public function edit(int $page): Response
    {
        $model = $this->find($page);

        return Inertia::render('admin/portfolio/pages/form', [
            'seo' => ['title' => $model->title.' · Administration'],
            'page' => [
                'id' => $model->id,
                'title' => $model->title,
                'slug' => $model->slug,
                'body' => $model->body,
                'status' => $model->status->value,
                'published_at' => $model->published_at?->format('Y-m-d\TH:i'),
                'position' => $model->position,
                'seo_title' => $model->seo_title,
                'seo_description' => $model->seo_description,
                'public_url' => $model->isPublished() ? route('portfolio.pages.show', $model->slug, absolute: false) : null,
                'updated_at' => $model->updated_at?->toIso8601String(),
            ],
            'statuses' => $this->statuses(),
        ]);
    }

    public function update(Request $request, int $page): RedirectResponse
    {
        $model = $this->find($page);
        $model->update($this->validated($request, $model));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Page enregistrée.']);

        return to_route('admin.portfolio.pages.edit', $model->id);
    }

    public function destroy(int $page): RedirectResponse
    {
        $model = $this->find($page);
        $model->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$model->title} » a été supprimée."]);

        return to_route('admin.portfolio.pages.index');
    }

    /**
     * @return Builder<Page>
     */
    private function query(): Builder
    {
        return Page::query()->where('section', 'portfolio');
    }

    /**
     * Seules les pages du portfolio se gèrent ici.
     */
    private function find(int $id): Page
    {
        return $this->query()->findOrFail($id);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statuses(): array
    {
        return array_map(fn (PublicationStatus $s): array => ['value' => $s->value, 'label' => $s->label()], PublicationStatus::cases());
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Page $page = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn(self::RESERVED), Rule::unique('pages', 'slug')->ignore($page?->id)],
            'body' => ['nullable', 'string', 'max:200000'],
            'status' => ['required', Rule::enum(PublicationStatus::class)],
            'published_at' => ['nullable', 'date'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ], [
            'slug.regex' => "L'adresse ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.",
            'slug.not_in' => 'Cette adresse est déjà utilisée par le portfolio.',
        ], [
            'title' => 'titre', 'slug' => 'adresse', 'body' => 'contenu', 'status' => 'statut',
            'published_at' => 'date de publication', 'position' => 'position',
            'seo_title' => 'titre pour les moteurs de recherche', 'seo_description' => 'description pour les moteurs de recherche',
        ]);

        foreach (['slug', 'position'] as $key) {
            if (! $request->filled($key)) {
                unset($data[$key]);
            }
        }

        if ($data['status'] === PublicationStatus::Draft->value) {
            $data['published_at'] = null;
        }

        return $data;
    }
}
