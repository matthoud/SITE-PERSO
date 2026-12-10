<?php

namespace App\Models;

use App\Enums\ProjectState;
use App\Enums\PublicationStatus;
use App\Models\Concerns\HasMedia;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTags;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\Sortable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Projet personnel ou professionnel.
 *
 * @property ProjectState $state
 * @property PublicationStatus $status
 * @property bool $is_featured
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $last_update_at
 * @property CarbonImmutable|null $started_at
 */
#[Fillable(['category_id', 'github_repository_id', 'name', 'slug', 'summary', 'description', 'objectives', 'state', 'started_at', 'last_update_at', 'repository_url', 'demo_url', 'is_featured', 'status', 'published_at', 'position', 'seo_title', 'seo_description'])]
class Project extends Model
{
    use HasMedia, HasSlug, HasTags, Publishable, SoftDeletes, Sortable;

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
            'state' => ProjectState::class,
            'status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'started_at' => 'date',
            'last_update_at' => 'date',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<GithubRepository, $this>
     */
    public function githubRepository(): BelongsTo
    {
        return $this->belongsTo(GithubRepository::class);
    }

    /**
     * @return BelongsToMany<Technology, $this>
     */
    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class);
    }

    /**
     * @return BelongsToMany<Documentation, $this>
     */
    public function documentations(): BelongsToMany
    {
        return $this->belongsToMany(Documentation::class);
    }

    /**
     * @return HasMany<ProjectUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(ProjectUpdate::class);
    }
}
