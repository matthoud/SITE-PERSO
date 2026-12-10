<?php

namespace Tests\Feature\Admin;

use App\Enums\CategoryScope;
use App\Models\Category;
use App\Models\Documentation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_categories_are_created_as_a_tree(): void
    {
        $this->post('/admin/categories/doc', ['name' => 'Linux', 'slug' => '', 'parent_id' => null, 'description' => '', 'position' => 0])->assertRedirect('/admin/categories/doc');
        $linux = Category::query()->sole();
        $this->post('/admin/categories/doc', ['name' => 'Debian', 'parent_id' => $linux->id]);

        $this->get('/admin/categories/doc')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/categories/index')
            ->has('categories', 2)
            ->where('categories.0.slug', 'linux')
            ->where('categories.0.children_count', 1)
            ->where('categories.1.depth', 1));
    }

    public function test_a_category_cannot_be_moved_into_its_own_branch(): void
    {
        $linux = Category::query()->create(['scope' => CategoryScope::Documentation, 'name' => 'Linux', 'slug' => 'linux']);
        $debian = Category::query()->create(['scope' => CategoryScope::Documentation, 'name' => 'Debian', 'slug' => 'debian', 'parent_id' => $linux->id]);

        $this->put("/admin/categories/doc/{$linux->id}", ['name' => 'Linux', 'parent_id' => $debian->id])
            ->assertSessionHasErrors(['parent_id' => 'Une catégorie ne peut pas être rangée dans elle-même ni dans une de ses sous-catégories.']);
        $this->put("/admin/categories/doc/{$linux->id}", ['name' => 'Linux', 'parent_id' => $linux->id])->assertSessionHasErrors('parent_id');
    }

    public function test_deleting_a_category_keeps_its_documentations(): void
    {
        $linux = Category::query()->create(['scope' => CategoryScope::Documentation, 'name' => 'Linux', 'slug' => 'linux']);
        $debian = Category::query()->create(['scope' => CategoryScope::Documentation, 'name' => 'Debian', 'slug' => 'debian', 'parent_id' => $linux->id]);
        $doc = Documentation::query()->create(['title' => 'Doc', 'body_md' => 'x', 'category_id' => $linux->id]);

        $this->delete("/admin/categories/doc/{$linux->id}")->assertRedirect();

        $this->assertNull($doc->refresh()->category_id);
        $this->assertNull($debian->refresh()->parent_id);
    }

    public function test_scopes_are_kept_apart(): void
    {
        $project = Category::query()->create(['scope' => CategoryScope::Project, 'name' => 'Web', 'slug' => 'web']);

        $this->get('/admin/categories/inconnu')->assertNotFound();
        $this->delete("/admin/categories/doc/{$project->id}")->assertNotFound();
        $this->assertModelExists($project);
    }
}
