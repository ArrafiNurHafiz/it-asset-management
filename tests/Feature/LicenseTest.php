<?php

namespace Tests\Feature;

use App\Models\SoftwareLicense;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Category;
use App\Models\LicenseAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseTest extends TestCase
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

    public function test_guest_cannot_access_licenses(): void
    {
        $response = $this->get(route('admin.licenses.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_cannot_access_licenses(): void
    {
        $user = $this->createEmployee();

        $response = $this->actingAs($user)->get(route('admin.licenses.index'));
        $response->assertForbidden();
    }

    public function test_manager_cannot_access_licenses(): void
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        $response = $this->actingAs($user)->get(route('admin.licenses.index'));
        $response->assertForbidden();
    }

    public function test_admin_can_view_licenses(): void
    {
        $user = $this->createAdmin();

        SoftwareLicense::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.licenses.index'));
        $response->assertOk();
        $response->assertViewHas('licenses');
    }

    public function test_super_admin_can_view_licenses(): void
    {
        $user = $this->createSuperAdmin();

        SoftwareLicense::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.licenses.index'));
        $response->assertOk();
    }

    // --- CREATE ---

    public function test_admin_can_create_license(): void
    {
        $user = $this->createAdmin();
        $vendor = Vendor::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.licenses.store'), [
            'name' => 'Microsoft Office 365',
            'product_key' => 'XXXXX-XXXXX-XXXXX-XXXXX-XXXXX',
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'seats' => 10,
            'purchase_date' => '2024-01-15',
            'expiry_date' => '2025-01-15',
            'license_type' => 'subscription',
            'cost' => '5000000.00',
            'status' => 'active',
            'notes' => 'Annual subscription',
        ]);

        $response->assertRedirect(route('admin.licenses.index'));
        $this->assertDatabaseHas('software_licenses', [
            'name' => 'Microsoft Office 365',
            'seats' => 10,
            'used_seats' => 0,
            'license_type' => 'subscription',
            'status' => 'active',
        ]);
    }

    public function test_license_validation_fails_on_missing_name(): void
    {
        $user = $this->createAdmin();

        $response = $this->actingAs($user)->post(route('admin.licenses.store'), []);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_license_create_page_has_relation_data(): void
    {
        $user = $this->createSuperAdmin();

        Vendor::factory()->count(2)->create();
        Category::factory()->count(2)->create();

        $response = $this->actingAs($user)->get(route('admin.licenses.create'));
        $response->assertOk();
        $response->assertViewHasAll(['vendors', 'categories']);
    }

    // --- UPDATE ---

    public function test_admin_can_update_license(): void
    {
        $user = $this->createAdmin();
        $license = SoftwareLicense::factory()->create();

        $response = $this->actingAs($user)->put(route('admin.licenses.update', $license), [
            'name' => 'Updated License',
            'seats' => $license->seats,
            'license_type' => $license->license_type,
            'status' => $license->status,
        ]);

        $response->assertRedirect(route('admin.licenses.index'));
        $this->assertDatabaseHas('software_licenses', [
            'id' => $license->id,
            'name' => 'Updated License',
        ]);
    }

    public function test_admin_can_view_edit_page(): void
    {
        $user = $this->createSuperAdmin();
        $license = SoftwareLicense::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.licenses.edit', $license));
        $response->assertOk();
        $response->assertViewHas('license');
    }

    public function test_admin_can_view_show_page(): void
    {
        $user = $this->createSuperAdmin();
        $license = SoftwareLicense::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.licenses.show', $license));
        $response->assertOk();
        $response->assertViewHas('license');
    }

    // --- DELETE ---

    public function test_admin_cannot_delete_license(): void
    {
        $user = $this->createAdmin();
        $license = SoftwareLicense::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.licenses.destroy', $license));
        $response->assertForbidden();
    }

    public function test_super_admin_can_delete_license(): void
    {
        $user = $this->createSuperAdmin();
        $license = SoftwareLicense::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.licenses.destroy', $license));
        $response->assertRedirect(route('admin.licenses.index'));
        $this->assertSoftDeleted($license);
    }

    // --- SEARCH & FILTER ---

    public function test_licenses_index_can_be_filtered_by_status(): void
    {
        $user = $this->createSuperAdmin();

        SoftwareLicense::factory()->create(['status' => 'active', 'name' => 'License A']);
        SoftwareLicense::factory()->create(['status' => 'expired', 'name' => 'License B']);

        $response = $this->actingAs($user)->get(route('admin.licenses.index', ['status' => 'active']));
        $response->assertOk();
        $response->assertSee('License A');
        $response->assertDontSee('License B');
    }

    public function test_licenses_index_can_be_filtered_by_license_type(): void
    {
        $user = $this->createSuperAdmin();

        SoftwareLicense::factory()->create(['license_type' => 'perpetual', 'name' => 'Perpetual License']);
        SoftwareLicense::factory()->create(['license_type' => 'subscription', 'name' => 'Subscription License']);

        $response = $this->actingAs($user)->get(route('admin.licenses.index', ['license_type' => 'perpetual']));
        $response->assertOk();
        $response->assertSee('Perpetual License');
        $response->assertDontSee('Subscription License');
    }

    public function test_licenses_index_can_be_searched(): void
    {
        $user = $this->createSuperAdmin();

        SoftwareLicense::factory()->create(['name' => 'Microsoft Office']);
        SoftwareLicense::factory()->create(['name' => 'Adobe Photoshop']);

        $response = $this->actingAs($user)->get(route('admin.licenses.index', ['search' => 'Microsoft']));
        $response->assertOk();
        $response->assertSee('Microsoft Office');
        $response->assertDontSee('Adobe Photoshop');
    }

    // --- SEAT MANAGEMENT ---

    public function test_used_seats_increments_on_assign(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $license = SoftwareLicense::factory()->create(['seats' => 5, 'used_seats' => 0]);

        $this->actingAs($admin)->post(route('admin.licenses.assign', $license), [
            'user_id' => $employee->id,
        ]);

        $this->assertEquals(1, $license->fresh()->used_seats);
    }

    public function test_cannot_assign_when_no_seats_available(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $license = SoftwareLicense::factory()->create(['seats' => 2, 'used_seats' => 2]);

        $response = $this->actingAs($admin)->post(route('admin.licenses.assign', $license), [
            'user_id' => $employee->id,
        ]);

        $response->assertSessionHasErrors(['user_id']);
        $this->assertEquals(2, $license->fresh()->used_seats);
    }

    public function test_used_seats_decrements_on_revoke(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $license = SoftwareLicense::factory()->create(['seats' => 5, 'used_seats' => 3]);
        $assignment = LicenseAssignment::factory()->create([
            'software_license_id' => $license->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);

        $this->actingAs($admin)->delete(route('admin.licenses.revoke', [$license, $assignment]));

        $this->assertEquals(2, $license->fresh()->used_seats);
        $this->assertDatabaseMissing('license_assignments', ['id' => $assignment->id]);
    }

    public function test_license_show_page_shows_assigned_users(): void
    {
        $admin = $this->createSuperAdmin();
        $employee = $this->createEmployee();
        $license = SoftwareLicense::factory()->create();
        $assignment = LicenseAssignment::factory()->create([
            'software_license_id' => $license->id,
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.licenses.show', $license));
        $response->assertOk();
        $response->assertSee($employee->name);
    }

    // --- RELATIONS ---

    public function test_license_has_vendor_relation(): void
    {
        $vendor = Vendor::factory()->create();
        $license = SoftwareLicense::factory()->create(['vendor_id' => $vendor->id]);

        $this->assertInstanceOf(Vendor::class, $license->vendor);
        $this->assertEquals($vendor->id, $license->vendor->id);
    }

    public function test_license_has_category_relation(): void
    {
        $category = Category::factory()->create();
        $license = SoftwareLicense::factory()->create(['category_id' => $category->id]);

        $this->assertInstanceOf(Category::class, $license->category);
        $this->assertEquals($category->id, $license->category->id);
    }

    public function test_license_has_many_assignments(): void
    {
        $license = SoftwareLicense::factory()->create();
        $assignment1 = LicenseAssignment::factory()->create(['software_license_id' => $license->id]);
        $assignment2 = LicenseAssignment::factory()->create(['software_license_id' => $license->id]);

        $this->assertCount(2, $license->licenseAssignments);
        $this->assertTrue($license->licenseAssignments->contains($assignment1));
        $this->assertTrue($license->licenseAssignments->contains($assignment2));
    }

    public function test_assignment_belongs_to_license(): void
    {
        $license = SoftwareLicense::factory()->create();
        $assignment = LicenseAssignment::factory()->create(['software_license_id' => $license->id]);

        $this->assertInstanceOf(SoftwareLicense::class, $assignment->softwareLicense);
        $this->assertEquals($license->id, $assignment->softwareLicense->id);
    }

    public function test_assignment_belongs_to_user(): void
    {
        $user = $this->createEmployee();
        $assignment = LicenseAssignment::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $assignment->user);
        $this->assertEquals($user->id, $assignment->user->id);
    }

    public function test_assignment_belongs_to_assigned_by(): void
    {
        $admin = $this->createAdmin();
        $assignment = LicenseAssignment::factory()->create(['assigned_by' => $admin->id]);

        $this->assertInstanceOf(User::class, $assignment->assignedBy);
        $this->assertEquals($admin->id, $assignment->assignedBy->id);
    }

    // --- FACTORY ---

    public function test_factory_creates_valid_license(): void
    {
        $license = SoftwareLicense::factory()->create();

        $this->assertNotNull($license->name);
        $this->assertNotNull($license->seats);
        $this->assertNotNull($license->used_seats);
        $this->assertNotNull($license->license_type);
        $this->assertNotNull($license->status);
    }

    public function test_license_defaults_are_correct(): void
    {
        $license = SoftwareLicense::factory()->create([
            'seats' => 1,
            'used_seats' => 0,
            'license_type' => 'perpetual',
            'status' => 'active',
        ]);

        $this->assertEquals(1, $license->seats);
        $this->assertEquals(0, $license->used_seats);
        $this->assertEquals('perpetual', $license->license_type);
        $this->assertEquals('active', $license->status);
    }

    // --- POLICY DELETE ---

    public function test_license_has_soft_delete(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $license = SoftwareLicense::factory()->create();

        $this->actingAs($superAdmin)->delete(route('admin.licenses.destroy', $license));

        $this->assertSoftDeleted($license);
        $this->assertNotNull(SoftwareLicense::withTrashed()->find($license->id));
    }
}
