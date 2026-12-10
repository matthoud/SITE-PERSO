<?php

namespace App\Enums;

/**
 * Rôle d'un utilisateur.
 */
enum UserRole: string
{
    use HasLabel;

    case Admin = 'admin';
    case Editor = 'editor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Editor => 'Éditeur',
        };
    }
}
