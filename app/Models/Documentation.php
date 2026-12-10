<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Concerns\HasMedia;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTags;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\Sortable;
use App\Support\Markdown;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Documentation technique, publique ou privée.
 *
 * @property Visibility $visibility
 * @property PublicationStatus $status
 * @property CarbonImmutable|null $published_at
 * @property list<array{id: string, text: string, level: int}>|null $toc
 */
#[Fillable(['category_id', 'author_id', 'title', 'slug', 'excerpt', 'body_md', 'body_html', 'toc', 'visibility', 'status', 'published_at', 'position', 'seo_title', 'seo_description'])]
class Documentation extends Model
{
    use HasMedia, HasSlug, HasTags, Publishable, SoftDeletes, Sortable;

    /** Segment d'URL utilisé quand une documentation n'a pas de catégorie. */
    public const UNCATEGORIZED = 'general';

    protected static function booted(): void
    {
        // Le HTML et le sommaire sont recalculés à chaque modification du Markdown :
        // la page publique n'a jamais à faire le rendu.
        static::saving(function (Documentation $doc): void {
            if ($doc->isDirty('body_md') || $doc->body_html === null) {
                $rendered = Markdown::document($doc->body_md);
                $doc->body_html = $rendered['html'];
                $doc->toc = $rendered['toc'];
            }
        });
    }

    /** Adresse publique : /docs/{catégorie}/{slug}. La catégorie doit être chargée. */
    public function path(): string
    {
        return route('docs.show', [$this->category->slug ?? self::UNCATEGORIZED, $this->slug], absolute: false);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => Visibility::class,
            'status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'toc' => 'array',
        ];
    }

    /**
     * Documentations consultables par l'utilisateur donné.
     * Un invité ne voit que les documentations publiques et publiées ;
     * un administrateur voit aussi les documentations privées publiées.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $user): void
    {
        $query->published();

        if (! $user?->isAdmin()) {
            $query->where('visibility', Visibility::Public->value);
        }
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return HasMany<DocumentationRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(DocumentationRevision::class);
    }

    /**
     * @return BelongsToMany<Project, $this>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class);
    }
}
