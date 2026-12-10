<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasMedia;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Fonctionnalité du bot présentée sur le portail. Un module du bot correspond
 * à une fonctionnalité dont le champ `module` porte la clé.
 *
 * @property bool $is_upcoming
 * @property bool $requires_activation
 * @property PublicationStatus $status
 */
#[Fillable(['module', 'title', 'description', 'is_upcoming', 'requires_activation', 'status', 'position'])]
class BotFeature extends Model
{
    use HasMedia, Publishable, Sortable;

    public function hasPublishedAtColumn(): bool
    {
        return false;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_upcoming' => 'boolean',
            'requires_activation' => 'boolean',
            'status' => PublicationStatus::class,
        ];
    }
}
