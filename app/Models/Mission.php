<?php

namespace App\Models;

use App\Enums\MissionContext;
use App\Enums\PublicationStatus;
use App\Models\Concerns\HasMedia;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\Sortable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Mission ou réalisation, avec sa fiche détaillée.
 *
 * @property MissionContext $context
 * @property PublicationStatus $status
 * @property CarbonImmutable|null $published_at
 * @property bool $is_featured
 * @property CarbonImmutable|null $period_start
 * @property CarbonImmutable|null $period_end
 */
#[Fillable(['experience_id', 'education_id', 'category_id', 'context', 'title', 'slug', 'period_start', 'period_end', 'period_label', 'context_text', 'objectives', 'problem', 'work_done', 'solutions', 'results', 'personal_review', 'is_featured', 'status', 'published_at', 'position', 'seo_title', 'seo_description'])]
class Mission extends Model
{
    use HasMedia, HasSlug, Publishable, SoftDeletes, Sortable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'context' => MissionContext::class,
            'status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'period_start' => 'date',
            'period_end' => 'date',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Experience, $this>
     */
    public function experience(): BelongsTo
    {
        return $this->belongsTo(Experience::class);
    }

    /**
     * @return BelongsTo<Education, $this>
     */
    public function education(): BelongsTo
    {
        return $this->belongsTo(Education::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsToMany<Technology, $this>
     */
    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class);
    }

    /**
     * @return BelongsToMany<Competency, $this>
     */
    public function competencies(): BelongsToMany
    {
        return $this->belongsToMany(Competency::class);
    }
}
