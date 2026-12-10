<?php

namespace App\Models;

use App\Services\Media\MediaStorage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Fichier envoyé (image ou document), réutilisable dans plusieurs rubriques.
 * Disque public `media` : images de la médiathèque, servies directement.
 * Disque privé `media_private` : documents et pièces jointes, servis par
 * FileController après vérification des droits.
 *
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property int|null $width
 * @property int|null $height
 * @property array<int, string>|null $variants largeur => chemin
 */
#[Fillable(['disk', 'path', 'original_name', 'mime_type', 'size', 'width', 'height', 'alt', 'title', 'folder', 'variants', 'uploaded_by'])]
#[Table('media')]
class Media extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function isPublic(): bool
    {
        return $this->disk === MediaStorage::PUBLIC_DISK;
    }

    /** Adresse du fichier : directe s'il est public, sinon via FileController. */
    public function url(): string
    {
        return $this->isPublic() ? Storage::disk($this->disk)->url($this->path) : $this->downloadUrl();
    }

    /** Vignette d'une image (variante de 480 px si elle existe) ; null pour un document. */
    public function thumbUrl(): ?string
    {
        if (! $this->isImage()) {
            return null;
        }

        return $this->isPublic() ? Storage::disk($this->disk)->url($this->variants[480] ?? $this->path) : $this->downloadUrl();
    }

    /** Valeur de l'attribut srcset (variantes + image principale). */
    public function srcset(): ?string
    {
        if (! $this->isImage() || ! $this->isPublic()) {
            return null;
        }

        $disk = Storage::disk($this->disk);
        $sources = [];

        foreach ($this->variants ?? [] as $width => $path) {
            $sources[] = $disk->url($path).' '.$width.'w';
        }
        $sources[] = $disk->url($this->path).' '.$this->width.'w';

        return implode(', ', $sources);
    }

    /** Nom proposé au téléchargement. */
    public function downloadName(): string
    {
        return Str::slug(pathinfo($this->original_name, PATHINFO_FILENAME)) ?: 'fichier';
    }

    /**
     * Adresse de téléchargement d'un document, vérifiée par FileController.
     * $signed : lien non devinable pour un document « accessible par lien ».
     */
    public function downloadUrl(bool $signed = false): string
    {
        $parameters = ['media' => $this->id, 'name' => $this->downloadName().'.'.pathinfo($this->path, PATHINFO_EXTENSION)];

        return $signed
            ? URL::signedRoute('files.show', $parameters, absolute: false)
            : route('files.show', $parameters, absolute: false);
    }

    /**
     * Nombre de contenus qui utilisent ce média (suppression refusée tant qu'il sert).
     */
    public function usageCount(): int
    {
        return DB::table('mediables')->where('media_id', $this->id)->count()
            + DB::table('portfolio_documents')->where('media_id', $this->id)->count()
            + DB::table('organizations')->where('logo_media_id', $this->id)->count()
            + DB::table('portfolio_profiles')->where('photo_media_id', $this->id)->count()
            + DB::table('bot_profiles')->where('avatar_media_id', $this->id)->count();
    }
}
