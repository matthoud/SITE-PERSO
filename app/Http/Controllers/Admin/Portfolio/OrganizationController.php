<?php

namespace App\Http\Controllers\Admin\Portfolio;

use App\Http\Controllers\Controller;
use App\Models\Experience;
use App\Models\Institution;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Organismes : structures d'accueil des expériences et établissements de
 * formation, sur une même page.
 */
class OrganizationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/portfolio/organizations', [
            'seo' => ['title' => 'Organismes · Administration'],
            'organizations' => Organization::query()->withCount('experiences')->orderBy('name')->get()
                ->map(fn (Organization $o): array => [
                    'id' => $o->id,
                    'name' => $o->name,
                    'slug' => $o->slug,
                    'city' => $o->city,
                    'url' => $o->url,
                    'description' => $o->description,
                    'usage_count' => (int) $o->getAttribute('experiences_count'),
                ])->values()->all(),
            'institutions' => Institution::query()->withCount('educations')->orderBy('name')->get()
                ->map(fn (Institution $i): array => [
                    'id' => $i->id,
                    'name' => $i->name,
                    'slug' => null,
                    'city' => $i->city,
                    'url' => $i->url,
                    'description' => null,
                    'usage_count' => (int) $i->getAttribute('educations_count'),
                ])->values()->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Organization::query()->create($this->organization($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Organisation ajoutée.']);

        return to_route('admin.portfolio.organizations.index');
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        $organization->update($this->organization($request, $organization));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Organisation enregistrée.']);

        return to_route('admin.portfolio.organizations.index');
    }

    /**
     * Une organisation encore liée à une expérience (même supprimée) est conservée.
     */
    public function destroy(Organization $organization): RedirectResponse
    {
        if (Experience::withTrashed()->where('organization_id', $organization->id)->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "« {$organization->name} » est liée à une expérience : change d'abord l'organisation de cette expérience."]);

            return to_route('admin.portfolio.organizations.index');
        }

        $organization->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Organisation supprimée.']);

        return to_route('admin.portfolio.organizations.index');
    }

    public function storeInstitution(Request $request): RedirectResponse
    {
        Institution::query()->create($this->institution($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Établissement ajouté.']);

        return to_route('admin.portfolio.organizations.index');
    }

    public function updateInstitution(Request $request, Institution $institution): RedirectResponse
    {
        $institution->update($this->institution($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Établissement enregistré.']);

        return to_route('admin.portfolio.organizations.index');
    }

    /**
     * Les formations de l'établissement restent, sans établissement.
     */
    public function destroyInstitution(Institution $institution): RedirectResponse
    {
        $institution->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Établissement supprimé.']);

        return to_route('admin.portfolio.organizations.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function organization(Request $request, ?Organization $organization = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('organizations', 'slug')->ignore($organization?->id)],
            'city' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'url:http,https', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [
            'slug.regex' => "L'adresse ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.",
        ], ['name' => 'nom', 'slug' => 'adresse', 'city' => 'ville', 'url' => 'site web', 'description' => 'description']);

        if (! $request->filled('slug')) {
            unset($data['slug']);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function institution(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'url:http,https', 'max:255'],
        ], [], ['name' => 'nom', 'city' => 'ville', 'url' => 'site web']);
    }
}
