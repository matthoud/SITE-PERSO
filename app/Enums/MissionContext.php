<?php

namespace App\Enums;

/**
 * Cadre dans lequel une mission a été réalisée.
 */
enum MissionContext: string
{
    use HasLabel;

    case Training = 'training';
    case Internship = 'internship';
    case Apprenticeship = 'apprenticeship';
    case Professional = 'professional';

    public function label(): string
    {
        return match ($this) {
            self::Training => 'Formation',
            self::Internship => 'Stage',
            self::Apprenticeship => 'Apprentissage',
            self::Professional => 'Professionnel',
        };
    }
}
