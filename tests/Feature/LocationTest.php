<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    public function test_guest_cannot_access_locations(): void
    {
        $response = $this->get(route('admin.locations.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_cannot_access_locations(): void
    {
        $user = User::factory()->create();
        $user->assignRole('employee');

        $response = $this->actingAs($user)->get(route('admin.locations.index'));
        $response->assertForbidden();
    }

    public function test_manager_cannot_access_locations(): void
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        $response = $this->actingAs($user)->get(route('admin.locations.index'));
        $response->assertForbidden();
    }

    public function test_admin_can_view_locations(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        Location::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.locations.index'));
        $response->assertOk();
        $response->assertViewHas('locations');
    }

    public function test_super_admin_can_view_locations(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Location::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.locations.index'));
        $response->assertOk();
    }

    public function test_admin_can_create_location(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->get(route('admin.locations.create'));
        $response->assertOk();

        $response = $this->actingAs($user)->post(route('admin.locations.store'), [
            'name' => 'Gedung A Lantai 3',
            'code' => 'GD-A-3',
            'description' => 'Main office floor',
            'address' => 'Jl. Merdeka No. 1',
        ]);

        $response->assertRedirect(route('admin.locations.index'));
        $this->assertDatabaseHas('locations', [
            'name' => 'Gedung A Lantai 3',
            'code' => 'GD-A-3',
        ]);
    }

    public function test_location_validation_fails_on_missing_required_fields(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->post(route('admin.locations.store'), []);
        $response->assertSessionHasErrors(['name', 'code']);
    }

    public function test_location_code_must_be_unique(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        Location::factory()->create(['code' => 'GD-A-3']);

        $response = $this->actingAs($user)->post(route('admin.locations.store'), [
            'name' => 'Another Location',
            'code' => 'GD-A-3',
        ]);
        $response->assertSessionHasErrors(['code']);
    }

    public function test_admin_can_update_location(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $location = Location::factory()->create();

        $response = $this->actingAs($user)->put(route('admin.locations.update', $location), [
            'name' => 'Updated Name',
            'code' => $location->code,
            'description' => 'Updated description',
            'address' => 'Updated address',
        ]);

        $response->assertRedirect(route('admin.locations.index'));
        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_update_location_code_unique_ignores_self(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $location = Location::factory()->create(['code' => 'GD-A-3']);

        $response = $this->actingAs($user)->put(route('admin.locations.update', $location), [
            'name' => 'Updated Name',
            'code' => 'GD-A-3',
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_admin_cannot_delete_location(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $location = Location::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.locations.destroy', $location));
        $response->assertForbidden();
    }

    public function test_super_admin_can_delete_location(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $location = Location::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.locations.destroy', $location));
        $response->assertRedirect(route('admin.locations.index'));
        $this->assertSoftDeleted($location);
    }

    public function test_super_admin_can_view_create_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $response = $this->actingAs($user)->get(route('admin.locations.create'));
        $response->assertOk();
    }

    public function test_super_admin_can_view_edit_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $location = Location::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.locations.edit', $location));
        $response->assertOk();
        $response->assertViewHas('location');
    }

    public function test_locations_index_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Location::factory()->create(['status' => 'active', 'code' => 'ACT-01']);
        Location::factory()->create(['status' => 'inactive', 'code' => 'INA-01']);

        $response = $this->actingAs($user)->get(route('admin.locations.index', ['status' => 'active']));
        $response->assertOk();
        $response->assertSee('ACT-01');
        $response->assertDontSee('INA-01');
    }

    public function test_locations_index_can_be_searched(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Location::factory()->create(['name' => 'Server Room', 'code' => 'SRV-01']);
        Location::factory()->create(['name' => 'Meeting Room', 'code' => 'MTG-01']);

        $response = $this->actingAs($user)->get(route('admin.locations.index', ['search' => 'Server']));
        $response->assertOk();
        $response->assertSee('SRV-01');
        $response->assertDontSee('MTG-01');
    }
}
