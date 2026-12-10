<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catégorie de compétences (administration systèmes, réseaux…).
 */
#[Fillable(['name', 'slug', 'description', 'position'])]
class SkillCategory extends Model
{
    use HasSlug, Sortable;

    public function slugSource(): string
    {
        return 'name';
    }

    /**
     * @return HasMany<Skill, $this>
     */
    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class);
    }
}
