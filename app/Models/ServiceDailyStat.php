<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Agrégat quotidien de disponibilité d'un service.
 *
 * @property CarbonImmutable $date
 * @property string $uptime_percent
 * @property int|null $avg_response_ms
 * @property int $checks_count
 */
#[Fillable(['service_id', 'date', 'uptime_percent', 'avg_response_ms', 'checks_count'])]
#[WithoutTimestamps]
class ServiceDailyStat extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'uptime_percent' => 'decimal:2',
            'avg_response_ms' => 'integer',
            'checks_count' => 'integer',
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
