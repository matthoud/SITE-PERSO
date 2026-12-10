<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Dernier état connu du bot, alimenté par le heartbeat signé (une seule ligne).
 *
 * @property bool $is_online
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $last_heartbeat_at
 * @property int|null $guild_count
 * @property int|null $member_count
 */
#[Fillable(['is_online', 'version', 'started_at', 'guild_count', 'member_count', 'active_modules', 'last_heartbeat_at'])]
#[Table('bot_status')]
class BotStatus extends Model
{
    /**
     * En ligne seulement si le bot a envoyé un signal récemment :
     * un bot arrêté brutalement ne peut pas signaler sa propre coupure.
     */
    public function isLive(): bool
    {
        $limit = now()->subMinutes((int) config('portal.bot_offline_after_minutes'));

        return $this->is_online && $this->last_heartbeat_at !== null && $this->last_heartbeat_at->greaterThanOrEqualTo($limit);
    }

    /**
     * État affiché : « unknown » tant que le bot n'a jamais envoyé de signal.
     */
    public function state(): string
    {
        return match (true) {
            $this->last_heartbeat_at === null => 'unknown',
            $this->isLive() => 'online',
            default => 'offline',
        };
    }

    /**
     * La table ne contient qu'une ligne, créée à la première lecture.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], ['is_online' => false]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'started_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'guild_count' => 'integer',
            'member_count' => 'integer',
            'active_modules' => 'integer',
        ];
    }
}
