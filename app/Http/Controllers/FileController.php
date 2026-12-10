<?php

namespace App\Http\Controllers;

use App\Enums\DocumentVisibility;
use App\Models\Documentation;
use App\Models\Media;
use App\Models\PortfolioDocument;
use App\Models\User;
use App\Services\Media\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sert les documents privés (/fichiers/{id}/{nom}). Les droits sont vérifiés
 * ici, côté serveur ; un fichier inaccessible répond 404, comme s'il n'existait pas.
 *
 * Accès accordé :
 * - à un administrateur ;
 * - à tous pour un document du portfolio public ;
 * - avec un lien signé pour un document du portfolio « accessible par lien » ;
 * - à qui peut lire une documentation dont c'est une pièce jointe.
 */
class FileController extends Controller
{
    public function __invoke(Request $request, Media $media): StreamedResponse
    {
        abort_unless($media->disk === MediaStorage::PRIVATE_DISK, 404);

        /** @var User|null $user */
        $user = $request->user();
        $public = $this->isPublic($media);

        abort_unless($user?->isAdmin() || $public || $this->isReachable($request, $media, $user), 404);

        $inline = $media->mime_type === 'application/pdf' || $media->isImage();
        $headers = [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $public ? 'public, max-age=3600' : 'private, no-store',
        ];

        if (! $public) {
            $headers['X-Robots-Tag'] = 'noindex, nofollow';
        }

        $name = $media->downloadName().'.'.pathinfo($media->path, PATHINFO_EXTENSION);

        return Storage::disk(MediaStorage::PRIVATE_DISK)->response($media->path, $name, $headers, $inline ? 'inline' : 'attachment');
    }

    private function isPublic(Media $media): bool
    {
        return PortfolioDocument::query()
            ->where('media_id', $media->id)
            ->where('visibility', DocumentVisibility::Public->value)
            ->exists();
    }

    private function isReachable(Request $request, Media $media, ?User $user): bool
    {
        // Lien signé relatif (voir Media::downloadUrl) : le domaine n'entre pas dans la signature.
        if ($request->hasValidSignature(absolute: false) && PortfolioDocument::query()
            ->where('media_id', $media->id)
            ->where('visibility', DocumentVisibility::Link->value)
            ->exists()) {
            return true;
        }

        return Documentation::query()
            ->visibleTo($user)
            ->whereHas('media', fn ($q) => $q->whereKey($media->id))
            ->exists();
    }
}
