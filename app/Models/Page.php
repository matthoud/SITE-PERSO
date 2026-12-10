<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\Sortable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Page libre (pages génériques BTS SIO, mentions légales…).
 *
 * @property PublicationStatus $status
 * @property CarbonImmutable|null $published_at
 */
#[Fillable(['title', 'slug', 'section', 'body', 'status', 'published_at', 'position', 'seo_title', 'seo_description'])]
class Page extends Model
{
    use HasSlug, Publishable, SoftDeletes, Sortable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublicationStatus::class,
            'published_at' => 'datetime',
        ];
    }
}
