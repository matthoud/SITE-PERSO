<?php

namespace App\Http\Controllers\Admin\Portfolio;

use App\Enums\DocumentVisibility;
use App\Enums\PortfolioDocumentType;
use App\Http\Controllers\Controller;
use App\Models\PortfolioDocument;
use App\Models\User;
use App\Services\Media\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Documents du portfolio (CV, attestations…). Le fichier est privé ; la
 * visibilité choisie ici décide qui peut le télécharger (voir FileController).
 */
class DocumentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/portfolio/documents', [
            'seo' => ['title' => 'Documents du portfolio · Administration'],
            'documents' => PortfolioDocument::query()->with('file')->ordered()->get()
                ->map(fn (PortfolioDocument $d): array => [
                    'id' => $d->id,
                    'title' => $d->title,
                    'type' => $d->type->value,
                    'description' => $d->description,
                    'visibility' => $d->visibility->value,
                    'position' => $d->position,
                    'file' => $d->file === null ? null : [
                        'name' => $d->file->original_name,
                        'size' => $d->file->size,
                        'url' => $d->file->url(),
                    ],
                    // Lien non devinable à partager, seulement pour « accessible par lien ».
                    'share_url' => $d->file !== null && $d->visibility === DocumentVisibility::Link
                        ? url($d->file->downloadUrl(signed: true))
                        : null,
                ])->values()->all(),
            'types' => array_map(fn (PortfolioDocumentType $t): array => ['value' => $t->value, 'label' => $t->label()], PortfolioDocumentType::cases()),
            'visibilities' => array_map(fn (DocumentVisibility $v): array => ['value' => $v->value, 'label' => $v->label()], DocumentVisibility::cases()),
            'accept' => '.'.implode(',.', MediaStorage::extensions()),
            'max_mb' => intdiv((int) config('portal.media.max_kb'), 1024),
        ]);
    }

    public function store(Request $request, MediaStorage $storage): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $storage, $data): void {
            PortfolioDocument::query()->create([...$data, 'media_id' => $this->upload($request, $storage)]);
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Document ajouté.']);

        return to_route('admin.portfolio.documents.index');
    }

    public function update(Request $request, PortfolioDocument $document, MediaStorage $storage): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $storage, $data, $document): void {
            $previous = $document->file;
            $newFile = $this->upload($request, $storage);
            $document->update($newFile === null ? $data : [...$data, 'media_id' => $newFile]);

            // L'ancien fichier, remplacé et utilisé nulle part ailleurs, est supprimé.
            if ($newFile !== null && $previous !== null && $previous->usageCount() === 0) {
                $storage->delete($previous);
            }
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Document enregistré.']);

        return to_route('admin.portfolio.documents.index');
    }

    public function destroy(PortfolioDocument $document, MediaStorage $storage): RedirectResponse
    {
        DB::transaction(function () use ($document, $storage): void {
            $file = $document->file;
            $document->delete();

            if ($file !== null && $file->usageCount() === 0) {
                $storage->delete($file);
            }
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$document->title} » a été supprimé, avec son fichier."]);

        return to_route('admin.portfolio.documents.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(PortfolioDocumentType::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'visibility' => ['required', Rule::enum(DocumentVisibility::class)],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'file' => ['nullable', ...MediaStorage::rules()],
        ], [], [
            'title' => 'titre', 'type' => 'type', 'description' => 'description', 'visibility' => 'visibilité',
            'position' => 'position', 'file' => 'fichier',
        ]);
        unset($data['file']);

        if (! $request->filled('position')) {
            unset($data['position']);
        }

        return $data;
    }

    private function upload(Request $request, MediaStorage $storage): ?int
    {
        $file = $request->file('file');

        if ($file === null || is_array($file)) {
            return null;
        }

        /** @var User $user */
        $user = $request->user();

        return $storage->store($file, 'portfolio', $user, 'file', private: true)->id;
    }
}
