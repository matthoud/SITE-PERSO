<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryScope;
use App\Enums\MonitoringType;
use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Service;
use App\Models\ServiceIncident;
use App\Services\Monitoring\HttpServiceChecker;
use App\Support\CategoryOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration des services : fiche, surveillance, statut manuel et incidents.
 * L'adresse sondée et l'identifiant Uptime Kuma ne sortent que vers cet écran,
 * jamais vers les pages publiques.
 */
class ServiceController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'visibility' => (string) $request->query('visibility', ''),
        ];

        $services = Service::query()
            ->with('category:id,name')
            ->withCount(['incidents as open_incidents_count' => fn ($q) => $q->whereNull('ended_at')])
            ->when($filters['q'] !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($filters['q'], '%_\\').'%'))
            ->when($filters['visibility'] === 'public', fn ($q) => $q->where('is_public', true))
            ->when($filters['visibility'] === 'private', fn ($q) => $q->where('is_public', false))
            ->ordered()
            ->get()
            ->map(fn (Service $s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'category' => $s->category?->name,
                'status' => $this->status($s->displayStatus()),
                'monitoring' => $s->monitoring->label(),
                'is_public' => $s->is_public,
                'position' => $s->position,
                'open_incidents' => (int) $s->getAttribute('open_incidents_count'),
                'last_checked_at' => $s->last_checked_at?->toIso8601String(),
                'public_url' => $s->is_public ? route('services.show', $s, absolute: false) : null,
                'edit_url' => route('admin.services.edit', $s->id, absolute: false),
            ])->values()->all();

        return Inertia::render('admin/services/index', [
            'seo' => ['title' => 'Services · Administration'],
            'services' => $services,
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/services/form', [
            ...$this->formOptions(),
            'seo' => ['title' => 'Nouveau service · Administration'],
            'service' => null,
            'incidents' => [],
        ]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $service = Service::query()->create($this->attributes($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Service créé.']);

        return to_route('admin.services.edit', $service->id);
    }

    public function edit(Service $service): Response
    {
        $incidents = $service->incidents()->orderByRaw('ended_at is not null')->latest('started_at')->limit(50)->get();

        return Inertia::render('admin/services/form', [
            ...$this->formOptions(),
            'seo' => ['title' => $service->name.' · Administration'],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'slug' => $service->slug,
                'category_id' => $service->category_id,
                'description' => $service->description,
                'public_url' => $service->public_url,
                'is_public' => $service->is_public,
                'position' => $service->position,
                'monitoring' => $service->monitoring->value,
                'check_url' => $service->getAttribute('check_url'),
                'kuma_monitor_id' => $service->getAttribute('kuma_monitor_id'),
                'manual_status' => $service->manual_status?->value,
                'displayed_status' => $this->status($service->displayStatus()),
                'measured_status' => $this->status($service->current_status),
                'last_checked_at' => $service->last_checked_at?->toIso8601String(),
                'last_response_ms' => $service->last_response_ms,
                'public_url_page' => $service->is_public ? route('services.show', $service, absolute: false) : null,
                'updated_at' => $service->updated_at?->toIso8601String(),
            ],
            'incidents' => $incidents->map(fn (ServiceIncident $i): array => [
                'id' => $i->id,
                'status' => $i->status->value,
                'title' => $i->title,
                'note' => $i->note,
                'started_at' => $i->started_at->format('Y-m-d\TH:i'),
                'ended_at' => $i->ended_at?->format('Y-m-d\TH:i'),
                'is_public' => $i->is_public,
                'url' => route('admin.services.incidents.update', [$service->id, $i->id], absolute: false),
            ])->values()->all(),
        ]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($this->attributes($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Service enregistré.']);

        return to_route('admin.services.edit', $service->id);
    }

    /**
     * Vérification immédiate, sans attendre la tâche planifiée.
     */
    public function check(Service $service, HttpServiceChecker $checker): RedirectResponse
    {
        if ($service->monitoring !== MonitoringType::Http || blank($service->getAttribute('check_url'))) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Ce service n\'est pas en surveillance HTTP.']);

            return back();
        }

        $check = $checker->check($service);
        $time = $check->response_ms === null ? 'pas de réponse' : "{$check->response_ms} ms";
        Inertia::flash('toast', [
            'type' => $check->status === ServiceStatus::Operational ? 'success' : 'error',
            'message' => "Vérification : {$check->status->label()} ({$time}).",
        ]);

        return back();
    }

    public function destroy(Service $service): RedirectResponse
    {
        $service->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$service->name} » a été supprimé."]);

        return to_route('admin.services.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => CategoryOptions::flat(CategoryScope::Service),
            'monitorings' => array_map(fn (MonitoringType $m): array => ['value' => $m->value, 'label' => $m->label()], MonitoringType::cases()),
            'statuses' => array_map(fn (ServiceStatus $s): array => $this->status($s), ServiceStatus::cases()),
            'incident_statuses' => array_map(fn (ServiceStatus $s): array => $this->status($s), [ServiceStatus::Degraded, ServiceStatus::Down, ServiceStatus::Maintenance]),
        ];
    }

    /**
     * @return array{value: string, label: string}
     */
    private function status(ServiceStatus $status): array
    {
        return ['value' => $status->value, 'label' => $status->label()];
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ServiceRequest $request): array
    {
        $data = $request->safe()->except(['slug', 'position']);
        $data['is_public'] = $request->boolean('is_public');
        $slug = $request->string('slug')->trim()->toString();

        if ($slug !== '') {
            $data['slug'] = $slug;
        }

        if ($request->filled('position')) {
            $data['position'] = $request->integer('position');
        }

        // On ne garde que le réglage utile au type de surveillance choisi.
        $monitoring = MonitoringType::from((string) $data['monitoring']);
        $data['check_url'] = $monitoring === MonitoringType::Http ? $data['check_url'] : null;
        $data['kuma_monitor_id'] = $monitoring === MonitoringType::UptimeKuma ? $data['kuma_monitor_id'] : null;

        return $data;
    }
}
