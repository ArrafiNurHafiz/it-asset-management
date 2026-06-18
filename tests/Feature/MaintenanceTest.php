<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Maintenance;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AssetStatusManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    private function createSuperAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');
        return $user;
    }

    private function createAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        return $user;
    }

    private function createEmployee(): User
    {
        $user = User::factory()->create();
        $user->assignRole('employee');
        return $user;
    }

    private function createManager(): User
    {
        $user = User::factory()->create();
        $user->assignRole('manager');
        return $user;
    }

    // --- ACCESS CONTROL ---

    public function test_guest_cannot_access_maintenances(): void
    {
        $response = $this->get(route('admin.maintenances.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_cannot_access_maintenances(): void
    {
        $user = $this->createEmployee();

        $response = $this->actingAs($user)->get(route('admin.maintenances.index'));
        $response->assertForbidden();
    }

    public function test_manager_cannot_access_maintenances(): void
    {
        $user = $this->createManager();

        $response = $this->actingAs($user)->get(route('admin.maintenances.index'));
        $response->assertForbidden();
    }

    public function test_admin_can_view_maintenances(): void
    {
        $admin = $this->createAdmin();

        Maintenance::factory()->count(3)->create();

        $response = $this->actingAs($admin)->get(route('admin.maintenances.index'));
        $response->assertOk();
        $response->assertViewHas('maintenances');
    }

    public function test_super_admin_can_view_maintenances(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.maintenances.index'));
        $response->assertOk();
    }

    // --- CREATE ---

    public function test_admin_can_create_maintenance(): void
    {
        $admin = $this->createAdmin();
        $asset = Asset::factory()->create();

        $response = $this->actingAs($admin)->post(route('admin.maintenances.store'), [
            'asset_id' => $asset->id,
            'title' => 'Monthly server checkup',
            'type' => 'preventive',
            'maintenance_date' => now()->addDay()->format('Y-m-d H:i:s'),
            'status' => 'scheduled',
            'priority' => 'medium',
        ]);

        $response->assertRedirect(route('admin.maintenances.index'));
        $this->assertDatabaseHas('maintenances', [
            'asset_id' => $asset->id,
            'title' => 'Monthly server checkup',
            'type' => 'preventive',
        ]);
    }

    public function test_create_with_in_progress_status_transitions_asset(): void
    {
        $admin = $this->createAdmin();
        $asset = Asset::factory()->create(['status' => 'available']);

        $this->actingAs($admin)->post(route('admin.maintenances.store'), [
            'asset_id' => $asset->id,
            'title' => 'Emergency repair',
            'type' => 'corrective',
            'maintenance_date' => now(),
            'status' => 'in_progress',
            'priority' => 'critical',
        ]);

        $this->assertEquals('maintenance', $asset->fresh()->status);
    }

    public function test_create_with_scheduled_status_does_not_transition_asset(): void
    {
        $admin = $this->createAdmin();
        $asset = Asset::factory()->create(['status' => 'available']);

        $this->actingAs($admin)->post(route('admin.maintenances.store'), [
            'asset_id' => $asset->id,
            'title' => 'Routine check',
            'type' => 'inspection',
            'maintenance_date' => now()->addWeek(),
            'status' => 'scheduled',
            'priority' => 'low',
        ]);

        $this->assertEquals('available', $asset->fresh()->status);
    }

    // --- UPDATE ---

    public function test_admin_can_update_maintenance(): void
    {
        $admin = $this->createAdmin();
        $maintenance = Maintenance::factory()->create(['status' => 'scheduled']);

        $response = $this->actingAs($admin)->put(route('admin.maintenances.update', $maintenance), [
            'asset_id' => $maintenance->asset_id,
            'title' => 'Updated title',
            'type' => $maintenance->type,
            'maintenance_date' => $maintenance->maintenance_date->format('Y-m-d H:i:s'),
            'status' => 'scheduled',
            'priority' => 'high',
        ]);

        $response->assertRedirect(route('admin.maintenances.index'));
        $this->assertDatabaseHas('maintenances', [
            'id' => $maintenance->id,
            'title' => 'Updated title',
            'priority' => 'high',
        ]);
    }

    public function test_update_to_in_progress_transitions_asset_to_maintenance(): void
    {
        $admin = $this->createAdmin();
        $asset = Asset::factory()->create(['status' => 'available']);
        $maintenance = Maintenance::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'scheduled',
        ]);

        $this->actingAs($admin)->put(route('admin.maintenances.update', $maintenance), [
            'asset_id' => $asset->id,
            'title' => $maintenance->title,
            'type' => $maintenance->type,
            'maintenance_date' => $maintenance->maintenance_date->format('Y-m-d H:i:s'),
            'status' => 'in_progress',
            'priority' => $maintenance->priority,
        ]);

        $this->assertEquals('maintenance', $asset->fresh()->status);
    }

    public function test_update_to_completed_returns_asset_to_available(): void
    {
        $admin = $this->createAdmin();
        $asset = Asset::factory()->create(['status' => 'maintenance']);
        $maintenanceDate = now()->subDay();
        $maintenance = Maintenance::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'in_progress',
            'maintenance_date' => $maintenanceDate,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.maintenances.update', $maintenance), [
            'asset_id' => $asset->id,
            'title' => $maintenance->title,
            'type' => $maintenance->type,
            'maintenance_date' => $maintenanceDate->format('Y-m-d H:i:s'),
            'completion_date' => now()->format('Y-m-d H:i:s'),
            'status' => 'completed',
            'priority' => $maintenance->priority,
        ]);

        $response->assertRedirect(route('admin.maintenances.index'));
        $this->assertEquals('available', $asset->fresh()->status);
    }

    public function test_update_to_completed_keeps_maintenance_if_other_active_maintenance_exists(): void
    {
        $admin = $this->createAdmin();
        $asset = Asset::factory()->create(['status' => 'maintenance']);
        $maintenanceDate = now()->subDay();

        $maintenance1 = Maintenance::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'in_progress',
            'maintenance_date' => $maintenanceDate,
        ]);
        Maintenance::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.maintenances.update', $maintenance1), [
            'asset_id' => $asset->id,
            'title' => $maintenance1->title,
            'type' => $maintenance1->type,
            'maintenance_date' => $maintenanceDate->format('Y-m-d H:i:s'),
            'completion_date' => now()->format('Y-m-d H:i:s'),
            'status' => 'completed',
            'priority' => $maintenance1->priority,
        ]);

        $response->assertRedirect(route('admin.maintenances.index'));
        $this->assertEquals('maintenance', $asset->fresh()->status);
    }

    // --- VIEW ---

    public function test_admin_can_view_create_page(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.maintenances.create'));
        $response->assertOk();
        $response->assertViewHasAll(['assets', 'vendors']);
    }

    public function test_admin_can_view_show_page(): void
    {
        $admin = $this->createAdmin();
        $maintenance = Maintenance::factory()->create();

        $response = $this->actingAs($admin)->get(route('admin.maintenances.show', $maintenance));
        $response->assertOk();
        $response->assertViewHas('maintenance');
    }

    public function test_admin_can_view_edit_page(): void
    {
        $admin = $this->createAdmin();
        $maintenance = Maintenance::factory()->create();

        $response = $this->actingAs($admin)->get(route('admin.maintenances.edit', $maintenance));
        $response->assertOk();
        $response->assertViewHasAll(['maintenance', 'assets', 'vendors']);
    }

    // --- DELETE ---

    public function test_admin_cannot_delete_maintenance(): void
    {
        $admin = $this->createAdmin();
        $maintenance = Maintenance::factory()->create();

        $response = $this->actingAs($admin)->delete(route('admin.maintenances.destroy', $maintenance));
        $response->assertForbidden();
    }

    public function test_super_admin_can_delete_maintenance(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $maintenance = Maintenance::factory()->create();

        $response = $this->actingAs($superAdmin)->delete(route('admin.maintenances.destroy', $maintenance));
        $response->assertRedirect(route('admin.maintenances.index'));
        $this->assertSoftDeleted($maintenance);
    }

    // --- VALIDATION ---

    public function test_store_validation_requires_asset_id(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('admin.maintenances.store'), [
            'title' => 'Test',
            'type' => 'preventive',
            'maintenance_date' => now(),
            'status' => 'scheduled',
            'priority' => 'medium',
        ]);

        $response->assertSessionHasErrors(['asset_id']);
    }

    public function test_store_validation_requires_title(): void
    {
        $admin = $this->createAdmin();
        $asset = Asset::factory()->create();

        $response = $this->actingAs($admin)->post(route('admin.maintenances.store'), [
            'asset_id' => $asset->id,
            'type' => 'preventive',
            'maintenance_date' => now(),
            'status' => 'scheduled',
            'priority' => 'medium',
        ]);

        $response->assertSessionHasErrors(['title']);
    }

    public function test_store_validation_fails_invalid_type(): void
    {
        $admin = $this->createAdmin();
        $asset = Asset::factory()->create();

        $response = $this->actingAs($admin)->post(route('admin.maintenances.store'), [
            'asset_id' => $asset->id,
            'title' => 'Test',
            'type' => 'invalid_type',
            'maintenance_date' => now(),
            'status' => 'scheduled',
            'priority' => 'medium',
        ]);

        $response->assertSessionHasErrors(['type']);
    }

    public function test_store_validation_fails_invalid_status(): void
    {
        $admin = $this->createAdmin();
        $asset = Asset::factory()->create();

        $response = $this->actingAs($admin)->post(route('admin.maintenances.store'), [
            'asset_id' => $asset->id,
            'title' => 'Test',
            'type' => 'preventive',
            'maintenance_date' => now(),
            'status' => 'invalid_status',
            'priority' => 'medium',
        ]);

        $response->assertSessionHasErrors(['status']);
    }

    // --- SEARCH & FILTER ---

    public function test_maintenances_index_can_be_filtered_by_type(): void
    {
        $admin = $this->createAdmin();

        Maintenance::factory()->create(['type' => 'preventive', 'title' => 'Preventive Check']);
        Maintenance::factory()->create(['type' => 'corrective', 'title' => 'Corrective Fix']);

        $response = $this->actingAs($admin)->get(route('admin.maintenances.index', ['type' => 'preventive']));
        $response->assertOk();
        $response->assertSee('Preventive Check');
        $response->assertDontSee('Corrective Fix');
    }

    public function test_maintenances_index_can_be_filtered_by_status(): void
    {
        $admin = $this->createAdmin();

        Maintenance::factory()->create(['status' => 'completed', 'title' => 'Completed Task']);
        Maintenance::factory()->create(['status' => 'scheduled', 'title' => 'Scheduled Task']);

        $response = $this->actingAs($admin)->get(route('admin.maintenances.index', ['status' => 'completed']));
        $response->assertOk();
        $response->assertSee('Completed Task');
        $response->assertDontSee('Scheduled Task');
    }

    public function test_maintenances_index_can_be_filtered_by_priority(): void
    {
        $admin = $this->createAdmin();

        Maintenance::factory()->create(['priority' => 'critical', 'title' => 'Critical Task']);
        Maintenance::factory()->create(['priority' => 'low', 'title' => 'Low Task']);

        $response = $this->actingAs($admin)->get(route('admin.maintenances.index', ['priority' => 'critical']));
        $response->assertOk();
        $response->assertSee('Critical Task');
        $response->assertDontSee('Low Task');
    }

    public function test_maintenances_index_can_be_searched_by_title(): void
    {
        $admin = $this->createAdmin();

        Maintenance::factory()->create(['title' => 'Server Maintenance']);
        Maintenance::factory()->create(['title' => 'Network Upgrade']);

        $response = $this->actingAs($admin)->get(route('admin.maintenances.index', ['search' => 'Server']));
        $response->assertOk();
        $response->assertSee('Server Maintenance');
        $response->assertDontSee('Network Upgrade');
    }

    // --- MODEL RELATIONS ---

    public function test_maintenance_belongs_to_asset(): void
    {
        $asset = Asset::factory()->create();
        $maintenance = Maintenance::factory()->create(['asset_id' => $asset->id]);

        $this->assertInstanceOf(Asset::class, $maintenance->asset);
        $this->assertEquals($asset->id, $maintenance->asset->id);
    }

    public function test_maintenance_belongs_to_vendor(): void
    {
        $vendor = Vendor::factory()->create();
        $maintenance = Maintenance::factory()->create(['vendor_id' => $vendor->id]);

        $this->assertInstanceOf(Vendor::class, $maintenance->vendor);
        $this->assertEquals($vendor->id, $maintenance->vendor->id);
    }

    public function test_maintenance_vendor_can_be_null(): void
    {
        $maintenance = Maintenance::factory()->create(['vendor_id' => null]);

        $this->assertNull($maintenance->vendor);
    }

    public function test_asset_has_many_maintenances(): void
    {
        $asset = Asset::factory()->create();
        Maintenance::factory()->count(3)->create(['asset_id' => $asset->id]);

        $this->assertCount(3, $asset->maintenances);
    }

    // --- CASTS ---

    public function test_maintenance_date_is_carbon_instance(): void
    {
        $maintenance = Maintenance::factory()->create();

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $maintenance->maintenance_date);
    }

    // --- FACTORY ---

    public function test_factory_creates_valid_maintenance(): void
    {
        $maintenance = Maintenance::factory()->create();

        $this->assertNotNull($maintenance->asset_id);
        $this->assertNotNull($maintenance->title);
        $this->assertNotNull($maintenance->type);
        $this->assertNotNull($maintenance->status);
        $this->assertNotNull($maintenance->priority);
        $this->assertNotNull($maintenance->maintenance_date);
    }
}
