<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\User;
use App\Services\Media\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Médiathèque : envoi, description (texte alternatif, titre, dossier) et suppression.
 */
class MediaController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'kind' => in_array($request->query('kind'), ['image', 'document'], true) ? (string) $request->query('kind') : '',
            'folder' => trim((string) $request->query('folder', '')),
        ];

        $media = Media::query()
            ->when($filters['q'] !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('original_name', 'like', '%'.$filters['q'].'%')
                ->orWhere('title', 'like', '%'.$filters['q'].'%')
                ->orWhere('alt', 'like', '%'.$filters['q'].'%')))
            ->when($filters['kind'] === 'image', fn ($q) => $q->where('disk', MediaStorage::PUBLIC_DISK))
            ->when($filters['kind'] === 'document', fn ($q) => $q->where('disk', MediaStorage::PRIVATE_DISK))
            ->when($filters['folder'] !== '', fn ($q) => $q->where('folder', $filters['folder']))
            ->latest('id')
            ->paginate(24)
            ->withQueryString()
            ->through(fn (Media $m): array => $this->present($m));

        return Inertia::render('admin/media/index', [
            'seo' => ['title' => 'Médias · Administration'],
            'media' => $media,
            'filters' => $filters,
            'folders' => Media::query()->whereNotNull('folder')->distinct()->orderBy('folder')->pluck('folder')->values()->all(),
            'accept' => '.'.implode(',.', MediaStorage::extensions()),
            'max_mb' => intdiv((int) config('portal.media.max_kb'), 1024),
        ]);
    }

    public function store(Request $request, MediaStorage $storage): RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => MediaStorage::rules(),
            'folder' => ['nullable', 'string', 'max:60'],
        ], [], ['files' => 'fichiers', 'files.*' => 'fichier', 'folder' => 'dossier']);

        /** @var User $user */
        $user = $request->user();
        $folder = $request->filled('folder') ? trim((string) $request->input('folder')) : null;
        $count = 0;

        foreach ((array) $request->file('files') as $index => $file) {
            $storage->store($file, $folder, $user, "files.{$index}");
            $count++;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $count > 1 ? "{$count} fichiers envoyés." : 'Fichier envoyé.']);

        return to_route('admin.media.index');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $data = $request->validate([
            'alt' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'folder' => ['nullable', 'string', 'max:60'],
        ], [], ['alt' => 'texte alternatif', 'title' => 'titre', 'folder' => 'dossier']);

        $media->update($data);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Média enregistré.']);

        return back();
    }

    /**
     * Un média encore utilisé n'est pas supprimé : il faut d'abord le retirer des contenus.
     */
    public function destroy(Media $media, MediaStorage $storage): RedirectResponse
    {
        if ($media->usageCount() > 0) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "« {$media->original_name} » est encore utilisé : retire-le d'abord des contenus concernés."]);

            return back();
        }

        DB::transaction(fn () => $storage->delete($media));
        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$media->original_name} » a été supprimé."]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(Media $m): array
    {
        return [
            'id' => $m->id,
            'is_image' => $m->isImage(),
            'is_public' => $m->isPublic(),
            'url' => $m->url(),
            'thumb_url' => $m->thumbUrl(),
            'original_name' => $m->original_name,
            'mime_type' => $m->mime_type,
            'size' => $m->size,
            'width' => $m->width,
            'height' => $m->height,
            'alt' => $m->alt,
            'title' => $m->title,
            'folder' => $m->folder,
            'usage_count' => $m->usageCount(),
            'created_at' => $m->created_at?->toIso8601String(),
        ];
    }
}
