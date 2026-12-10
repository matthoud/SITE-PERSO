<?php

namespace App\Enums;

/**
 * Source de l'état d'un service.
 */
enum MonitoringType: string
{
    use HasLabel;

    case None = 'none';
    case Http = 'http';
    case UptimeKuma = 'uptime_kuma';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Statut manuel',
            self::Http => 'Vérification HTTP',
            self::UptimeKuma => 'Uptime Kuma',
        };
    }
}
