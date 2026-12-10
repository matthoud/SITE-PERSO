<?php

namespace App\Enums;

/**
 * Publication d'un contenu.
 */
enum PublicationStatus: string
{
    use HasLabel;

    case Draft = 'draft';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Published => 'Publié',
        };
    }
}
