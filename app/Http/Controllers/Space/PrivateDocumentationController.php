<?php

namespace App\Http\Controllers\Space;

use App\Enums\Visibility;
use App\Http\Controllers\Controller;
use App\Models\Documentation;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Documentations privées publiées, à lire : elles s'ouvrent sur leur page
 * habituelle (/docs/…), que le serveur ne sert qu'à l'administrateur.
 */
class PrivateDocumentationController extends Controller
{
    public function __invoke(): Response
    {
        $docs = Documentation::query()->published()
            ->where('visibility', Visibility::Private->value)
            ->with('category:id,name,slug')
            ->ordered()
            ->get();

        return Inertia::render('space/docs', [
            'seo' => ['title' => 'Documentations privées'],
            'groups' => $docs->groupBy(fn (Documentation $d): string => $d->category->name ?? 'Général')
                ->map(fn ($items, string $name): array => [
                    'name' => $name,
                    'docs' => $items->map(fn (Documentation $d): array => [
                        'id' => $d->id,
                        'title' => $d->title,
                        'excerpt' => $d->excerpt,
                        'updated_at' => $d->updated_at?->toIso8601String(),
                        'href' => $d->path(),
                        'edit_url' => route('admin.docs.edit', $d->id, absolute: false),
                    ])->values()->all(),
                ])->sortKeys()->values()->all(),
        ]);
    }
}
