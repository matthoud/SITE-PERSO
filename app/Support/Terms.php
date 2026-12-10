<?php

namespace App\Support;

use App\Models\Tag;
use App\Models\Technology;
use Illuminate\Support\Str;

/**
 * Transforme une liste de noms saisis (mots-clés, technologies) en identifiants :
 * un nom déjà connu (même slug) est réutilisé, sinon il est créé.
 */
class Terms
{
    /**
     * @param  class-string<Tag>|class-string<Technology>  $model
     * @param  array<int, mixed>  $names
     * @return list<int>
     */
    public static function ids(string $model, array $names): array
    {
        return array_values(collect($names)
            ->map(fn ($name): string => trim((string) $name))
            ->filter(fn (string $name): bool => $name !== '' && Str::slug($name) !== '')
            ->unique(fn (string $name): string => Str::slug($name))
            ->map(function (string $name) use ($model): int {
                $slug = Str::slug($name);
                $term = $model::query()->where('slug', $slug)->first()
                    ?? $model::query()->create(['name' => $name, 'slug' => $slug]);

                return $term->id;
            })
            ->all());
    }
}
