<?php

namespace App\Models;

use App\Enums\MonitoringType;
use App\Enums\ServiceStatus;
use App\Models\Concerns\HasMedia;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Sortable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Service hébergé présenté publiquement.
 *
 * @property MonitoringType $monitoring
 * @property ServiceStatus|null $manual_status
 * @property ServiceStatus $current_status
 * @property CarbonImmutable|null $last_checked_at
 * @property int|null $last_response_ms
 * @property bool $is_public
 */
#[Fillable(['category_id', 'name', 'slug', 'description', 'public_url', 'monitoring', 'kuma_monitor_id', 'check_url', 'manual_status', 'current_status', 'last_response_ms', 'last_checked_at', 'is_public', 'position'])]
#[Hidden(['check_url', 'kuma_monitor_id'])]
class Service extends Model
{
    use HasMedia, HasSlug, SoftDeletes, Sortable;

    public function slugSource(): string
    {
        return 'name';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monitoring' => MonitoringType::class,
            'manual_status' => ServiceStatus::class,
            'current_status' => ServiceStatus::class,
            'is_public' => 'boolean',
            'last_checked_at' => 'datetime',
            'kuma_monitor_id' => 'integer',
            'last_response_ms' => 'integer',
        ];
    }

    /**
     * Statut affiché : une maintenance ou un statut manuel saisis dans l'admin
     * priment sur la mesure automatique ; sans surveillance, seul le statut manuel compte.
     */
    public function displayStatus(): ServiceStatus
    {
        if ($this->manual_status === ServiceStatus::Maintenance) {
            return ServiceStatus::Maintenance;
        }

        if ($this->monitoring === MonitoringType::None) {
            return $this->manual_status ?? ServiceStatus::Unknown;
        }

        return $this->current_status;
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<ServiceCheck, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(ServiceCheck::class);
    }

    /**
     * @return HasMany<ServiceDailyStat, $this>
     */
    public function dailyStats(): HasMany
    {
        return $this->hasMany(ServiceDailyStat::class);
    }

    /**
     * @return HasMany<ServiceIncident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(ServiceIncident::class);
    }
}
