<?php

namespace App\Enums;

/**
 * Rubrique concernée par une actualité.
 */
enum NewsScope: string
{
    use HasLabel;

    case Portal = 'portal';
    case Bot = 'bot';
    case Project = 'project';
    case Service = 'service';

    public function label(): string
    {
        return match ($this) {
            self::Portal => 'Portail',
            self::Bot => 'Bot Discord',
            self::Project => 'Projet',
            self::Service => 'Service',
        };
    }
}
