<?php

namespace Tests\Feature\Portal;

use App\Enums\HomeBlockType;
use App\Enums\MonitoringType;
use App\Enums\PublicationStatus;
use App\Enums\ServiceStatus;
use App\Enums\Visibility;
use App\Models\BotStatus;
use App\Models\Competency;
use App\Models\Documentation;
use App\Models\HomeBlock;
use App\Models\Note;
use App\Models\Project;
use App\Models\Service;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_slugs_are_generated_and_kept_unique(): void
    {
        $first = Project::query()->create(['name' => 'Portail personnel']);
        $second = Project::query()->create(['name' => 'Portail personnel']);
        $first->delete();
        $third = Project::query()->create(['name' => 'Portail personnel']);

        $this->assertSame('portail-personnel', $first->slug);
        $this->assertSame('portail-personnel-2', $second->slug);
        $this->assertSame('portail-personnel-3', $third->slug, 'un slug supprimé reste réservé');
    }

    public function test_publishing_sets_the_publication_date_once(): void
    {
        $project = Project::query()->create(['name' => 'Brouillon']);
        $this->assertNull($project->published_at);
        $this->assertSame(0, Project::query()->published()->count());

        $project->update(['status' => PublicationStatus::Published]);
        $date = $project->published_at;

        $this->assertNotNull($date);
        $this->assertSame(1, Project::query()->published()->count());

        $project->update(['name' => 'Renommé']);
        $this->assertEquals($date, $project->fresh()?->published_at);
    }

    public function test_private_documentation_is_only_visible_to_an_admin(): void
    {
        $this->makeDoc('Publique', Visibility::Public);
        $this->makeDoc('Privée', Visibility::Private);
        Documentation::query()->create(['title' => 'Brouillon', 'body_md' => 'x']);

        $this->assertSame(['Publique'], Documentation::query()->visibleTo(null)->pluck('title')->all());
        $this->assertSame(
            ['Publique'],
            Documentation::query()->visibleTo(User::factory()->editor()->create())->pluck('title')->all(),
        );
        $this->assertEqualsCanonicalizing(
            ['Publique', 'Privée'],
            Documentation::query()->visibleTo(User::factory()->create())->pluck('title')->all(),
        );
    }

    public function test_notes_are_filtered_by_owner(): void
    {
        [$alice, $bob] = User::factory()->count(2)->create();
        $alice->notes()->create(['title' => 'Note A', 'body_md' => 'a']);
        $bob->notes()->create(['title' => 'Note B', 'body_md' => 'b']);

        $this->assertSame(['Note A'], Note::query()->ownedBy($alice)->pluck('title')->all());
    }

    public function test_internal_service_details_are_never_serialized(): void
    {
        $service = Service::query()->create([
            'name' => 'Exemple',
            'monitoring' => MonitoringType::Http,
            'check_url' => 'http://10.0.0.5:8080/health',
            'kuma_monitor_id' => 12,
        ]);

        $json = $service->fresh()?->toJson() ?? '';

        $this->assertStringNotContainsString('10.0.0.5', $json);
        $this->assertStringNotContainsString('check_url', $json);
        $this->assertStringNotContainsString('kuma_monitor_id', $json);
    }

    public function test_service_display_status_prefers_maintenance_and_manual_status(): void
    {
        $service = new Service([
            'name' => 'Exemple',
            'monitoring' => MonitoringType::Http,
            'current_status' => ServiceStatus::Operational,
        ]);
        $this->assertSame(ServiceStatus::Operational, $service->displayStatus());

        $service->manual_status = ServiceStatus::Maintenance;
        $this->assertSame(ServiceStatus::Maintenance, $service->displayStatus());

        $unmonitored = new Service(['name' => 'Sans sonde', 'monitoring' => MonitoringType::None, 'manual_status' => null, 'current_status' => ServiceStatus::Operational]);
        $this->assertSame(ServiceStatus::Unknown, $unmonitored->displayStatus());
    }

    public function test_home_blocks_cannot_hold_portfolio_content(): void
    {
        $types = array_map(fn (HomeBlockType $type) => $type->value, HomeBlockType::cases());

        foreach (['education', 'educations', 'skills', 'experiences', 'missions', 'portfolio', 'profile'] as $forbidden) {
            $this->assertNotContains($forbidden, $types);
        }

        $this->expectException(\ValueError::class);
        HomeBlock::query()->create(['type' => 'skills'])->type;
    }

    public function test_bot_status_is_a_single_row(): void
    {
        $this->assertFalse(BotStatus::current()->is_online);
        BotStatus::current();

        $this->assertSame(1, BotStatus::query()->count());
    }

    public function test_tags_are_stored_with_a_morph_alias(): void
    {
        $project = Project::query()->create(['name' => 'Projet']);
        $project->tags()->attach(Tag::query()->create(['name' => 'Proxmox']));

        $this->assertDatabaseHas('taggables', ['taggable_type' => 'project', 'taggable_id' => $project->id]);
    }

    public function test_reference_seeder_is_idempotent_and_contains_no_account(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(6, Competency::query()->count());
        $this->assertSame(7, HomeBlock::query()->count());
        $this->assertSame(0, User::query()->count());
    }

    private function makeDoc(string $title, Visibility $visibility): void
    {
        Documentation::query()->create([
            'title' => $title,
            'body_md' => 'x',
            'visibility' => $visibility,
            'status' => PublicationStatus::Published,
        ]);
    }
}
