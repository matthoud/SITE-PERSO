<?php

namespace App\Http\Controllers\Admin\Bot;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\BotCommand;
use App\Models\BotFeature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Modules du bot (présentés sur /bot et utilisés pour regrouper les commandes)
 * et fonctionnalités à venir.
 */
class BotFeatureController extends Controller
{
    public function index(): Response
    {
        $commands = BotCommand::query()->get(['module'])->countBy('module');

        return Inertia::render('admin/bot/modules', [
            'seo' => ['title' => 'Modules du bot · Administration'],
            'features' => BotFeature::query()->orderBy('is_upcoming')->ordered()->get()
                ->map(fn (BotFeature $f): array => [
                    'id' => $f->id,
                    'module' => $f->module,
                    'title' => $f->title,
                    'description' => $f->description,
                    'is_upcoming' => $f->is_upcoming,
                    'requires_activation' => $f->requires_activation,
                    'status' => $f->status->value,
                    'position' => $f->position,
                    'commands_count' => (int) $commands->get((string) $f->module, 0),
                ])->values()->all(),
            // Modules cités par des commandes mais sans fiche : leurs commandes s'affichent sous un titre par défaut.
            'orphans' => $commands->keys()
                ->diff(BotFeature::query()->whereNotNull('module')->pluck('module'))
                ->values()->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        BotFeature::query()->create($this->validated($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Module ajouté.']);

        return to_route('admin.bot.modules.index');
    }

    public function update(Request $request, BotFeature $feature): RedirectResponse
    {
        $feature->update($this->validated($request, $feature));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Module enregistré.']);

        return to_route('admin.bot.modules.index');
    }

    public function destroy(BotFeature $feature): RedirectResponse
    {
        $feature->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "« {$feature->title} » a été supprimé."]);

        return to_route('admin.bot.modules.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?BotFeature $feature = null): array
    {
        $upcoming = $request->boolean('is_upcoming');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'module' => [
                Rule::requiredIf(! $upcoming), 'nullable', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('bot_features', 'module')->where('is_upcoming', false)->ignore($feature?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_upcoming' => ['boolean'],
            'requires_activation' => ['boolean'],
            'status' => ['required', Rule::enum(PublicationStatus::class)],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [
            'module.regex' => 'La clé ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.',
            'module.required' => 'La clé du module est obligatoire, sauf pour une fonctionnalité à venir.',
        ], [
            'title' => 'titre', 'module' => 'clé du module', 'description' => 'description',
            'status' => 'statut', 'position' => 'position',
        ]);

        $data['is_upcoming'] = $upcoming;
        $data['requires_activation'] = ! $upcoming && $request->boolean('requires_activation');

        if (! $request->filled('position')) {
            unset($data['position']);
        }

        return $data;
    }
}
