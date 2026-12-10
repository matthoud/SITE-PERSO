<?php

namespace App\Enums;

/**
 * Origine d'une donnée du bot (patchnote, commande) : saisie dans l'admin ou envoyée par le bot.
 */
enum DataSource: string
{
    use HasLabel;

    case Manual = 'manual';
    case Bot = 'bot';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Saisie manuelle',
            self::Bot => 'Reçue du bot',
        };
    }
}
