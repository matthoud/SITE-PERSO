<?php

namespace App\Enums;

/**
 * Type d'élément du parcours scolaire.
 */
enum EducationType: string
{
    use HasLabel;

    case Diploma = 'diploma';
    case Training = 'training';
    case Certification = 'certification';

    public function label(): string
    {
        return match ($this) {
            self::Diploma => 'Diplôme',
            self::Training => 'Formation',
            self::Certification => 'Certification',
        };
    }
}
