<?php

namespace App\Enums;

/**
 * Visibilité d'une documentation.
 */
enum Visibility: string
{
    use HasLabel;

    case Public = 'public';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Public',
            self::Private => 'Privé',
        };
    }
}
