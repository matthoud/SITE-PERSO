<?php

namespace App\Enums;

/**
 * Rubrique à laquelle appartient une catégorie.
 */
enum CategoryScope: string
{
    use HasLabel;

    case Project = 'project';
    case Documentation = 'doc';
    case Note = 'note';
    case Service = 'service';
    case Mission = 'mission';

    public function label(): string
    {
        return match ($this) {
            self::Project => 'Projets',
            self::Documentation => 'Documentations',
            self::Note => 'Notes',
            self::Service => 'Services',
            self::Mission => 'Missions',
        };
    }
}
