<?php

namespace App\Http\Controllers\Admin\Bot;

use App\Enums\DataSource;
use App\Http\Controllers\Controller;
use App\Models\BotCommand;
use App\Models\BotFeature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Commandes présentées sur /bot/commandes. Les sous-commandes reprises du
 * dépôt du bot sont conservées telles quelles ; le reste se modifie ici.
 */
class BotCommandController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $module = (string) $request->query('module', '');

        $commands = BotCommand::query()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->when($module !== '', fn ($query) => $query->where('module', $module))
            ->orderBy('module')->ordered()->get();

        return Inertia::render('admin/bot/commands', [
            'seo' => ['title' => 'Commandes du bot · Administration'],
            'filters' => ['q' => $q, 'module' => $module],
            'commands' => $commands->map(fn (BotCommand $c): array => [
                'id' => $c->id,
                'module' => $c->module,
                'name' => $c->name,
                'description' => $c->description,
                'permission' => $c->options['permission'] ?? null,
                'usage' => $c->options['usage'] ?? null,
                'options' => $c->options['options'] ?? [],
                'subcommands_count' => count($c->options['subcommands'] ?? []),
                'position' => $c->position,
                'source' => $c->source->label(),
            ])->values()->all(),
            'modules' => $this->modules(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        BotCommand::query()->create([
            ...$data['attributes'],
            'options' => $data['options'],
            'source' => DataSource::Manual,
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Commande ajoutée.']);

        return to_route('admin.bot.commands.index');
    }

    public function update(Request $request, BotCommand $command): RedirectResponse
    {
        $data = $this->validated($request, $command);
        // Les sous-commandes et autres clés reprises du bot sont gardées.
        $command->update([...$data['attributes'], 'options' => [...($command->options ?? []), ...$data['options']]]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Commande enregistrée.']);

        return back();
    }

    public function destroy(BotCommand $command): RedirectResponse
    {
        $command->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "La commande {$command->name} a été retirée du portail."]);

        return back();
    }

    /**
     * Clés des modules connus : fiches de modules et modules déjà cités par une commande.
     *
     * @return list<array{value: string, label: string}>
     */
    private function modules(): array
    {
        $labels = BotFeature::query()->whereNotNull('module')->where('is_upcoming', false)->ordered()->pluck('title', 'module');

        return array_values($labels->keys()
            ->merge(BotCommand::query()->distinct()->pluck('module'))
            ->unique()
            ->map(fn ($key): array => ['value' => (string) $key, 'label' => (string) ($labels[$key] ?? $key)])
            ->all());
    }

    /**
     * @return array{attributes: array<string, mixed>, options: array<string, mixed>}
     */
    private function validated(Request $request, ?BotCommand $command = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('bot_commands', 'name')->ignore($command?->id)],
            'module' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'description' => ['nullable', 'string', 'max:255'],
            'permission' => ['nullable', 'string', 'max:255'],
            'usage' => ['nullable', 'string', 'max:255'],
            'options' => ['array', 'max:25'],
            'options.*.name' => ['required', 'string', 'max:50'],
            'options.*.type' => ['nullable', 'string', 'max:80'],
            'options.*.description' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [
            'module.regex' => 'La clé ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.',
        ], [
            'name' => 'nom', 'module' => 'module', 'description' => 'description', 'permission' => 'permission',
            'usage' => 'utilisation', 'options' => 'options', 'options.*.name' => "nom de l'option",
            'options.*.type' => "type de l'option", 'options.*.description' => "description de l'option", 'position' => 'position',
        ]);

        $attributes = ['name' => $data['name'], 'module' => $data['module'], 'description' => $data['description'] ?? null];

        if ($request->filled('position')) {
            $attributes['position'] = $request->integer('position');
        }

        return [
            'attributes' => $attributes,
            'options' => [
                'permission' => $data['permission'] ?? null,
                'usage' => $data['usage'] ?? null,
                'options' => array_values(array_map(fn (array $o): array => [
                    'name' => (string) $o['name'],
                    'type' => (string) ($o['type'] ?? ''),
                    'description' => (string) ($o['description'] ?? ''),
                ], $data['options'] ?? [])),
            ],
        ];
    }
}
