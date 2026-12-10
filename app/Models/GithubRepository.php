<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Copie en cache d'un dépôt GitHub public.
 *
 * @property CarbonImmutable|null $pushed_at
 * @property array<string, int>|null $languages
 * @property int $stargazers_count
 * @property bool $is_archived
 */
#[Fillable(['github_id', 'name', 'full_name', 'description', 'html_url', 'homepage', 'language', 'languages', 'stargazers_count', 'is_archived', 'pushed_at', 'synced_at'])]
class GithubRepository extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'languages' => 'array',
            'stargazers_count' => 'integer',
            'is_archived' => 'boolean',
            'pushed_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
