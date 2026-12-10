<?php

namespace App\Http\Controllers\Space;

use App\Enums\CategoryScope;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Note;
use App\Models\User;
use App\Support\CategoryOptions;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Notes personnelles (/espace/notes). Chaque requête passe par Note::ownedBy :
 * une note d'un autre compte répond 404, comme si elle n'existait pas.
 * Jamais exposées hors de l'espace privé (ni recherche publique, ni sitemap).
 */
class NoteController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->user($request);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'category' => (string) $request->query('category', ''),
        ];

        $notes = $this->search($this->notes($user), $filters['q'])
            ->with('category:id,name')
            ->when($filters['category'] === 'aucune', fn ($q) => $q->whereNull('category_id'))
            ->when(ctype_digit($filters['category']), fn ($q) => $q->where('category_id', (int) $filters['category']))
            ->orderByDesc('is_pinned')
            ->latest('updated_at')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (Note $n): array => [
                'id' => $n->id,
                'title' => $n->title,
                // Extrait en texte brut : Markdown rendu puis balises retirées.
                'excerpt' => Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags((string) Markdown::toHtml($n->body_md)))), 180),
                'category' => $n->category?->name,
                'is_pinned' => $n->is_pinned,
                'updated_at' => $n->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('space/notes/index', [
            'seo' => ['title' => 'Notes'],
            'notes' => $notes,
            'filters' => $filters,
            'categories' => CategoryOptions::flat(CategoryScope::Note),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('space/notes/form', [
            'seo' => ['title' => 'Nouvelle note'],
            'note' => null,
            'categories' => CategoryOptions::flat(CategoryScope::Note),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $note = new Note($this->validated($request));
        $note->user()->associate($this->user($request));
        $note->save();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Note créée.']);

        return to_route('space.notes.edit', $note->id);
    }

    public function edit(Request $request, int $note): Response
    {
        $model = $this->find($request, $note);

        return Inertia::render('space/notes/form', [
            'seo' => ['title' => $model->title],
            'note' => [
                'id' => $model->id,
                'title' => $model->title,
                'category_id' => $model->category_id,
                'body_md' => $model->body_md,
                'is_pinned' => $model->is_pinned,
                'updated_at' => $model->updated_at?->toIso8601String(),
            ],
            'categories' => CategoryOptions::flat(CategoryScope::Note),
        ]);
    }

    public function update(Request $request, int $note): RedirectResponse
    {
        $model = $this->find($request, $note);
        $model->update($this->validated($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Note enregistrée.']);

        return to_route('space.notes.edit', $model->id);
    }

    public function pin(Request $request, int $note): RedirectResponse
    {
        $model = $this->find($request, $note);
        $model->update(['is_pinned' => ! $model->is_pinned]);

        return back();
    }

    public function destroy(Request $request, int $note): RedirectResponse
    {
        $model = $this->find($request, $note);
        $model->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$model->title} » a été supprimée."]);

        return to_route('space.notes.index');
    }

    /**
     * @return Builder<Note>
     */
    private function notes(User $user): Builder
    {
        return Note::query()->ownedBy($user);
    }

    private function find(Request $request, int $id): Note
    {
        return $this->notes($this->user($request))->whereKey($id)->firstOrFail();
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    /**
     * Recherche plein texte (mots de 3 lettres et plus), titre seul sinon.
     *
     * @param  Builder<Note>  $query
     * @return Builder<Note>
     */
    private function search(Builder $query, string $term): Builder
    {
        if ($term === '') {
            return $query;
        }

        $words = array_filter(
            preg_split('/[^\p{L}\p{N}]+/u', Str::lower($term), -1, PREG_SPLIT_NO_EMPTY) ?: [],
            fn (string $word): bool => mb_strlen($word) >= 3,
        );

        if ($words === []) {
            return $query->where('title', 'like', '%'.addcslashes($term, '%_\\').'%');
        }

        return $query->whereFullText(['title', 'body_md'], implode(' ', array_map(fn (string $w): string => '+'.$w.'*', $words)), ['mode' => 'boolean']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', Rule::exists(Category::class, 'id')->where('scope', CategoryScope::Note->value)],
            'body_md' => ['nullable', 'string', 'max:200000'],
            'is_pinned' => ['boolean'],
        ], [], ['title' => 'titre', 'category_id' => 'catégorie', 'body_md' => 'contenu', 'is_pinned' => 'épinglée']);
    }
}
