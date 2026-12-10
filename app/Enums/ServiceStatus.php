<?php

namespace App\Enums;

/**
 * État d'un service.
 */
enum ServiceStatus: string
{
    use HasLabel;

    case Operational = 'operational';
    case Degraded = 'degraded';
    case Down = 'down';
    case Maintenance = 'maintenance';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Operational => 'Opérationnel',
            self::Degraded => 'Dégradé',
            self::Down => 'Indisponible',
            self::Maintenance => 'En maintenance',
            self::Unknown => 'Inconnu',
        };
    }
}
