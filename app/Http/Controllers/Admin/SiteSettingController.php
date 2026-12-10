<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Paramètres publics du site. Aucun secret ici : les jetons et clés restent
 * dans le .env et ne passent jamais par cet écran.
 */
class SiteSettingController extends Controller
{
    public function edit(SiteSettings $settings): Response
    {
        $stored = $settings->stored();

        return Inertia::render('admin/site-settings', [
            'seo' => ['title' => 'Paramètres · Administration'],
            'settings' => array_combine(
                SiteSettings::FIELDS,
                array_map(fn (string $key): string => is_string($stored[$key] ?? null) ? $stored[$key] : '', SiteSettings::FIELDS),
            ),
            'defaults' => $settings->defaults(),
        ]);
    }

    public function update(Request $request, SiteSettings $settings): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['nullable', 'string', 'max:60'],
            'owner' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:320'],
            'github_url' => ['nullable', 'url:https', 'max:255'],
            'linkedin_url' => ['nullable', 'url:https', 'max:255'],
            'contact_email' => ['nullable', 'email:rfc', 'max:255'],
        ], [
            'github_url.url' => 'Le lien GitHub doit commencer par https://.',
            'linkedin_url.url' => 'Le lien LinkedIn doit commencer par https://.',
        ], [
            'site_name' => 'nom du site', 'owner' => 'nom affiché', 'description' => 'description',
            'github_url' => 'lien GitHub', 'linkedin_url' => 'lien LinkedIn', 'contact_email' => 'e-mail de contact',
        ]);

        $settings->save(array_map(fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null, $data));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Paramètres enregistrés.']);

        return to_route('admin.settings.edit');
    }
}
