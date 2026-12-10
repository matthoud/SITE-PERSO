<?php

namespace Database\Seeders;

use App\Enums\CategoryScope;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Competency;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Institution;
use App\Models\Mission;
use App\Models\Organization;
use App\Models\Page;
use App\Models\PortfolioProfile;
use App\Models\Setting;
use App\Models\Technology;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Reprise du contenu de l'ancien portfolio Wix (database/data/wix-import.json).
 *
 * Exécutée une seule fois : un réglage « import.wix » est posé à la fin, pour
 * qu'une nouvelle exécution n'écrase jamais les corrections faites ensuite
 * dans l'administration.
 */
class WixImportSeeder extends Seeder
{
    public const SETTING = 'import.wix';

    public function run(): void
    {
        if (Setting::get(self::SETTING) !== null) {
            $this->command?->info('Reprise Wix déjà effectuée : rien à faire.');

            return;
        }

        $this->call(ReferenceDataSeeder::class);

        /** @var array<string, mixed> $data */
        $data = json_decode((string) file_get_contents(database_path('data/wix-import.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data): void {
            $this->import($data);
            Setting::put(self::SETTING, ['imported_at' => now()->toIso8601String(), 'source' => $data['source']]);
        });

        $this->command?->info('Reprise Wix effectuée : '.count($data['missions']).' missions.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function import(array $data): void
    {
        $published = ['status' => PublicationStatus::Published];

        PortfolioProfile::query()->create($data['profile']);

        $institutions = [];
        foreach ($data['institutions'] as $row) {
            $institutions[$row['key']] = Institution::query()->create(['name' => $row['name'], 'city' => $row['city']]);
        }

        $educations = [];
        foreach ($data['educations'] as $row) {
            $educations[$row['key']] = Education::query()->create([
                'institution_id' => $row['institution'] === null ? null : $institutions[$row['institution']]->id,
                'type' => $row['type'],
                'title' => $row['title'],
                'speciality' => $row['speciality'],
                'start_date' => $row['start'],
                'end_date' => $row['end'],
                'period_label' => $row['period_label'],
            ] + $published);
        }

        $organizations = [];
        foreach ($data['organizations'] as $row) {
            $organizations[$row['slug']] = Organization::query()->create($row);
        }

        $experiences = [];
        foreach ($data['experiences'] as $row) {
            $experiences[$row['slug']] = Experience::query()->create([
                'organization_id' => $organizations[$row['organization']]->id,
                'type' => $row['type'],
                'slug' => $row['slug'],
                'role' => $row['role'],
                'department' => $row['department'],
                'start_date' => $row['start'],
                'end_date' => $row['end'],
                'period_label' => $row['period_label'],
            ] + $published);
        }

        $competencies = Competency::query()->pluck('id', 'label');

        foreach ($data['missions'] as $row) {
            $category = $row['category'] === null ? null : Category::query()->firstOrCreate(
                ['scope' => CategoryScope::Mission, 'slug' => str($row['category'])->slug()->toString()],
                ['name' => $row['category']],
            );

            $mission = Mission::query()->create([
                'context' => $row['context'],
                'title' => $row['title'],
                'slug' => $row['slug'],
                'education_id' => $row['context'] === 'training' ? $educations['bts']->id : null,
                'experience_id' => $row['experience'] === null ? null : $experiences[$row['experience']]->id,
                'category_id' => $category?->id,
                'period_start' => $row['start'],
                'period_end' => $row['end'],
                'context_text' => $row['context_text'],
                'objectives' => $row['objectives'],
                'work_done' => $row['work_done'],
                'personal_review' => $row['review'],
            ] + $published);

            $mission->technologies()->attach(array_map(
                fn (string $name): int => Technology::query()->firstOrCreate(['slug' => str($name)->slug()->toString()], ['name' => $name])->id,
                $row['technologies'],
            ));

            $mission->competencies()->attach(array_map(function (string $label) use ($competencies): int {
                return $competencies[$label] ?? throw new RuntimeException("Compétence inconnue : {$label}");
            }, $row['competencies']));
        }

        foreach ($data['pages'] as $row) {
            Page::query()->create($row + $published);
        }
    }
}
