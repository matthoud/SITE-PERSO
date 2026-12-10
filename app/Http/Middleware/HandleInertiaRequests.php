<?php

namespace App\Http\Middleware;

use App\Support\Sections;
use App\Support\SiteSettings;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Données communes à toutes les pages publiques. Aussi utilisées par les pages
     * d'erreur : pour une adresse sans route, ce middleware ne s'exécute pas.
     *
     * @return array{site: array<string, mixed>, seo: array{title: string|null, description: string}}
     */
    public static function portalProps(): array
    {
        $settings = app(SiteSettings::class);

        return [
            'site' => [
                'owner' => $settings->get('owner') ?? '',
                'sections' => Sections::available(),
                'links' => $settings->links(),
            ],
            'seo' => [
                'title' => null,
                'description' => $settings->get('description') ?? '',
            ],
        ];
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => app(SiteSettings::class)->get('site_name'),
            'auth' => [
                'user' => $request->user(),
            ],
            ...self::portalProps(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
