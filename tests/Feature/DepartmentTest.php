<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    public function test_guest_cannot_access_departments(): void
    {
        $response = $this->get(route('admin.departments.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_cannot_access_departments(): void
    {
        $user = User::factory()->create();
        $user->assignRole('employee');

        $response = $this->actingAs($user)->get(route('admin.departments.index'));
        $response->assertForbidden();
    }

    public function test_manager_cannot_access_departments(): void
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        $response = $this->actingAs($user)->get(route('admin.departments.index'));
        $response->assertForbidden();
    }

    public function test_admin_can_view_departments(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        Department::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.departments.index'));
        $response->assertOk();
        $response->assertViewHas('departments');
    }

    public function test_super_admin_can_view_departments(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Department::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.departments.index'));
        $response->assertOk();
    }

    public function test_admin_can_create_department(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->get(route('admin.departments.create'));
        $response->assertOk();

        $response = $this->actingAs($user)->post(route('admin.departments.store'), [
            'name' => 'Information Technology',
        ]);

        $response->assertRedirect(route('admin.departments.index'));
        $this->assertDatabaseHas('departments', [
            'name' => 'Information Technology',
        ]);
    }

    public function test_department_validation_fails_on_missing_required_fields(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->post(route('admin.departments.store'), []);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_department_name_must_be_unique(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        Department::factory()->create(['name' => 'IT']);

        $response = $this->actingAs($user)->post(route('admin.departments.store'), [
            'name' => 'IT',
        ]);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_admin_can_update_department(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $department = Department::factory()->create();

        $response = $this->actingAs($user)->put(route('admin.departments.update', $department), [
            'name' => 'Updated Department',
        ]);

        $response->assertRedirect(route('admin.departments.index'));
        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'name' => 'Updated Department',
        ]);
    }

    public function test_update_department_name_unique_ignores_self(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $department = Department::factory()->create(['name' => 'IT']);

        $response = $this->actingAs($user)->put(route('admin.departments.update', $department), [
            'name' => 'IT',
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_admin_cannot_delete_department(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $department = Department::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.departments.destroy', $department));
        $response->assertForbidden();
    }

    public function test_super_admin_can_delete_department(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $department = Department::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.departments.destroy', $department));
        $response->assertRedirect(route('admin.departments.index'));
    }

    public function test_super_admin_can_view_create_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $response = $this->actingAs($user)->get(route('admin.departments.create'));
        $response->assertOk();
    }

    public function test_super_admin_can_view_edit_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $department = Department::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.departments.edit', $department));
        $response->assertOk();
        $response->assertViewHas('department');
    }

    public function test_departments_index_can_be_searched(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Department::factory()->create(['name' => 'Information Technology']);
        Department::factory()->create(['name' => 'Human Resources']);

        $response = $this->actingAs($user)->get(route('admin.departments.index', ['search' => 'Information']));
        $response->assertOk();
        $response->assertSee('Information Technology');
        $response->assertDontSee('Human Resources');
    }
}
