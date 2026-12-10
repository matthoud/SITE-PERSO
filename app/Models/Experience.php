<?php

namespace App\Models;

use App\Enums\ExperienceType;
use App\Enums\PublicationStatus;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\Sortable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Stage, alternance ou emploi.
 *
 * @property ExperienceType $type
 * @property PublicationStatus $status
 * @property CarbonImmutable|null $start_date
 * @property CarbonImmutable|null $end_date
 * @property int|null $missions_count
 */
#[Fillable(['organization_id', 'type', 'slug', 'role', 'department', 'start_date', 'end_date', 'period_label', 'description', 'status', 'position'])]
class Experience extends Model
{
    use HasSlug, Publishable, SoftDeletes, Sortable;

    public function slugSource(): string
    {
        return 'role';
    }

    public function hasPublishedAtColumn(): bool
    {
        return false;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ExperienceType::class,
            'status' => PublicationStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return HasMany<Mission, $this>
     */
    public function missions(): HasMany
    {
        return $this->hasMany(Mission::class);
    }
}
