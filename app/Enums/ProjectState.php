<?php

namespace App\Enums;

/**
 * État d'avancement d'un projet.
 */
enum ProjectState: string
{
    use HasLabel;

    case Development = 'development';
    case Production = 'production';
    case Paused = 'paused';
    case Done = 'done';
    case Abandoned = 'abandoned';

    public function label(): string
    {
        return match ($this) {
            self::Development => 'En développement',
            self::Production => 'En production',
            self::Paused => 'En pause',
            self::Done => 'Terminé',
            self::Abandoned => 'Abandonné',
        };
    }
}
