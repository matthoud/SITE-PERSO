<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Documentation;
use App\Models\Experience;
use App\Models\Mission;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use Carbon\CarbonInterface;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

/**
 * robots.txt et sitemap.xml, générés à la volée.
 *
 * Le sitemap reprend exactement ce qu'un visiteur non connecté peut ouvrir :
 * contenus publiés et publics uniquement (jamais de doc privée, de note, ni
 * de page de l'espace privé). Hors production, robots.txt bloque tout le site.
 */
class SeoController extends Controller
{
    /** Zones jamais explorées, en plus de l'en-tête « noindex » qu'elles envoient déjà. */
    private const DISALLOW = ['/espace', '/admin', '/dashboard', '/settings', '/login', '/register', '/forgot-password', '/reset-password', '/two-factor-challenge', '/email', '/user', '/api/'];

    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        if (! config('portal.seo.indexable')) {
            $lines[] = 'Disallow: /';
        } else {
            foreach (self::DISALLOW as $path) {
                $lines[] = "Disallow: {$path}";
            }
            $lines[] = '';
            $lines[] = 'Sitemap: '.url('/sitemap.xml');
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        /** @var list<array{loc: string, lastmod: string|null}> $urls */
        $urls = [];
        $add = function (string $path, ?CarbonInterface $lastmod = null) use (&$urls): void {
            $urls[] = ['loc' => url($path), 'lastmod' => $lastmod?->toDateString()];
        };

        $add('/');

        // Rubriques publiques présentes (même règle que le menu).
        foreach ((array) config('portal.sections') as $section) {
            if (is_array($section) && is_string($section['route'] ?? null) && Route::has($section['route'])) {
                $add(route($section['route'], absolute: false));
            }
        }

        if (Route::has('bot.index')) {
            $add(route('bot.commands', absolute: false));
            $add(route('bot.releases', absolute: false));
        }

        Experience::query()->published()->ordered()->get(['id', 'slug', 'updated_at'])
            ->each(fn (Experience $e) => $add(route('portfolio.experiences.show', $e, absolute: false), $e->updated_at));
        Mission::query()->published()->ordered()->get(['id', 'slug', 'updated_at'])
            ->each(fn (Mission $m) => $add(route('portfolio.missions.show', $m, absolute: false), $m->updated_at));
        Page::query()->where('section', 'portfolio')->published()->ordered()->get(['id', 'slug', 'updated_at'])
            ->each(fn (Page $p) => $add(route('portfolio.pages.show', $p->slug, absolute: false), $p->updated_at));

        $docs = Documentation::query()->visibleTo(null)->with('category:id,slug')->ordered()->get(['id', 'category_id', 'slug', 'updated_at']);
        $docs->groupBy(fn (Documentation $d): string => $d->category->slug ?? Documentation::UNCATEGORIZED)
            ->each(function ($items, string $slug) use ($add): void {
                $add(route('docs.category', $slug, absolute: false), $items->max('updated_at'));
            });
        $docs->each(fn (Documentation $d) => $add($d->path(), $d->updated_at));

        Project::query()->published()->ordered()->get(['id', 'slug', 'updated_at'])
            ->each(fn (Project $p) => $add(route('projects.show', $p, absolute: false), $p->updated_at));
        Service::query()->where('is_public', true)->ordered()->get(['id', 'slug', 'updated_at'])
            ->each(fn (Service $s) => $add(route('services.show', $s, absolute: false), $s->updated_at));

        return response()
            ->view('sitemap', ['urls' => collect($urls)->unique('loc')->values()], 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
