<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    public function test_guest_cannot_access_users(): void
    {
        $response = $this->get(route('admin.users.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_cannot_access_users(): void
    {
        $user = User::factory()->create();
        $user->assignRole('employee');

        $response = $this->actingAs($user)->get(route('admin.users.index'));
        $response->assertForbidden();
    }

    public function test_manager_cannot_access_users(): void
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        $response = $this->actingAs($user)->get(route('admin.users.index'));
        $response->assertForbidden();
    }

    public function test_admin_can_view_users(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        User::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.users.index'));
        $response->assertOk();
        $response->assertViewHas('users');
    }

    public function test_super_admin_can_view_users(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        User::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.users.index'));
        $response->assertOk();
    }

    public function test_admin_can_create_user(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->get(route('admin.users.create'));
        $response->assertOk();

        $role = \Spatie\Permission\Models\Role::where('name', 'employee')->first();

        $response = $this->actingAs($user)->post(route('admin.users.store'), [
            'employee_id' => 'EMP-001',
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'roles' => [$role->id],
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'employee_id' => 'EMP-001',
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);
    }

    public function test_user_validation_fails_on_missing_required_fields(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->post(route('admin.users.store'), []);
        $response->assertSessionHasErrors(['employee_id', 'name', 'email', 'password', 'roles']);
    }

    public function test_user_email_must_be_unique(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        User::factory()->create(['email' => 'john@example.com']);

        $role = \Spatie\Permission\Models\Role::where('name', 'employee')->first();

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'employee_id' => 'EMP-002',
            'name' => 'Another User',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'roles' => [$role->id],
        ]);
        $response->assertSessionHasErrors(['email']);
    }

    public function test_user_employee_id_must_be_unique(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        User::factory()->create(['employee_id' => 'EMP-001']);

        $role = \Spatie\Permission\Models\Role::where('name', 'employee')->first();

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'employee_id' => 'EMP-001',
            'name' => 'Another User',
            'email' => 'another@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'roles' => [$role->id],
        ]);
        $response->assertSessionHasErrors(['employee_id']);
    }

    public function test_admin_can_update_user(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $user = User::factory()->create(['employee_id' => 'EMP-001']);
        $role = \Spatie\Permission\Models\Role::where('name', 'employee')->first();

        $response = $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'employee_id' => 'EMP-001',
            'name' => 'Updated Name',
            'email' => $user->email,
            'roles' => [$role->id],
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_update_user_email_unique_ignores_self()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $user = User::factory()->create(['email' => 'user@example.com', 'employee_id' => 'EMP-001']);
        $role = \Spatie\Permission\Models\Role::where('name', 'employee')->first();

        $response = $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'employee_id' => 'EMP-001',
            'name' => 'Updated Name',
            'email' => 'user@example.com',
            'roles' => [$role->id],
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_update_user_employee_id_unique_ignores_self(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $user = User::factory()->create(['employee_id' => 'EMP-001']);
        $role = \Spatie\Permission\Models\Role::where('name', 'employee')->first();

        $response = $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'employee_id' => 'EMP-001',
            'name' => 'Updated Name',
            'email' => $user->email,
            'roles' => [$role->id],
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_admin_cannot_delete_user(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $user = User::factory()->create();

        $response = $this->actingAs($admin)->delete(route('admin.users.destroy', $user));
        $response->assertForbidden();
    }

    public function test_super_admin_can_delete_user(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super-admin');

        $user = User::factory()->create();

        $response = $this->actingAs($superAdmin)->delete(route('admin.users.destroy', $user));
        $response->assertRedirect(route('admin.users.index'));
    }

    public function test_super_admin_can_view_create_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $response = $this->actingAs($user)->get(route('admin.users.create'));
        $response->assertOk();
    }

    public function test_super_admin_can_view_edit_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $targetUser = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.users.edit', $targetUser));
        $response->assertOk();
        $response->assertViewHas('user');
    }

    public function test_users_index_can_be_searched(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        User::factory()->create(['name' => 'John Doe', 'employee_id' => 'EMP-001']);
        User::factory()->create(['name' => 'Jane Smith', 'employee_id' => 'EMP-002']);

        $response = $this->actingAs($user)->get(route('admin.users.index', ['search' => 'John']));
        $response->assertOk();
        $response->assertSee('John Doe');
        $response->assertDontSee('Jane Smith');
    }

    public function test_users_index_can_be_filtered_by_department(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');

        $department = Department::factory()->create();

        User::factory()->create(['name' => 'John', 'department_id' => $department->id]);
        User::factory()->create(['name' => 'Jane', 'department_id' => null]);

        $response = $this->actingAs($admin)->get(route('admin.users.index', ['department_id' => $department->id]));
        $response->assertOk();
        $response->assertSee('John');
        $response->assertDontSee('Jane');
    }

    public function test_users_index_can_be_filtered_by_role(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');

        $employeeUser = User::factory()->create(['name' => 'Employee User']);
        $employeeUser->assignRole('employee');

        $managerUser = User::factory()->create(['name' => 'Manager User']);
        $managerUser->assignRole('manager');

        $response = $this->actingAs($admin)->get(route('admin.users.index', ['role' => 'employee']));
        $response->assertOk();
        $response->assertSee('Employee User');
        $response->assertDontSee('Manager User');
    }

    public function test_users_index_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        User::factory()->create(['name' => 'Active User', 'status' => 'active']);
        User::factory()->create(['name' => 'Inactive User', 'status' => 'inactive']);

        $response = $this->actingAs($user)->get(route('admin.users.index', ['status' => 'active']));
        $response->assertOk();
        $response->assertSee('Active User');
        $response->assertDontSee('Inactive User');
    }
}
