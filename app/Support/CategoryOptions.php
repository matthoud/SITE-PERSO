<?php

namespace App\Support;

use App\Enums\CategoryScope;
use App\Models\Category;

/**
 * Catégories d'un domaine mises à plat dans l'ordre de l'arbre, avec leur
 * profondeur : pour les listes déroulantes et la page de gestion.
 */
class CategoryOptions
{
    /**
     * @return list<array{id: int, name: string, slug: string, depth: int, parent_id: int|null, description: string|null, position: int}>
     */
    public static function flat(CategoryScope $scope): array
    {
        $categories = Category::query()->where('scope', $scope)->ordered()->get();
        $list = [];
        $seen = [];

        $walk = function (?int $parentId, int $depth) use (&$walk, &$list, &$seen, $categories): void {
            foreach ($categories->where('parent_id', $parentId) as $category) {
                if (isset($seen[$category->id])) {
                    continue;
                }

                $seen[$category->id] = true;
                $list[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'depth' => $depth,
                    'parent_id' => $category->parent_id,
                    'description' => $category->description,
                    'position' => (int) $category->position,
                ];
                $walk($category->id, $depth + 1);
            }
        };

        $walk(null, 0);

        return $list;
    }

    /**
     * Identifiants de la catégorie et de toutes ses descendantes (pour refuser
     * qu'une catégorie devienne l'enfant de l'une d'elles).
     *
     * @return list<int>
     */
    public static function descendantsAndSelf(Category $category): array
    {
        $ids = [$category->id];
        $frontier = [$category->id];

        while ($frontier !== []) {
            $frontier = array_map(intval(...), Category::query()->whereIn('parent_id', $frontier)->whereNotIn('id', $ids)->pluck('id')->all());
            $ids = [...$ids, ...$frontier];
        }

        return array_values($ids);
    }
}
