<?php

namespace Database\Seeders;

use App\Enums\DataSource;
use App\Enums\PublicationStatus;
use App\Models\BotCommand;
use App\Models\BotFeature;
use App\Models\BotProfile;
use App\Models\BotRelease;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Premier remplissage de la rubrique Bot à partir du dépôt BOT-DISCORD
 * (database/data/bot-import.json) : présentation du README, modules et
 * commandes de docs/commandes.md, versions V3.x.0 des commits.
 *
 * Le bot n'est ni lu ni modifié à l'exécution : le fichier est figé. Exécuté une
 * seule fois (réglage « import.bot »), pour ne jamais écraser les corrections
 * faites ensuite dans l'administration.
 */
class BotImportSeeder extends Seeder
{
    public const SETTING = 'import.bot';

    public function run(): void
    {
        if (Setting::get(self::SETTING) !== null) {
            $this->command?->info('Reprise du bot déjà effectuée : rien à faire.');

            return;
        }

        /** @var array{source: string, bot_version: string, profile: array{description: string}, modules: list<array{key: string, label: string, description: string|null, requires_activation: bool, position: int}>, commands: list<array<string, mixed>>, releases: list<array{version: string, title: string, released_at: string}>} $data */
        $data = json_decode((string) file_get_contents(database_path('data/bot-import.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data): void {
            $profile = BotProfile::query()->firstOrNew();
            $profile->description ??= $data['profile']['description'];
            $profile->save();

            foreach ($data['modules'] as $module) {
                BotFeature::query()->firstOrCreate(['module' => $module['key'], 'is_upcoming' => false], [
                    'title' => $module['label'],
                    'description' => $module['description'],
                    'requires_activation' => $module['requires_activation'],
                    'status' => PublicationStatus::Published,
                    'position' => $module['position'],
                ]);
            }

            foreach ($data['commands'] as $position => $command) {
                BotCommand::query()->firstOrCreate(['name' => $command['name']], [
                    'module' => $command['module'],
                    'description' => $command['description'],
                    'options' => [
                        'permission' => $command['permission'],
                        'usage' => $command['usage'],
                        'options' => $command['options'],
                        'subcommands' => array_map(fn (array $sub): array => [
                            'name' => $sub['name'],
                            'description' => $sub['description'],
                            'usage' => $sub['usage'],
                            'options' => $sub['options'],
                        ], $command['subcommands']),
                    ],
                    'source' => DataSource::Manual,
                    'position' => $position + 1,
                ]);
            }

            foreach ($data['releases'] as $release) {
                BotRelease::query()->firstOrCreate(['version' => $release['version']], [
                    'title' => $release['title'],
                    'released_at' => $release['released_at'],
                    'source' => DataSource::Manual,
                    'status' => PublicationStatus::Published,
                ]);
            }

            Setting::put(self::SETTING, ['imported_at' => now()->toIso8601String(), 'source' => $data['source'], 'bot_version' => $data['bot_version']]);
        });

        $this->command?->info('Reprise du bot effectuée : '.count($data['commands']).' commandes, '.count($data['releases']).' versions.');
    }
}
