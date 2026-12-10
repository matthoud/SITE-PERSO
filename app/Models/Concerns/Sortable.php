<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Ordre d'affichage manuel (colonne `position`).
 * Un nouvel élément est placé en dernier, sauf position fournie.
 *
 * @mixin Model
 */
trait Sortable
{
    public static function bootSortable(): void
    {
        static::creating(function (Model $model): void {
            if ($model->getAttribute('position') === null) {
                $max = static::query()->max('position');
                $model->setAttribute('position', is_numeric($max) ? ((int) $max) + 1 : 0);
            }
        });
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy($this->qualifyColumn('position'))->orderBy($this->getQualifiedKeyName());
    }
}
