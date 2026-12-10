<?php

namespace App\Enums;

/**
 * Visibilité d'un document du portfolio.
 */
enum DocumentVisibility: string
{
    use HasLabel;

    case Public = 'public';
    case Link = 'link';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Public',
            self::Link => 'Accessible par lien',
            self::Private => 'Privé',
        };
    }
}
