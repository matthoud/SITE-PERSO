<?php

namespace App\Models\Concerns;

use App\Enums\MediaCollection;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * Médias réutilisables rattachés à un contenu (image principale, logo, galerie, fichiers joints).
 *
 * @mixin Model
 */
trait HasMedia
{
    /**
     * @return MorphToMany<Media, $this>
     */
    public function media(): MorphToMany
    {
        return $this->morphToMany(Media::class, 'mediable')
            ->withPivot(['collection', 'position'])
            ->orderByPivot('position');
    }

    /**
     * @return MorphToMany<Media, $this>
     */
    public function mediaIn(MediaCollection $collection): MorphToMany
    {
        return $this->media()->wherePivot('collection', $collection->value);
    }
}
