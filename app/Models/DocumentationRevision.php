<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Version antérieure d'une documentation.
 */
#[Fillable(['documentation_id', 'user_id', 'title', 'body_md'])]
class DocumentationRevision extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<Documentation, $this>
     */
    public function documentation(): BelongsTo
    {
        return $this->belongsTo(Documentation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
