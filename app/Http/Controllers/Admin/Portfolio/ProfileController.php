<?php

namespace App\Http\Controllers\Admin\Portfolio;

use App\Http\Controllers\Controller;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Mission;
use App\Models\Page;
use App\Models\PortfolioProfile;
use App\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * En-tête du portfolio : nom, accroche et présentation.
 */
class ProfileController extends Controller
{
    public function edit(): Response
    {
        $profile = PortfolioProfile::query()->first();

        return Inertia::render('admin/portfolio/profile', [
            'seo' => ['title' => 'Portfolio · Administration'],
            'profile' => [
                'full_name' => $profile?->full_name,
                'headline' => $profile?->headline,
                'presentation' => $profile?->presentation,
            ],
            'counts' => [
                'missions' => Mission::query()->count(),
                'missions_published' => Mission::query()->published()->count(),
                'experiences' => Experience::query()->count(),
                'educations' => Education::query()->count(),
                'skills' => Skill::query()->count(),
                'pages' => Page::query()->where('section', 'portfolio')->count(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:255'],
            'presentation' => ['nullable', 'string', 'max:20000'],
        ], [], ['full_name' => 'nom affiché', 'headline' => 'accroche', 'presentation' => 'présentation']);

        PortfolioProfile::query()->firstOrNew()->fill($data)->save();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Profil enregistré.']);

        return to_route('admin.portfolio.profile');
    }
}
