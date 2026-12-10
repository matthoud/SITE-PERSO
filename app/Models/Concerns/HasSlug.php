<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

/**
 * Génère un slug unique à la création, à partir du champ indiqué par slugSource().
 * Un slug saisi à la main est conservé tel quel.
 *
 * @mixin Model
 */
trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::creating(function (Model $model): void {
            /** @var Model&self $model */
            if (blank($model->getAttribute('slug'))) {
                $model->setAttribute('slug', $model->uniqueSlug((string) $model->getAttribute($model->slugSource())));
            }
        });
    }

    public function slugSource(): string
    {
        return 'title';
    }

    /**
     * Colonnes qui délimitent l'unicité du slug (par exemple ['scope'] pour les catégories).
     *
     * @return list<string>
     */
    public function slugScope(): array
    {
        return [];
    }

    public function uniqueSlug(string $value): string
    {
        $base = Str::slug($value) ?: 'element';
        $slug = $base;
        $suffix = 2;

        while ($this->slugExists($slug)) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    protected function slugExists(string $slug): bool
    {
        $query = static::query()->where('slug', $slug);

        if (method_exists($this, 'bootSoftDeletes')) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
        }

        foreach ($this->slugScope() as $column) {
            $query->where($column, $this->getAttribute($column));
        }

        if ($this->exists) {
            $query->whereKeyNot($this->getKey());
        }

        return $query->exists();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
