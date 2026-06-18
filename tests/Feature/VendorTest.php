<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    public function test_guest_cannot_access_vendors(): void
    {
        $response = $this->get(route('admin.vendors.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_cannot_access_vendors(): void
    {
        $user = User::factory()->create();
        $user->assignRole('employee');

        $response = $this->actingAs($user)->get(route('admin.vendors.index'));
        $response->assertForbidden();
    }

    public function test_manager_cannot_access_vendors(): void
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        $response = $this->actingAs($user)->get(route('admin.vendors.index'));
        $response->assertForbidden();
    }

    public function test_admin_can_view_vendors(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        Vendor::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.vendors.index'));
        $response->assertOk();
        $response->assertViewHas('vendors');
    }

    public function test_super_admin_can_view_vendors(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Vendor::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.vendors.index'));
        $response->assertOk();
    }

    public function test_admin_can_create_vendor(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->get(route('admin.vendors.create'));
        $response->assertOk();

        $response = $this->actingAs($user)->post(route('admin.vendors.store'), [
            'name' => 'PT Teknologi Maju',
            'code' => 'VND-001',
            'contact_person' => 'Budi Santoso',
            'email' => 'budi@teknologimaju.com',
            'phone' => '021-12345678',
            'address' => 'Jl. Sudirman No. 1, Jakarta',
            'website' => 'https://teknologimaju.com',
            'notes' => 'Vendor for network equipment',
        ]);

        $response->assertRedirect(route('admin.vendors.index'));
        $this->assertDatabaseHas('vendors', [
            'name' => 'PT Teknologi Maju',
            'code' => 'VND-001',
        ]);
    }

    public function test_vendor_validation_fails_on_missing_required_fields(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->post(route('admin.vendors.store'), []);
        $response->assertSessionHasErrors(['name', 'code']);
    }

    public function test_vendor_code_must_be_unique(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        Vendor::factory()->create(['code' => 'VND-001']);

        $response = $this->actingAs($user)->post(route('admin.vendors.store'), [
            'name' => 'Another Vendor',
            'code' => 'VND-001',
        ]);
        $response->assertSessionHasErrors(['code']);
    }

    public function test_admin_can_update_vendor(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $vendor = Vendor::factory()->create();

        $response = $this->actingAs($user)->put(route('admin.vendors.update', $vendor), [
            'name' => 'Updated Vendor Name',
            'code' => $vendor->code,
            'contact_person' => 'Updated Contact',
            'email' => 'updated@example.com',
        ]);

        $response->assertRedirect(route('admin.vendors.index'));
        $this->assertDatabaseHas('vendors', [
            'id' => $vendor->id,
            'name' => 'Updated Vendor Name',
        ]);
    }

    public function test_update_vendor_code_unique_ignores_self(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $vendor = Vendor::factory()->create(['code' => 'VND-001']);

        $response = $this->actingAs($user)->put(route('admin.vendors.update', $vendor), [
            'name' => 'Updated Vendor Name',
            'code' => 'VND-001',
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_admin_cannot_delete_vendor(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $vendor = Vendor::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.vendors.destroy', $vendor));
        $response->assertForbidden();
    }

    public function test_super_admin_can_delete_vendor(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $vendor = Vendor::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.vendors.destroy', $vendor));
        $response->assertRedirect(route('admin.vendors.index'));
        $this->assertSoftDeleted($vendor);
    }

    public function test_super_admin_can_view_create_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $response = $this->actingAs($user)->get(route('admin.vendors.create'));
        $response->assertOk();
    }

    public function test_super_admin_can_view_edit_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $vendor = Vendor::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.vendors.edit', $vendor));
        $response->assertOk();
        $response->assertViewHas('vendor');
    }

    public function test_vendors_index_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Vendor::factory()->create(['status' => 'active', 'code' => 'VND-001']);
        Vendor::factory()->create(['status' => 'inactive', 'code' => 'VND-002']);

        $response = $this->actingAs($user)->get(route('admin.vendors.index', ['status' => 'active']));
        $response->assertOk();
        $response->assertSee('VND-001');
        $response->assertDontSee('VND-002');
    }

    public function test_vendors_index_can_be_searched(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Vendor::factory()->create(['name' => 'PT Teknologi Maju', 'code' => 'VND-001']);
        Vendor::factory()->create(['name' => 'CV Abadi Jaya', 'code' => 'VND-002']);

        $response = $this->actingAs($user)->get(route('admin.vendors.index', ['search' => 'Teknologi']));
        $response->assertOk();
        $response->assertSee('VND-001');
        $response->assertDontSee('VND-002');
    }
}
