<?php

namespace App\Support;

use App\Enums\ActivityType;
use App\Enums\CategoryScope;
use App\Enums\DataSource;
use App\Enums\MonitoringType;
use App\Enums\ProjectState;
use App\Enums\PublicationStatus;
use App\Enums\ServiceStatus;
use App\Enums\Visibility;
use App\Models\ActivityEvent;
use App\Models\BotRelease;
use App\Models\Category;
use App\Models\Documentation;
use App\Models\Project;
use App\Models\Service;
use App\Models\Technology;
use Illuminate\Support\Facades\DB;

/**
 * Données de démonstration, pour voir les pages avant la saisie du vrai contenu.
 * Tout est repérable : titres préfixés « [Démo] », slugs préfixés « demo- »,
 * version de bot suffixée « -demo ». remove() supprime exactement ces lignes.
 */
class DemoData
{
    public const PREFIX = '[Démo] ';

    public static function install(): void
    {
        self::remove();

        DB::transaction(function (): void {
            $tech = fn (string $name): Technology => Technology::query()->create(['name' => $name, 'slug' => 'demo-'.str($name)->slug()]);
            [$laravel, $react, $mariadb, $bash, $proxmox] = array_map($tech, ['Laravel', 'React', 'MariaDB', 'Bash', 'Proxmox']);

            $projectCategory = fn (string $name): Category => Category::query()->create([
                'scope' => CategoryScope::Project,
                'name' => $name,
                'slug' => 'demo-'.str($name)->slug(),
            ]);
            $web = $projectCategory('Application web');
            $scripts = $projectCategory('Script');

            $projects = [
                ['Portail personnel', 'Exemple de fiche : un portail qui regroupe projets, documentations et services.', ProjectState::Development, [$laravel, $react, $mariadb], $web],
                ['Script de sauvegarde', 'Exemple de fiche : sauvegarde planifiée de conteneurs avec rotation.', ProjectState::Production, [$bash, $proxmox], $scripts],
                ['Outil de supervision', 'Exemple de fiche : tableau de bord de supervision, mis en pause.', ProjectState::Paused, [$react], $web],
            ];
            $created = [];
            foreach ($projects as $i => [$name, $summary, $state, $techs, $projectCat]) {
                $project = Project::query()->create([
                    'category_id' => $projectCat->id,
                    'name' => self::PREFIX.$name,
                    'slug' => 'demo-'.str($name)->slug(),
                    'summary' => $summary,
                    'state' => $state,
                    'is_featured' => true,
                    'status' => PublicationStatus::Published,
                    'started_at' => now()->subMonths(6 + $i * 4),
                    'last_update_at' => now()->subDays($i * 9),
                ]);
                $project->technologies()->attach(array_map(fn (Technology $t) => $t->id, $techs));
                $created[] = $project;
            }

            // Une fiche complète, pour voir toutes les parties de la page projet.
            $backup = $created[1];
            $backup->update([
                'description' => "Contenu de démonstration.\n\nUn script lancé chaque nuit sauvegarde les conteneurs, vérifie l'archive puis supprime les plus anciennes.\n\n```bash\nvzdump 101 --mode snapshot --compress zstd\n```",
                'objectives' => "- Une sauvegarde par nuit, sans intervention\n- Sept jours de rétention\n- Une alerte en cas d'échec",
            ]);
            foreach ([['1.1', 'Rotation sur sept jours', 3], ['1.0', 'Première version', 40]] as [$version, $title, $days]) {
                $backup->updates()->create([
                    'version' => $version.'-demo',
                    'title' => self::PREFIX.$title,
                    'body' => 'Exemple d\'entrée dans l\'historique du projet.',
                    'published_at' => now()->subDays($days),
                ]);
            }

            // Catégories : « Linux » contient « Debian », pour montrer l'arbre.
            $category = fn (string $name, ?Category $parent = null): Category => Category::query()->create([
                'scope' => CategoryScope::Documentation,
                'name' => $name,
                'slug' => 'demo-'.str($name)->slug(),
                'parent_id' => $parent?->id,
            ]);
            $linux = $category('Linux');
            $categories = [
                'proxmox' => $category('Proxmox'),
                'cloudflare' => $category('Cloudflare'),
                'debian' => $category('Debian', $linux),
                'docker' => $category('Docker'),
            ];

            $docs = [
                ['proxmox', 'creer-conteneur-lxc', 'Créer un conteneur LXC Debian', 'Créer un conteneur non privilégié à partir du modèle Debian.', Visibility::Public],
                ['cloudflare', 'exposer-service-tunnel', 'Exposer un service avec un tunnel', 'Publier un service sans ouvrir de port, avec cloudflared.', Visibility::Public],
                ['debian', 'durcir-ssh', 'Durcir SSH sur un serveur neuf', 'Clés, root désactivé, mots de passe refusés.', Visibility::Public],
                ['docker', 'sauvegarder-volumes', "Sauvegarder les volumes d'un conteneur", 'Archiver et restaurer un volume Docker.', Visibility::Public],
                ['proxmox', 'note-privee', 'Note privée', 'Visible uniquement par un administrateur connecté.', Visibility::Private],
            ];
            foreach ($docs as $i => [$key, $file, $title, $excerpt, $visibility]) {
                Documentation::query()->create([
                    'category_id' => $categories[$key]->id,
                    'title' => self::PREFIX.$title,
                    'slug' => 'demo-'.$file,
                    'excerpt' => $excerpt,
                    'body_md' => (string) file_get_contents(database_path("data/demo-docs/{$key}--{$file}.md")),
                    'visibility' => $visibility,
                    'status' => PublicationStatus::Published,
                    'published_at' => now()->subDays(2 + $i * 6),
                ]);
            }

            $serviceCategory = Category::query()->create(['scope' => CategoryScope::Service, 'name' => 'Applications', 'slug' => 'demo-applications']);
            $services = [
                ['Application web', 'Exemple de service surveillé automatiquement.', MonitoringType::Http, null, ServiceStatus::Operational, 182],
                ['Outil en ligne', 'Exemple de service perturbé, avec un incident en cours.', MonitoringType::Http, null, ServiceStatus::Degraded, 1400],
                ['Service interne', 'Exemple de service à statut manuel, en maintenance.', MonitoringType::None, ServiceStatus::Maintenance, ServiceStatus::Unknown, null],
            ];
            foreach ($services as $i => [$name, $description, $monitoring, $manual, $current, $ms]) {
                $service = Service::query()->create([
                    'category_id' => $i < 2 ? $serviceCategory->id : null,
                    'name' => self::PREFIX.$name,
                    'slug' => 'demo-'.str($name)->slug(),
                    'description' => $description,
                    'monitoring' => $monitoring,
                    // Adresse réservée aux exemples (RFC 2606) : sondée par portal:check-services tant que la démo est présente.
                    'check_url' => $monitoring === MonitoringType::Http ? 'https://example.org/' : null,
                    'manual_status' => $manual,
                    'current_status' => $current,
                    'last_response_ms' => $ms,
                    'last_checked_at' => $monitoring === MonitoringType::None ? null : now()->subMinutes(2),
                    'is_public' => true,
                    'position' => $i + 1,
                ]);

                if ($monitoring === MonitoringType::None) {
                    continue;
                }

                // 90 jours de mesures fictives, déterministes, avec quelques baisses.
                for ($day = 89; $day >= 0; $day--) {
                    $dip = ($day * 7 + $i * 13) % 31 === 0;
                    $service->dailyStats()->create([
                        'date' => today()->subDays($day),
                        'uptime_percent' => $dip ? ($i === 0 ? 98.6 : 91.2) : 100,
                        'avg_response_ms' => (int) $ms + ($day * 37 % 90),
                        'checks_count' => 288,
                    ]);
                }
            }

            $tool = Service::query()->where('slug', 'demo-outil-en-ligne')->firstOrFail();
            $tool->incidents()->create([
                'status' => ServiceStatus::Degraded,
                'title' => self::PREFIX.'Temps de réponse élevés',
                'note' => 'Exemple d\'incident en cours.',
                'started_at' => now()->subHours(3),
            ]);
            $tool->incidents()->create([
                'status' => ServiceStatus::Down,
                'title' => self::PREFIX.'Coupure après une mise à jour',
                'note' => 'Exemple d\'incident résolu.',
                'started_at' => now()->subDays(5)->subMinutes(40),
                'ended_at' => now()->subDays(5),
            ]);

            BotRelease::query()->create([
                'version' => '0.0.0-demo',
                'title' => self::PREFIX.'Exemple de patchnote',
                'released_at' => now()->subDay(),
                'source' => DataSource::Manual,
                'status' => PublicationStatus::Published,
            ]);

            foreach (['Nouvelle documentation publiée', 'Projet mis à jour', 'Nouvelle version du bot'] as $i => $title) {
                ActivityEvent::query()->create([
                    'type' => ActivityType::Published,
                    'title' => self::PREFIX.$title,
                    'is_public' => true,
                    'occurred_at' => now()->subDays($i * 3 + 1),
                ]);
            }

            $backup->documentations()->attach(Documentation::query()->where('slug', 'demo-sauvegarder-volumes')->value('id'));
        });
    }

    public static function remove(): void
    {
        DB::transaction(function (): void {
            $projects = Project::withTrashed()->where('slug', 'like', 'demo-%')->get();
            foreach ($projects as $project) {
                $project->technologies()->detach();
                $project->documentations()->detach();
                $project->forceDelete();
            }
            Documentation::withTrashed()->where('slug', 'like', 'demo-%')->forceDelete();
            Service::withTrashed()->where('slug', 'like', 'demo-%')->forceDelete();
            Category::query()->where('slug', 'like', 'demo-%')->delete();
            Technology::query()->where('slug', 'like', 'demo-%')->delete();
            BotRelease::query()->where('version', 'like', '%-demo')->delete();
            ActivityEvent::query()->where('title', 'like', self::PREFIX.'%')->delete();
        });
    }
}
