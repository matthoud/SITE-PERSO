<?php

namespace App\Enums;

/**
 * Type d'expérience professionnelle.
 */
enum ExperienceType: string
{
    use HasLabel;

    case Internship = 'internship';
    case Apprenticeship = 'apprenticeship';
    case Job = 'job';

    public function label(): string
    {
        return match ($this) {
            self::Internship => 'Stage',
            self::Apprenticeship => 'Apprentissage',
            self::Job => 'Emploi',
        };
    }
}
