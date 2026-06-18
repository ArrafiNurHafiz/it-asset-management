<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    public function test_guest_cannot_access_categories(): void
    {
        $response = $this->get(route('admin.categories.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_cannot_access_categories(): void
    {
        $user = User::factory()->create();
        $user->assignRole('employee');

        $response = $this->actingAs($user)->get(route('admin.categories.index'));
        $response->assertForbidden();
    }

    public function test_manager_cannot_access_categories(): void
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        $response = $this->actingAs($user)->get(route('admin.categories.index'));
        $response->assertForbidden();
    }

    public function test_admin_can_view_categories(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        Category::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.categories.index'));
        $response->assertOk();
        $response->assertViewHas('categories');
    }

    public function test_super_admin_can_view_categories(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Category::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.categories.index'));
        $response->assertOk();
    }

    public function test_admin_can_create_category(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->get(route('admin.categories.create'));
        $response->assertOk();

        $response = $this->actingAs($user)->post(route('admin.categories.store'), [
            'name' => 'Laptop',
            'description' => 'Laptop category for all laptop assets',
        ]);

        $response->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', [
            'name' => 'Laptop',
            'slug' => 'laptop',
        ]);
    }

    public function test_category_validation_fails_on_missing_required_fields(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->post(route('admin.categories.store'), []);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_category_name_must_be_unique(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        Category::factory()->create(['name' => 'Laptop']);

        $response = $this->actingAs($user)->post(route('admin.categories.store'), [
            'name' => 'Laptop',
        ]);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_admin_can_update_category(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $category = Category::factory()->create();

        $response = $this->actingAs($user)->put(route('admin.categories.update', $category), [
            'name' => 'Updated Category Name',
            'description' => 'Updated description',
        ]);

        $response->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Updated Category Name',
            'slug' => 'updated-category-name',
        ]);
    }

    public function test_update_category_name_unique_ignores_self(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $category = Category::factory()->create(['name' => 'Laptop']);

        $response = $this->actingAs($user)->put(route('admin.categories.update', $category), [
            'name' => 'Laptop',
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_admin_cannot_delete_category(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $category = Category::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.categories.destroy', $category));
        $response->assertForbidden();
    }

    public function test_super_admin_can_delete_category(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $category = Category::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.categories.destroy', $category));
        $response->assertRedirect(route('admin.categories.index'));
        $this->assertSoftDeleted($category);
    }

    public function test_super_admin_can_view_create_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $response = $this->actingAs($user)->get(route('admin.categories.create'));
        $response->assertOk();
    }

    public function test_super_admin_can_view_edit_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $category = Category::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.categories.edit', $category));
        $response->assertOk();
        $response->assertViewHas('category');
    }

    public function test_categories_index_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Category::factory()->create(['status' => 'active', 'name' => 'Laptop']);
        Category::factory()->create(['status' => 'inactive', 'name' => 'Monitor']);

        $response = $this->actingAs($user)->get(route('admin.categories.index', ['status' => 'active']));
        $response->assertOk();
        $response->assertSee('Laptop');
        $response->assertDontSee('Monitor');
    }

    public function test_categories_index_can_be_searched(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Category::factory()->create(['name' => 'Laptop', 'slug' => 'laptop']);
        Category::factory()->create(['name' => 'Monitor', 'slug' => 'monitor']);

        $response = $this->actingAs($user)->get(route('admin.categories.index', ['search' => 'Laptop']));
        $response->assertOk();
        $response->assertSee('Laptop');
        $response->assertDontSee('Monitor');
    }
}
