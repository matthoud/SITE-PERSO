<?php

namespace App\Http\Controllers\Space;

use App\Enums\PublicationStatus;
use App\Enums\ServiceStatus;
use App\Enums\Visibility;
use App\Http\Controllers\Controller;
use App\Models\BotStatus;
use App\Models\Documentation;
use App\Models\Project;
use App\Models\Service;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord de l'espace privé : uniquement des chiffres et des listes
 * tirés de la base, sans indicateur inventé.
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $services = Service::query()->where('is_public', true)->get();
        $issues = $services->filter(fn (Service $s): bool => in_array($s->displayStatus(), [ServiceStatus::Down, ServiceStatus::Degraded], true));

        return Inertia::render('space/dashboard', [
            'seo' => ['title' => 'Tableau de bord'],
            'stats' => [
                'docs_published' => Documentation::query()->published()->count(),
                'docs_private' => Documentation::query()->published()->where('visibility', Visibility::Private->value)->count(),
                'docs_drafts' => Documentation::query()->where('status', PublicationStatus::Draft->value)->count(),
                'projects' => Project::query()->published()->count(),
                'services' => $services->count(),
                'services_issues' => $issues->count(),
                'bot' => BotStatus::query()->first()?->state() ?? 'unknown',
            ],
            'issues' => $issues->map(fn (Service $s): array => [
                'name' => $s->name,
                'status' => ['value' => $s->displayStatus()->value, 'label' => $s->displayStatus()->label()],
                'href' => route('services.show', $s, absolute: false),
            ])->values()->all(),
            'drafts' => Documentation::query()->where('status', PublicationStatus::Draft->value)->latest('updated_at')->limit(5)->get()
                ->map(fn (Documentation $d): array => [
                    'title' => $d->title,
                    'updated_at' => $d->updated_at?->toIso8601String(),
                    'href' => route('admin.docs.edit', $d->id, absolute: false),
                ])->values()->all(),
            'recent' => Documentation::query()->latest('updated_at')->limit(6)->get()
                ->map(fn (Documentation $d): array => [
                    'title' => $d->title,
                    'updated_at' => $d->updated_at?->toIso8601String(),
                    'is_private' => $d->visibility === Visibility::Private,
                    'is_draft' => $d->status === PublicationStatus::Draft,
                    'href' => route('admin.docs.edit', $d->id, absolute: false),
                ])->values()->all(),
        ]);
    }
}
