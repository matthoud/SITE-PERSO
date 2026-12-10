<?php

namespace App\Models;

use App\Enums\DocumentVisibility;
use App\Enums\PortfolioDocumentType;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Document du portfolio (CV, attestation…), à visibilité configurable.
 *
 * @property PortfolioDocumentType $type
 * @property DocumentVisibility $visibility
 */
#[Fillable(['title', 'type', 'description', 'media_id', 'visibility', 'position'])]
class PortfolioDocument extends Model
{
    use Sortable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PortfolioDocumentType::class,
            'visibility' => DocumentVisibility::class,
        ];
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }
}
