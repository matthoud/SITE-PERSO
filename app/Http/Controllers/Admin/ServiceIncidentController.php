<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceIncidentRequest;
use App\Models\Service;
use App\Models\ServiceIncident;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Incidents d'un service, gérés depuis sa fiche d'administration. Un incident
 * sans date de fin est « en cours » ; le clore lui donne la date du moment.
 */
class ServiceIncidentController extends Controller
{
    public function store(ServiceIncidentRequest $request, Service $service): RedirectResponse
    {
        $service->incidents()->create($this->attributes($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Incident déclaré.']);

        return to_route('admin.services.edit', $service->id);
    }

    public function update(ServiceIncidentRequest $request, Service $service, ServiceIncident $incident): RedirectResponse
    {
        $this->owned($service, $incident);
        $incident->update($this->attributes($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Incident enregistré.']);

        return to_route('admin.services.edit', $service->id);
    }

    public function close(Service $service, ServiceIncident $incident): RedirectResponse
    {
        $this->owned($service, $incident);

        if ($incident->ended_at === null) {
            $incident->update(['ended_at' => now()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Incident clos.']);

        return to_route('admin.services.edit', $service->id);
    }

    public function destroy(Service $service, ServiceIncident $incident): RedirectResponse
    {
        $this->owned($service, $incident);
        $incident->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Incident supprimé.']);

        return to_route('admin.services.edit', $service->id);
    }

    private function owned(Service $service, ServiceIncident $incident): void
    {
        abort_unless($incident->service_id === $service->id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ServiceIncidentRequest $request): array
    {
        $data = $request->validated();
        $data['started_at'] = $request->filled('started_at') ? $request->date('started_at') : now();
        $data['ended_at'] = $request->filled('ended_at') ? $request->date('ended_at') : null;
        $data['is_public'] = $request->boolean('is_public');

        return $data;
    }
}
