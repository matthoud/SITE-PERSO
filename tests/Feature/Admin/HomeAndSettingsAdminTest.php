<?php

namespace Tests\Feature\Admin;

use App\Enums\HomeBlockType;
use App\Models\HomeBlock;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeAndSettingsAdminTest extends TestCase
{
    use RefreshDatabase;

    private function block(HomeBlockType $type): HomeBlock
    {
        return HomeBlock::query()->create(['type' => $type, 'is_visible' => true]);
    }

    public function test_home_and_settings_routes_are_protected_by_the_server(): void
    {
        $block = $this->block(HomeBlockType::Shortcuts);
        $routes = [
            ['get', '/admin/accueil'], ['post', '/admin/accueil'], ['put', '/admin/accueil/ordre'],
            ['put', "/admin/accueil/{$block->id}"], ['delete', "/admin/accueil/{$block->id}"],
            ['get', '/admin/parametres'], ['put', '/admin/parametres'],
        ];

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect('/login');
        }

        $this->actingAs(User::factory()->editor()->create());

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        $this->assertModelExists($block);
        $this->assertSame(0, Setting::query()->count());
    }

    public function test_a_block_can_be_hidden_renamed_and_limited(): void
    {
        $shortcuts = $this->block(HomeBlockType::Shortcuts);
        $this->actingAs(User::factory()->create());

        $this->get('/admin/accueil')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/home')
            ->where('blocks.0.has_content', true)
            ->where('blocks.0.default_limit', null));

        $this->put("/admin/accueil/{$shortcuts->id}", ['title' => 'Partout ailleurs', 'is_visible' => true])
            ->assertSessionHasNoErrors();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('blocks.0.title', 'Partout ailleurs'));

        // Le nombre d'éléments n'existe pas pour ce bloc.
        $this->put("/admin/accueil/{$shortcuts->id}", ['title' => '', 'is_visible' => true, 'limit' => 4])
            ->assertSessionHasErrors('limit');

        $this->put("/admin/accueil/{$shortcuts->id}", ['title' => '', 'is_visible' => false])->assertSessionHasNoErrors();
        $this->assertNull($shortcuts->refresh()->title);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('blocks', 0));

        $docs = $this->block(HomeBlockType::LatestDocumentations);
        $this->put("/admin/accueil/{$docs->id}", ['title' => '', 'is_visible' => true, 'limit' => 13])->assertSessionHasErrors('limit');
        $this->put("/admin/accueil/{$docs->id}", ['title' => '', 'is_visible' => true, 'limit' => 2])->assertSessionHasNoErrors();
        $this->assertSame(['limit' => 2], $docs->refresh()->settings);
    }

    public function test_the_intro_heading_and_text_can_be_changed(): void
    {
        $intro = $this->block(HomeBlockType::Intro);
        $this->actingAs(User::factory()->create())
            ->put("/admin/accueil/{$intro->id}", ['title' => '', 'is_visible' => true, 'heading' => 'Bienvenue', 'text' => 'Texte libre.'])
            ->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('blocks.0.data.heading', 'Bienvenue')
            ->where('blocks.0.data.text', 'Texte libre.'));

        $this->put("/admin/accueil/{$intro->id}", ['title' => '', 'is_visible' => true, 'heading' => '', 'text' => ''])->assertSessionHasNoErrors();
        $this->assertNull($intro->refresh()->settings);
    }

    public function test_blocks_are_reordered_and_each_type_is_added_once(): void
    {
        $a = $this->block(HomeBlockType::Intro);
        $b = $this->block(HomeBlockType::Shortcuts);
        $this->actingAs(User::factory()->create());

        $this->put('/admin/accueil/ordre', ['ids' => [$b->id]])->assertSessionHasErrors('ids');
        $this->put('/admin/accueil/ordre', ['ids' => [$b->id, $a->id]])->assertSessionHasNoErrors();
        $this->assertSame([$b->id, $a->id], HomeBlock::query()->ordered()->pluck('id')->all());

        $this->post('/admin/accueil', ['type' => 'shortcuts'])->assertSessionHasErrors('type');
        $this->post('/admin/accueil', ['type' => 'experiences'])->assertSessionHasErrors('type');
        $this->post('/admin/accueil', ['type' => 'github_repositories'])->assertSessionHasNoErrors();
        $this->assertSame(HomeBlockType::GithubRepositories, HomeBlock::query()->ordered()->get()->last()?->type);

        $this->delete("/admin/accueil/{$a->id}")->assertRedirect();
        $this->assertModelMissing($a);
        $this->get('/admin/accueil')->assertInertia(fn (Assert $page) => $page
            ->where('available_types', fn ($types) => collect($types)->pluck('value')->contains('intro')));
    }

    public function test_site_settings_are_shown_publicly_and_fall_back_to_the_config(): void
    {
        config(['portal.owner' => 'Nom par défaut', 'portal.links.github' => null]);
        $this->block(HomeBlockType::Shortcuts);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('site.owner', 'Nom par défaut')
            ->where('site.links', []));

        $this->actingAs(User::factory()->create())->put('/admin/parametres', [
            'site_name' => 'Mon portail',
            'owner' => '',
            'description' => 'Description de test.',
            'github_url' => 'https://github.com/exemple',
            'linkedin_url' => '',
            'contact_email' => 'contact@example.org',
        ])->assertSessionHasNoErrors();

        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
        $this->get('/')
            ->assertSee('<title inertia>Mon portail</title>', false)
            ->assertSee('content="Description de test."', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('site.owner', 'Nom par défaut')
                ->where('site.links.github', 'https://github.com/exemple')
                ->where('site.links.email', 'mailto:contact@example.org')
                ->missing('site.links.linkedin'));
    }

    public function test_settings_are_validated_in_french(): void
    {
        $this->actingAs(User::factory()->create())->put('/admin/parametres', [
            'site_name' => '', 'owner' => '', 'description' => '',
            'github_url' => 'http://github.com/exemple', 'linkedin_url' => 'pas un lien', 'contact_email' => 'pas-un-email',
        ])->assertSessionHasErrors([
            'github_url' => 'Le lien GitHub doit commencer par https://.',
            'linkedin_url',
            'contact_email',
        ]);

        $this->assertSame([], app(SiteSettings::class)->stored());
    }
}
