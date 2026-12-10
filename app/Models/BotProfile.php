<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Présentation du bot Discord (une seule ligne).
 *
 * @property string|null $description
 * @property string|null $objectives
 * @property string|null $invite_url
 */
#[Fillable(['description', 'objectives', 'invite_url', 'avatar_media_id'])]
class BotProfile extends Model
{
    /**
     * @return BelongsTo<Media, $this>
     */
    public function avatar(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'avatar_media_id');
    }
}
