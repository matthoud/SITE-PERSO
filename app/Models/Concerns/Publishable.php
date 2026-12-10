<?php

namespace App\Models\Concerns;

use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Brouillon / publié. Un contenu est visible s'il est publié
 * et que sa date de publication (facultative) est passée.
 *
 * Le modèle doit caster `status` en PublicationStatus et, s'il a la colonne,
 * `published_at` en datetime.
 *
 * @mixin Model
 */
trait Publishable
{
    public static function bootPublishable(): void
    {
        static::saving(function (self $model): void {
            if (! $model->hasPublishedAtColumn()) {
                return;
            }

            if ($model->getAttribute('status') === PublicationStatus::Published && $model->getAttribute('published_at') === null) {
                $model->setAttribute('published_at', now());
            }
        });
    }

    public function hasPublishedAtColumn(): bool
    {
        return true;
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), PublicationStatus::Published->value);

        if ($this->hasPublishedAtColumn()) {
            $query->where(function (Builder $q): void {
                $q->whereNull($this->qualifyColumn('published_at'))
                    ->orWhere($this->qualifyColumn('published_at'), '<=', now());
            });
        }
    }

    public function isPublished(): bool
    {
        if ($this->getAttribute('status') !== PublicationStatus::Published) {
            return false;
        }

        if (! $this->hasPublishedAtColumn()) {
            return true;
        }

        $publishedAt = $this->getAttribute('published_at');

        return $publishedAt === null || $publishedAt <= now();
    }
}
