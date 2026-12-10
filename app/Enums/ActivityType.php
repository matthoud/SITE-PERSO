<?php

namespace App\Enums;

/**
 * Type d'événement du fil d'actualité.
 */
enum ActivityType: string
{
    use HasLabel;

    case Created = 'created';
    case Updated = 'updated';
    case Published = 'published';
    case Release = 'release';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Ajout',
            self::Updated => 'Mise à jour',
            self::Published => 'Publication',
            self::Release => 'Nouvelle version',
        };
    }
}
