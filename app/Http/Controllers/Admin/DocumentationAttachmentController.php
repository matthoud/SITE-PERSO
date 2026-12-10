<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Models\Documentation;
use App\Models\Media;
use App\Models\User;
use App\Services\Media\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Fichiers joints d'une documentation. Ils suivent la visibilité de la
 * documentation : joints à une doc privée, ils ne sont servis qu'à l'administrateur.
 */
class DocumentationAttachmentController extends Controller
{
    public function store(Request $request, Documentation $documentation, MediaStorage $storage): RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => MediaStorage::rules(),
        ], [], ['files' => 'fichiers', 'files.*' => 'fichier']);

        /** @var User $user */
        $user = $request->user();
        $position = (int) $documentation->mediaIn(MediaCollection::Attachment)->max('position');

        DB::transaction(function () use ($request, $documentation, $storage, $user, &$position): void {
            foreach ((array) $request->file('files') as $index => $file) {
                $media = $storage->store($file, 'docs', $user, "files.{$index}", private: true);
                $documentation->media()->attach($media->id, ['collection' => MediaCollection::Attachment->value, 'position' => ++$position]);
            }
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Fichiers joints ajoutés.']);

        return back();
    }

    /**
     * Retire le fichier de la documentation ; il est supprimé s'il ne sert plus ailleurs.
     */
    public function destroy(Documentation $documentation, Media $media, MediaStorage $storage): RedirectResponse
    {
        $detached = $documentation->media()->wherePivot('collection', MediaCollection::Attachment->value)->detach($media->id);
        abort_if($detached === 0, 404);

        if ($media->usageCount() === 0) {
            $storage->delete($media);
        }
        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$media->original_name} » a été retiré."]);

        return back();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function list(Documentation $documentation): array
    {
        return array_values($documentation->mediaIn(MediaCollection::Attachment)->get()
            ->map(fn (Media $m): array => [
                'id' => $m->id,
                'name' => $m->original_name,
                'size' => $m->size,
                'is_image' => $m->isImage(),
                'url' => $m->url(),
            ])->all());
    }
}
