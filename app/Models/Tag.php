<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Étiquette partagée par les documentations et les projets.
 */
#[Fillable(['name', 'slug'])]
class Tag extends Model
{
    use HasSlug;

    public function slugSource(): string
    {
        return 'name';
    }
}
