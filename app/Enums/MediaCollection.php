<?php

namespace App\Enums;

/**
 * Rôle d'un média rattaché à un contenu.
 */
enum MediaCollection: string
{
    use HasLabel;

    case Cover = 'cover';
    case Logo = 'logo';
    case Gallery = 'gallery';
    case Attachment = 'attachment';

    public function label(): string
    {
        return match ($this) {
            self::Cover => 'Image principale',
            self::Logo => 'Logo',
            self::Gallery => 'Galerie',
            self::Attachment => 'Fichier joint',
        };
    }
}
