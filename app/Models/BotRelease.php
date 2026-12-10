<?php

namespace App\Models;

use App\Enums\DataSource;
use App\Enums\PublicationStatus;
use App\Models\Concerns\Publishable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Version du bot et sa patchnote.
 *
 * @property CarbonImmutable|null $released_at
 * @property DataSource $source
 * @property PublicationStatus $status
 */
#[Fillable(['version', 'title', 'notes_md', 'released_at', 'source', 'status'])]
class BotRelease extends Model
{
    use Publishable;

    public function hasPublishedAtColumn(): bool
    {
        return false;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'released_at' => 'datetime',
            'source' => DataSource::class,
            'status' => PublicationStatus::class,
        ];
    }
}
