<?php

namespace App\Models;

use App\Enums\HomeBlockType;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Bloc de la page d'accueil, ordonnable et masquable.
 *
 * @property HomeBlockType $type
 * @property array<string, mixed>|null $settings
 */
#[Fillable(['type', 'title', 'settings', 'is_visible', 'position'])]
class HomeBlock extends Model
{
    use Sortable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => HomeBlockType::class,
            'settings' => 'array',
            'is_visible' => 'boolean',
        ];
    }
}
