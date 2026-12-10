<?php

namespace App\Models;

use App\Enums\ServiceStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mesure brute de disponibilité (conservée 90 jours, agrégée par jour).
 *
 * @property ServiceStatus $status
 * @property CarbonImmutable $checked_at
 * @property int|null $response_ms
 */
#[Fillable(['service_id', 'status', 'response_ms', 'checked_at'])]
#[WithoutTimestamps]
class ServiceCheck extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ServiceStatus::class,
            'checked_at' => 'datetime',
            'response_ms' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
