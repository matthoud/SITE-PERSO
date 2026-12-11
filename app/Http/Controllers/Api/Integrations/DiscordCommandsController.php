<?php

namespace App\Http\Controllers\Api\Integrations;

use App\Enums\DataSource;
use App\Http\Controllers\Controller;
use App\Models\BotCommand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Liste des commandes envoyée par le bot (au démarrage puis chaque jour).
 *
 * - Une commande déjà connue (même nom) est mise à jour et passe en source « bot ».
 * - Une commande reçue du bot puis disparue est supprimée.
 * - Une commande saisie à la main et absente de l'envoi est conservée.
 * - La position (ordre d'affichage) choisie dans l'admin est gardée.
 */
class DiscordCommandsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $option = ['required', 'array:name,type,description'];

        /** @var array{commands: list<array{module: string, name: string, description: string|null, permission: string|null, usage: string|null, options: list<array{name: string, type: string, description: string|null}>, subcommands: list<array{name: string, description: string|null, usage: string|null, options: list<array{name: string, type: string, description: string|null}>}>}>} $data */
        $data = $request->validate([
            'commands' => ['required', 'array', 'list', 'min:1', 'max:300'],
            'commands.*' => ['required', 'array:module,name,description,permission,usage,options,subcommands'],
            'commands.*.module' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_-]+$/'],
            'commands.*.name' => ['required', 'string', 'max:100', 'regex:#^/[\p{Ll}\p{Lo}\p{N}_-]{1,32}$#u', 'distinct'],
            'commands.*.description' => ['nullable', 'string', 'max:255'],
            'commands.*.permission' => ['nullable', 'string', 'max:255'],
            'commands.*.usage' => ['nullable', 'string', 'max:500'],
            'commands.*.options' => ['present', 'array', 'list', 'max:25'],
            'commands.*.options.*' => $option,
            'commands.*.options.*.name' => ['required', 'string', 'max:100'],
            'commands.*.options.*.type' => ['required', 'string', 'max:150'],
            'commands.*.options.*.description' => ['nullable', 'string', 'max:1000'],
            'commands.*.subcommands' => ['present', 'array', 'list', 'max:50'],
            'commands.*.subcommands.*' => ['required', 'array:name,description,usage,options'],
            'commands.*.subcommands.*.name' => ['required', 'string', 'max:150'],
            'commands.*.subcommands.*.description' => ['nullable', 'string', 'max:255'],
            'commands.*.subcommands.*.usage' => ['nullable', 'string', 'max:500'],
            'commands.*.subcommands.*.options' => ['present', 'array', 'list', 'max:25'],
            'commands.*.subcommands.*.options.*' => $option,
            'commands.*.subcommands.*.options.*.name' => ['required', 'string', 'max:100'],
            'commands.*.subcommands.*.options.*.type' => ['required', 'string', 'max:150'],
            'commands.*.subcommands.*.options.*.description' => ['nullable', 'string', 'max:1000'],
        ]);

        $counts = DB::transaction(function () use ($data): array {
            $counts = ['created' => 0, 'updated' => 0, 'removed' => 0];
            $existing = BotCommand::query()->get()->keyBy('name');
            $now = now();

            foreach ($data['commands'] as $command) {
                $model = $existing->get($command['name']) ?? new BotCommand(['name' => $command['name']]);
                $counts[$model->exists ? 'updated' : 'created']++;

                $model->fill([
                    'module' => $command['module'],
                    'description' => $command['description'],
                    'options' => [
                        'permission' => $command['permission'],
                        'usage' => $command['usage'],
                        'options' => $this->options($command['options']),
                        'subcommands' => array_map(fn (array $sub): array => [
                            'name' => $sub['name'],
                            'description' => $sub['description'],
                            'usage' => $sub['usage'],
                            'options' => $this->options($sub['options']),
                        ], $command['subcommands']),
                    ],
                    'source' => DataSource::Bot,
                    'synced_at' => $now,
                ])->save();
            }

            $counts['removed'] = BotCommand::query()
                ->where('source', DataSource::Bot->value)
                ->whereNotIn('name', array_column($data['commands'], 'name'))
                ->delete();

            return $counts;
        });

        return response()->json($counts);
    }

    /**
     * @param  list<array{name: string, type: string, description: string|null}>  $options
     * @return list<array{name: string, type: string, description: string}>
     */
    private function options(array $options): array
    {
        return array_map(fn (array $o): array => [
            'name' => $o['name'],
            'type' => $o['type'],
            'description' => (string) $o['description'],
        ], $options);
    }
}
