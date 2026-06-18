<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\User;
use App\Services\AssetStatusManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentTest extends TestCase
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

    // --- ACCESS CONTROL ---

    public function test_guest_cannot_access_assignments(): void
    {
        $response = $this->get(route('admin.assignments.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_cannot_access_assignments(): void
    {
        $user = $this->createEmployee();

        $response = $this->actingAs($user)->get(route('admin.assignments.index'));
        $response->assertForbidden();
    }

    public function test_manager_cannot_access_assignments(): void
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        $response = $this->actingAs($user)->get(route('admin.assignments.index'));
        $response->assertForbidden();
    }

    public function test_admin_can_view_assignments(): void
    {
        $admin = $this->createAdmin();

        $asset = Asset::factory()->create(['status' => 'assigned']);
        $employee = $this->createEmployee();
        AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.index'));
        $response->assertOk();
        $response->assertViewHas('assignments');
    }

    public function test_super_admin_can_view_assignments(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.assignments.index'));
        $response->assertOk();
    }

    // --- CREATE ---

    public function test_admin_can_create_assignment(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'available']);

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'expected_return_at' => now()->addDays(7)->format('Y-m-d'),
            'condition_on_assign' => 'Good condition',
            'notes' => 'For project work',
        ]);

        $response->assertRedirect(route('admin.assignments.index'));
        $this->assertDatabaseHas('asset_assignments', [
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
            'condition_on_assign' => 'Good condition',
        ]);
        $this->assertEquals('assigned', $asset->fresh()->status);
    }

    public function test_asset_status_becomes_assigned_on_assign(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'available']);

        $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
        ]);

        $this->assertEquals('assigned', $asset->fresh()->status);
    }

    public function test_cannot_assign_non_available_asset(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'maintenance']);

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
        ]);

        $response->assertSessionHasErrors(['asset_id']);
        $this->assertDatabaseMissing('asset_assignments', [
            'asset_id' => $asset->id,
        ]);
    }

    public function test_cannot_assign_already_assigned_asset(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'assigned']);

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
        ]);

        $response->assertSessionHasErrors(['asset_id']);
    }

    // --- RETURN ---

    public function test_admin_can_return_asset(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'assigned']);
        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
            'returned_at' => null,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.assignments.return', $assignment), [
            'condition_on_return' => 'Minor scratches',
        ]);

        $response->assertRedirect(route('admin.assignments.index'));
        $this->assertNotNull($assignment->fresh()->returned_at);
        $this->assertEquals('available', $asset->fresh()->status);
    }

    public function test_asset_status_returns_to_available_on_return(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'assigned']);
        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
            'returned_at' => null,
        ]);

        $this->actingAs($admin)->put(route('admin.assignments.return', $assignment));

        $this->assertEquals('available', $asset->fresh()->status);
    }

    public function test_cannot_return_already_returned_asset(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'available']);
        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
            'returned_at' => now(),
        ]);

        $response = $this->actingAs($admin)->put(route('admin.assignments.return', $assignment));
        $response->assertSessionHasErrors();
    }

    // --- VALIDATION ---

    public function test_assign_validation_requires_asset_id(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'user_id' => $employee->id,
        ]);

        $response->assertSessionHasErrors(['asset_id']);
    }

    public function test_assign_validation_requires_user_id(): void
    {
        $admin = $this->createAdmin();
        $asset = Asset::factory()->create(['status' => 'available']);

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'asset_id' => $asset->id,
        ]);

        $response->assertSessionHasErrors(['user_id']);
    }

    public function test_assign_validation_fails_invalid_asset(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'asset_id' => 9999,
            'user_id' => $employee->id,
        ]);

        $response->assertSessionHasErrors(['asset_id']);
    }

    public function test_assign_validation_fails_invalid_user(): void
    {
        $admin = $this->createAdmin();
        $asset = Asset::factory()->create(['status' => 'available']);

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'asset_id' => $asset->id,
            'user_id' => 9999,
        ]);

        $response->assertSessionHasErrors(['user_id']);
    }

    // --- POLICY ---

    public function test_admin_cannot_delete_assignment(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'assigned']);
        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.assignments.destroy', $assignment));
        $response->assertForbidden();
    }

    public function test_super_admin_can_delete_assignment(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'assigned']);
        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);

        $response = $this->actingAs($superAdmin)->delete(route('admin.assignments.destroy', $assignment));
        $response->assertRedirect(route('admin.assignments.index'));
        $this->assertSoftDeleted($assignment);
    }

    public function test_admin_can_view_create_page(): void
    {
        $admin = $this->createAdmin();

        $asset = Asset::factory()->create(['status' => 'available']);

        $response = $this->actingAs($admin)->get(route('admin.assignments.create'));
        $response->assertOk();
        $response->assertViewHasAll(['assets', 'users']);
    }

    public function test_admin_can_view_show_page(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'assigned']);
        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.show', $assignment));
        $response->assertOk();
        $response->assertViewHas('assignment');
    }

    public function test_admin_can_edit_assignment(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'assigned']);
        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.edit', $assignment));
        $response->assertOk();
        $response->assertViewHas('assignment');
    }

    public function test_admin_can_update_assignment(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $employee2 = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'assigned']);
        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.assignments.update', $assignment), [
            'asset_id' => $asset->id,
            'user_id' => $employee2->id,
            'notes' => 'Updated notes',
        ]);

        $response->assertRedirect(route('admin.assignments.index'));
        $this->assertDatabaseHas('asset_assignments', [
            'id' => $assignment->id,
            'user_id' => $employee2->id,
            'notes' => 'Updated notes',
        ]);
    }

    // --- SEARCH & FILTER ---

    public function test_assignments_index_can_be_filtered_by_status(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();

        $asset1 = Asset::factory()->create(['status' => 'assigned', 'name' => 'Asset Active']);
        $asset2 = Asset::factory()->create(['status' => 'available', 'name' => 'Asset Returned']);

        AssetAssignment::factory()->create([
            'asset_id' => $asset1->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
            'returned_at' => null,
        ]);
        AssetAssignment::factory()->create([
            'asset_id' => $asset2->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
            'returned_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.index', ['status' => 'active']));
        $response->assertOk();
        $response->assertSee('Asset Active');
    }

    public function test_assignments_index_can_be_searched(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $employee2 = User::factory()->create(['name' => 'Searchable User']);
        $employee2->assignRole('employee');

        $asset = Asset::factory()->create(['name' => 'Searchable Asset', 'asset_tag' => 'AST-SRC']);

        AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);
        AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee2->id,
            'assigned_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.index', ['search' => 'Searchable']));
        $response->assertOk();
        $response->assertSee('Searchable User');
    }

    // --- MODEL SCOPES ---

    public function test_active_scope_only_returns_active_assignments(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset1 = Asset::factory()->create(['status' => 'assigned']);
        $asset2 = Asset::factory()->create(['status' => 'available']);

        $activeAssignment = AssetAssignment::factory()->create([
            'asset_id' => $asset1->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
            'returned_at' => null,
        ]);
        $returnedAssignment = AssetAssignment::factory()->create([
            'asset_id' => $asset2->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
            'returned_at' => now(),
        ]);

        $activeAssignments = AssetAssignment::active()->get();

        $this->assertTrue($activeAssignments->contains($activeAssignment));
        $this->assertFalse($activeAssignments->contains($returnedAssignment));
    }

    // --- RELATIONS ---

    public function test_assignment_belongs_to_asset(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'assigned']);
        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);

        $this->assertInstanceOf(Asset::class, $assignment->asset);
        $this->assertEquals($asset->id, $assignment->asset->id);
    }

    public function test_assignment_belongs_to_assigned_user(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'assigned']);
        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);

        $this->assertInstanceOf(User::class, $assignment->assignedUser);
        $this->assertEquals($employee->id, $assignment->assignedUser->id);
    }

    public function test_assignment_belongs_to_assigned_by(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'assigned']);
        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);

        $this->assertInstanceOf(User::class, $assignment->assignedBy);
        $this->assertEquals($admin->id, $assignment->assignedBy->id);
    }

    public function test_factory_creates_valid_assignment(): void
    {
        $assignment = AssetAssignment::factory()->create();

        $this->assertNotNull($assignment->asset_id);
        $this->assertNotNull($assignment->user_id);
        $this->assertNotNull($assignment->assigned_by);
    }

    public function test_create_page_only_shows_available_assets(): void
    {
        $admin = $this->createAdmin();

        $availableAsset = Asset::factory()->create(['status' => 'available', 'name' => 'Available Asset']);
        $assignedAsset = Asset::factory()->create(['status' => 'assigned', 'name' => 'Assigned Asset']);
        $maintenanceAsset = Asset::factory()->create(['status' => 'maintenance', 'name' => 'Maintenance Asset']);

        $response = $this->actingAs($admin)->get(route('admin.assignments.create'));
        $response->assertOk();
        $response->assertSee('Available Asset');
        $response->assertDontSee('Assigned Asset');
        $response->assertDontSee('Maintenance Asset');
    }
}
