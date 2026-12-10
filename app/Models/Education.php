<?php

namespace App\Models;

use App\Enums\EducationType;
use App\Enums\PublicationStatus;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\Sortable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Élément du parcours scolaire : diplôme, formation ou certification.
 *
 * @property EducationType $type
 * @property PublicationStatus $status
 * @property bool|null $is_obtained
 * @property CarbonImmutable|null $start_date
 * @property CarbonImmutable|null $end_date
 */
#[Fillable(['institution_id', 'type', 'title', 'speciality', 'start_date', 'end_date', 'period_label', 'is_obtained', 'description', 'status', 'position'])]
#[Table('educations')]
class Education extends Model
{
    use Publishable, Sortable;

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
            'type' => EducationType::class,
            'status' => PublicationStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'is_obtained' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * @return HasMany<Mission, $this>
     */
    public function missions(): HasMany
    {
        return $this->hasMany(Mission::class);
    }
}
