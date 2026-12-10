<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryScope;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DocumentationRequest;
use App\Models\Documentation;
use App\Models\DocumentationRevision;
use App\Models\Tag;
use App\Services\Media\MediaStorage;
use App\Support\CategoryOptions;
use App\Support\Terms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration des documentations : liste, création, modification,
 * historique des versions et suppression (corbeille).
 */
class DocumentationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'visibility' => (string) $request->query('visibility', ''),
            'category' => (string) $request->query('category', ''),
        ];

        $docs = Documentation::query()
            ->with('category:id,name,slug')
            ->when($filters['q'] !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($filters['q'], '%_\\').'%'))
            ->when($filters['status'] === 'draft', fn ($q) => $q->where('status', PublicationStatus::Draft->value))
            ->when($filters['status'] === 'published', fn ($q) => $q->published())
            ->when($filters['status'] === 'scheduled', fn ($q) => $q->where('status', PublicationStatus::Published->value)->where('published_at', '>', now()))
            ->when(in_array($filters['visibility'], ['public', 'private'], true), fn ($q) => $q->where('visibility', $filters['visibility']))
            ->when($filters['category'] === 'none', fn ($q) => $q->whereNull('category_id'))
            ->when(ctype_digit($filters['category']), fn ($q) => $q->where('category_id', (int) $filters['category']))
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Documentation $d): array => [
                'id' => $d->id,
                'title' => $d->title,
                'category' => $d->category?->name,
                'visibility' => ['value' => $d->visibility->value, 'label' => $d->visibility->label()],
                'state' => $this->state($d),
                'updated_at' => $d->updated_at?->toIso8601String(),
                'public_url' => $d->isPublished() ? $d->path() : null,
                'edit_url' => route('admin.docs.edit', $d->id, absolute: false),
            ]);

        return Inertia::render('admin/docs/index', [
            'seo' => ['title' => 'Documentations · Administration'],
            'docs' => $docs,
            'filters' => $filters,
            'categories' => CategoryOptions::flat(CategoryScope::Documentation),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/docs/form', [
            ...$this->formOptions(),
            'seo' => ['title' => 'Nouvelle documentation · Administration'],
            'doc' => null,
            'revisions' => [],
        ]);
    }

    public function store(DocumentationRequest $request): RedirectResponse
    {
        $doc = DB::transaction(function () use ($request): Documentation {
            $doc = new Documentation($this->attributes($request));
            $doc->author_id = $request->user()?->getAuthIdentifier();
            $doc->save();
            $doc->tags()->sync(Terms::ids(Tag::class, $request->array('tags')));

            return $doc;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Documentation créée.']);

        return to_route('admin.docs.edit', $doc->id);
    }

    public function edit(Documentation $documentation): Response
    {
        $documentation->load(['tags:id,name', 'category:id,slug']);

        return Inertia::render('admin/docs/form', [
            ...$this->formOptions(),
            'seo' => ['title' => $documentation->title.' · Administration'],
            'doc' => [
                'id' => $documentation->id,
                'title' => $documentation->title,
                'slug' => $documentation->slug,
                'category_id' => $documentation->category_id,
                'excerpt' => $documentation->excerpt,
                'body_md' => $documentation->body_md,
                'visibility' => $documentation->visibility->value,
                'status' => $documentation->status->value,
                'published_at' => $documentation->published_at?->format('Y-m-d\TH:i'),
                'tags' => $documentation->tags->pluck('name')->values()->all(),
                'seo_title' => $documentation->seo_title,
                'seo_description' => $documentation->seo_description,
                'state' => $this->state($documentation),
                'public_url' => $documentation->isPublished() ? $documentation->path() : null,
                'updated_at' => $documentation->updated_at?->toIso8601String(),
            ],
            'attachments' => DocumentationAttachmentController::list($documentation),
            'accept' => '.'.implode(',.', MediaStorage::extensions()),
            'revisions' => $documentation->revisions()->with('user:id,name')->latest('id')->limit(15)->get()
                ->map(fn (DocumentationRevision $r): array => [
                    'id' => $r->id,
                    'title' => $r->title,
                    'author' => $r->user?->name,
                    'created_at' => $r->created_at->toIso8601String(),
                    'restore_url' => route('admin.docs.revisions.restore', [$documentation->id, $r->id], absolute: false),
                ])->values()->all(),
        ]);
    }

    public function update(DocumentationRequest $request, Documentation $documentation): RedirectResponse
    {
        DB::transaction(function () use ($request, $documentation): void {
            $attributes = $this->attributes($request);
            $this->keepRevision($documentation, $request, $attributes);
            $documentation->update($attributes);
            $documentation->tags()->sync(Terms::ids(Tag::class, $request->array('tags')));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Documentation enregistrée.']);

        return to_route('admin.docs.edit', $documentation->id);
    }

    /**
     * Remet le titre et le contenu d'une version antérieure ; la version
     * actuelle est d'abord conservée dans l'historique.
     */
    public function restoreRevision(Request $request, Documentation $documentation, DocumentationRevision $revision): RedirectResponse
    {
        abort_unless($revision->documentation_id === $documentation->id, 404);

        DB::transaction(function () use ($request, $documentation, $revision): void {
            $attributes = ['title' => $revision->title, 'body_md' => $revision->body_md];
            $this->keepRevision($documentation, $request, $attributes);
            $documentation->update($attributes);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Version restaurée.']);

        return to_route('admin.docs.edit', $documentation->id);
    }

    public function destroy(Documentation $documentation): RedirectResponse
    {
        $documentation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$documentation->title} » a été supprimée."]);

        return to_route('admin.docs.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => CategoryOptions::flat(CategoryScope::Documentation),
            'tag_suggestions' => Tag::query()->orderBy('name')->limit(200)->pluck('name')->values()->all(),
            'statuses' => array_map(fn (PublicationStatus $s): array => ['value' => $s->value, 'label' => $s->label()], PublicationStatus::cases()),
            'visibilities' => array_map(fn (Visibility $v): array => ['value' => $v->value, 'label' => $v->label()], Visibility::cases()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(DocumentationRequest $request): array
    {
        $data = $request->safe()->except(['tags', 'slug']);
        $slug = $request->string('slug')->trim()->toString();

        if ($slug !== '') {
            $data['slug'] = $slug;
        }

        // Un brouillon n'a pas de date de publication ; publié sans date = maintenant (trait Publishable).
        if (($data['status'] ?? null) === PublicationStatus::Draft->value) {
            $data['published_at'] = null;
        }

        return $data;
    }

    /**
     * Conserve la version actuelle avant une modification du titre ou du contenu.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function keepRevision(Documentation $doc, Request $request, array $attributes): void
    {
        $changed = ($attributes['title'] ?? $doc->title) !== $doc->title
            || (string) ($attributes['body_md'] ?? '') !== (string) $doc->body_md;

        if ($changed) {
            $doc->revisions()->create([
                'user_id' => $request->user()?->getAuthIdentifier(),
                'title' => $doc->title,
                'body_md' => $doc->body_md,
            ]);
        }
    }

    /**
     * @return array{value: string, label: string}
     */
    private function state(Documentation $doc): array
    {
        return match (true) {
            $doc->status === PublicationStatus::Draft => ['value' => 'draft', 'label' => 'Brouillon'],
            $doc->published_at !== null && $doc->published_at->isFuture() => ['value' => 'scheduled', 'label' => 'Programmée'],
            default => ['value' => 'published', 'label' => 'Publiée'],
        };
    }
}
