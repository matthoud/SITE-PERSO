<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * Historique de l'état du bot (purgé après 90 jours).
 */
#[Fillable(['is_online', 'guild_count', 'member_count', 'recorded_at'])]
#[Table('bot_status_history')]
#[WithoutTimestamps]
class BotStatusHistory extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'recorded_at' => 'datetime',
            'guild_count' => 'integer',
            'member_count' => 'integer',
        ];
    }
}
