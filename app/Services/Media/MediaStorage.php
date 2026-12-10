<?php

namespace App\Services\Media;

use App\Models\Media;
use App\Models\User;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Enregistre un fichier envoyé depuis l'admin :
 * - type vérifié deux fois (extension sur liste blanche, type MIME réel lu dans le contenu) ;
 * - SVG et tout type absent de config('portal.media') refusés ;
 * - nom de fichier aléatoire, le nom d'origine n'est gardé qu'en base ;
 * - images réencodées en WebP (métadonnées EXIF retirées) ; publiques (disque `media`,
 *   en plusieurs largeurs) sauf si $private ;
 * - autres fichiers, et tout fichier $private, sur le disque `media_private`,
 *   servis par FileController après vérification des droits.
 */
class MediaStorage
{
    public const PUBLIC_DISK = 'media';

    public const PRIVATE_DISK = 'media_private';

    /** Plus grande largeur gardée pour l'image principale. */
    private const MAX_WIDTH = 2000;

    private const WEBP_QUALITY = 82;

    /**
     * Extensions acceptées, pour la validation et l'attribut accept du champ.
     *
     * @return list<string>
     */
    public static function extensions(): array
    {
        return array_values(array_unique([
            ...array_keys((array) config('portal.media.images')),
            ...array_keys((array) config('portal.media.documents')),
        ]));
    }

    /**
     * Règles de validation d'un fichier envoyé (le contrôle du contenu est fait par store()).
     *
     * @return list<string>
     */
    public static function rules(): array
    {
        return ['file', 'max:'.(int) config('portal.media.max_kb'), 'extensions:'.implode(',', self::extensions())];
    }

    public function store(UploadedFile $file, ?string $folder = null, ?User $uploader = null, string $attribute = 'file', bool $private = false): Media
    {
        $extension = strtolower($file->getClientOriginalExtension());
        // Type lu dans le contenu, jamais déduit du nom ni du type annoncé par le navigateur.
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());

        /** @var array<string, list<string>> $images */
        $images = (array) config('portal.media.images');
        /** @var array<string, list<string>> $documents */
        $documents = (array) config('portal.media.documents');

        if (isset($images[$extension]) && in_array($mime, $images[$extension], true)) {
            return $this->storeImage($file, $folder, $uploader, $attribute, $private);
        }

        if (isset($documents[$extension]) && in_array($mime, $documents[$extension], true)) {
            return $this->storeDocument($file, $extension, $mime, $folder, $uploader);
        }

        throw ValidationException::withMessages([
            $attribute => "Le contenu de « {$this->originalName($file)} » ne correspond pas à un type accepté.",
        ]);
    }

    /**
     * Supprime le fichier, ses variantes et la ligne en base.
     */
    public function delete(Media $media): void
    {
        $disk = Storage::disk($media->disk);
        $disk->delete([$media->path, ...array_values($media->variants ?? [])]);
        $media->delete();
    }

    private function storeImage(UploadedFile $file, ?string $folder, ?User $uploader, string $attribute, bool $private): Media
    {
        $size = @getimagesize($file->getRealPath());
        $maxPixels = (int) config('portal.media.image_max_pixels');

        if ($size === false || $maxPixels < $size[0] * $size[1]) {
            throw ValidationException::withMessages([
                $attribute => "« {$this->originalName($file)} » n'est pas une image lisible ou dépasse ".intdiv($maxPixels, 1_000_000).' millions de pixels.',
            ]);
        }

        try {
            $manager = ImageManager::gd();
            $image = $manager->read($file->getRealPath());
        } catch (Throwable) {
            throw ValidationException::withMessages([$attribute => "« {$this->originalName($file)} » n'est pas une image lisible."]);
        }

        $base = $this->basePath();
        $diskName = $private ? self::PRIVATE_DISK : self::PUBLIC_DISK;
        $disk = Storage::disk($diskName);

        // Une seule image en mémoire : réduite pas à pas, de la plus grande largeur à la plus petite.
        $image->scaleDown(width: self::MAX_WIDTH);
        [$width, $height] = [$image->width(), $image->height()];
        $encoded = (string) $image->toWebp(self::WEBP_QUALITY);
        $disk->put("{$base}.webp", $encoded);

        $variants = [];
        /** @var list<int> $widths */
        $widths = (array) config('portal.media.image_widths');
        rsort($widths);
        // Les variantes servent au srcset des pages publiques : inutiles pour un fichier privé.
        foreach ($private ? [] : $widths as $variantWidth) {
            if ($variantWidth < $width) {
                $variants[$variantWidth] = "{$base}-{$variantWidth}.webp";
                $disk->put($variants[$variantWidth], (string) $image->scaleDown(width: $variantWidth)->toWebp(self::WEBP_QUALITY));
            }
        }
        ksort($variants);

        return Media::query()->create([
            'disk' => $diskName,
            'path' => "{$base}.webp",
            'original_name' => $this->originalName($file),
            'mime_type' => 'image/webp',
            'size' => strlen($encoded),
            'width' => $width,
            'height' => $height,
            'folder' => $folder,
            'variants' => $variants === [] ? null : $variants,
            'uploaded_by' => $uploader?->id,
        ]);
    }

    private function storeDocument(UploadedFile $file, string $extension, string $mime, ?string $folder, ?User $uploader): Media
    {
        $path = "{$this->basePath()}.{$extension}";
        Storage::disk(self::PRIVATE_DISK)->putFileAs(dirname($path), $file, basename($path));

        return Media::query()->create([
            'disk' => self::PRIVATE_DISK,
            'path' => $path,
            'original_name' => $this->originalName($file),
            'mime_type' => $mime,
            'size' => (int) $file->getSize(),
            'folder' => $folder,
            'uploaded_by' => $uploader?->id,
        ]);
    }

    /** Chemin sans extension : année/mois/nom aléatoire. */
    private function basePath(): string
    {
        return now()->format('Y/m').'/'.Str::lower(Str::random(32));
    }

    /** Nom d'origine nettoyé (affichage et nom proposé au téléchargement). */
    private function originalName(UploadedFile $file): string
    {
        $name = preg_replace('/[^\pL\pN._ -]+/u', '-', $file->getClientOriginalName()) ?? 'fichier';

        return Str::limit(trim($name, '-. ') ?: 'fichier', 200, '');
    }
}
