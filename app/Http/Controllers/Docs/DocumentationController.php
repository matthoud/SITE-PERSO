<?php

namespace App\Http\Controllers\Docs;

use App\Enums\CategoryScope;
use App\Enums\Visibility;
use App\Http\Controllers\Admin\DocumentationAttachmentController;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Documentation;
use App\Models\User;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Bibliothèque de documentations. Toutes les requêtes passent par le scope
 * visibleTo() : un invité ne voit jamais une documentation privée, ni dans les
 * listes, ni dans l'arbre, ni dans la recherche.
 */
class DocumentationController extends Controller
{
    private const UNCATEGORIZED_LABEL = 'Général';

    public function index(Request $request): Response
    {
        $user = $this->user($request);
        $term = trim((string) $request->query('q', ''));

        $results = $term === '' ? null : $this->search($user, $term)
            ->map(fn (Documentation $d): array => $this->summary($d))->values()->all();

        $latest = $this->visible($user)->with('category')->latest('published_at')->limit(6)->get();

        return Inertia::render('docs/index', [
            'seo' => [
                'title' => $term === '' ? 'Documentations' : "Recherche « {$term} » · Documentations",
                'description' => 'Procédures et notes techniques : systèmes, réseaux, virtualisation, services.',
            ],
            'tree' => $this->tree($user),
            'query' => $term,
            'results' => $results,
            'latest' => $latest->map(fn (Documentation $d): array => $this->summary($d))->values()->all(),
        ]);
    }

    public function category(Request $request, string $category): Response
    {
        $user = $this->user($request);
        $model = $this->findCategory($category);

        $docs = $this->visible($user)->with('category')
            ->where('category_id', $model?->id)
            ->ordered()
            ->get();

        $children = $model === null ? collect() : $model->children()->ordered()->get();

        abort_if($docs->isEmpty() && $children->isEmpty(), 404);

        $name = $model->name ?? self::UNCATEGORIZED_LABEL;

        return Inertia::render('docs/category', [
            'seo' => [
                'title' => $name.' · Documentations',
                'description' => $model->description ?? "Documentations de la catégorie {$name}.",
            ],
            'tree' => $this->tree($user),
            'category' => [
                'name' => $name,
                'description' => $model?->description,
                'breadcrumb' => $this->breadcrumb($model),
            ],
            'docs' => $docs->map(fn (Documentation $d): array => $this->summary($d))->values()->all(),
        ]);
    }

    public function show(Request $request, string $category, string $slug): HttpResponse
    {
        $user = $this->user($request);

        $doc = $this->visible($user)->with(['category', 'tags:id,name'])->where('slug', $slug)->firstOrFail();

        // Adresse canonique : si la documentation a changé de catégorie, l'ancienne URL redirige.
        if (($doc->category->slug ?? Documentation::UNCATEGORIZED) !== $category) {
            return redirect($doc->path(), HttpResponse::HTTP_MOVED_PERMANENTLY);
        }

        $siblings = $this->visible($user)->with('category')
            ->where('category_id', $doc->category_id)
            ->ordered()
            ->get(['id', 'title', 'slug', 'category_id']);
        $index = $siblings->search(fn (Documentation $d): bool => $d->id === $doc->id);
        $link = fn (?Documentation $d): ?array => $d === null ? null : ['title' => $d->title, 'href' => $d->path()];

        $response = Inertia::render('docs/show', [
            'seo' => [
                'title' => $doc->seo_title ?? $doc->title,
                'description' => $doc->seo_description ?? $doc->excerpt ?? Str::limit(strip_tags((string) $doc->body_html), 300),
            ],
            'tree' => $this->tree($user),
            'doc' => [
                ...$this->summary($doc),
                'html' => $doc->body_html,
                'toc' => $doc->toc ?? [],
                'reading_minutes' => Markdown::readingMinutes($doc->body_md),
                'tags' => $doc->tags->pluck('name')->values()->all(),
                'breadcrumb' => $this->breadcrumb($doc->category),
                'attachments' => DocumentationAttachmentController::list($doc),
            ],
            'previous' => $link($index === false || $index === 0 ? null : $siblings[$index - 1]),
            'next' => $link($index === false ? null : $siblings[$index + 1] ?? null),
        ]);

        $http = $response->toResponse($request);

        // Une documentation privée ne doit jamais être indexée, même consultée par l'administrateur.
        if ($doc->visibility === Visibility::Private) {
            $http->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $http;
    }

    private function user(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * @return Builder<Documentation>
     */
    private function visible(?User $user): Builder
    {
        return Documentation::query()->visibleTo($user);
    }

    private function findCategory(string $slug): ?Category
    {
        $category = Category::query()->where('scope', CategoryScope::Documentation)->where('slug', $slug)->first();

        abort_if($category === null && $slug !== Documentation::UNCATEGORIZED, 404);

        return $category;
    }

    /**
     * Recherche plein texte (index FULLTEXT de MariaDB). Les mots de moins de
     * 3 lettres ne sont pas indexés : pour eux, on cherche dans le titre.
     *
     * @return Collection<int, Documentation>
     */
    private function search(?User $user, string $term): Collection
    {
        $words = array_filter(
            preg_split('/[^\p{L}\p{N}]+/u', Str::lower($term), -1, PREG_SPLIT_NO_EMPTY) ?: [],
            fn (string $word): bool => mb_strlen($word) >= 3,
        );

        $query = $this->visible($user)->with('category')->limit(30);

        if ($words === []) {
            return $query->where('title', 'like', '%'.addcslashes($term, '%_\\').'%')->get();
        }

        $boolean = implode(' ', array_map(fn (string $word): string => '+'.$word.'*', $words));

        return $query->whereFullText(['title', 'excerpt', 'body_md'], $boolean, ['mode' => 'boolean'])->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Documentation $doc): array
    {
        return [
            'id' => $doc->id,
            'title' => $doc->title,
            'excerpt' => $doc->excerpt,
            'category' => $doc->category->name ?? self::UNCATEGORIZED_LABEL,
            'href' => $doc->path(),
            'updated_at' => $doc->updated_at?->toIso8601String(),
            'is_private' => $doc->visibility === Visibility::Private,
        ];
    }

    /**
     * Fil d'Ariane de la catégorie (parents compris).
     *
     * @return list<array{name: string, href: string}>
     */
    private function breadcrumb(?Category $category): array
    {
        $trail = [];
        $seen = [];

        while ($category !== null && ! isset($seen[$category->id])) {
            $seen[$category->id] = true;
            array_unshift($trail, ['name' => $category->name, 'href' => route('docs.category', $category->slug, absolute: false)]);
            $category = $category->parent_id === null ? null : Category::query()->find($category->parent_id);
        }

        return $trail === [] ? [['name' => self::UNCATEGORIZED_LABEL, 'href' => route('docs.category', Documentation::UNCATEGORIZED, absolute: false)]] : $trail;
    }

    /**
     * Arbre des catégories avec leurs documentations visibles. Une catégorie
     * sans documentation visible (elle et ses sous-catégories) n'apparaît pas.
     *
     * @return list<array<string, mixed>>
     */
    private function tree(?User $user): array
    {
        $categories = Category::query()->where('scope', CategoryScope::Documentation)->ordered()->get();
        $docs = $this->visible($user)->ordered()->get(['id', 'title', 'slug', 'category_id'])->groupBy(fn (Documentation $d) => $d->category_id ?? 0);

        $build = function (?int $parentId) use (&$build, $categories, $docs): array {
            $nodes = [];

            foreach ($categories->where('parent_id', $parentId) as $category) {
                $children = $build($category->id);
                $items = $docs->get($category->id, collect());

                if ($items->isEmpty() && $children === []) {
                    continue;
                }

                $nodes[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'href' => route('docs.category', $category->slug, absolute: false),
                    'children' => $children,
                    'docs' => $items->map(fn (Documentation $d): array => [
                        'title' => $d->title,
                        'href' => route('docs.show', [$category->slug, $d->slug], absolute: false),
                    ])->values()->all(),
                ];
            }

            return $nodes;
        };

        $tree = $build(null);

        if ($docs->has(0)) {
            $tree[] = [
                'id' => 0,
                'name' => self::UNCATEGORIZED_LABEL,
                'href' => route('docs.category', Documentation::UNCATEGORIZED, absolute: false),
                'children' => [],
                'docs' => $docs->get(0)->map(fn (Documentation $d): array => [
                    'title' => $d->title,
                    'href' => route('docs.show', [Documentation::UNCATEGORIZED, $d->slug], absolute: false),
                ])->values()->all(),
            ];
        }

        return $tree;
    }
}
