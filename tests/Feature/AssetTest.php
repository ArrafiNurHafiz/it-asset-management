<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Department;
use App\Models\Location;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AssetStatusManager;
use App\Services\AssetTagGenerator;
use App\Services\DepreciationCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
        Storage::fake('public');
    }

    // --- ACCESS CONTROL ---

    public function test_guest_cannot_access_assets(): void
    {
        $response = $this->get(route('admin.assets.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_cannot_access_assets(): void
    {
        $user = User::factory()->create();
        $user->assignRole('employee');

        $response = $this->actingAs($user)->get(route('admin.assets.index'));
        $response->assertForbidden();
    }

    public function test_manager_cannot_access_assets(): void
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        $response = $this->actingAs($user)->get(route('admin.assets.index'));
        $response->assertForbidden();
    }

    public function test_admin_can_view_assets(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        Asset::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.assets.index'));
        $response->assertOk();
        $response->assertViewHas('assets');
    }

    public function test_super_admin_can_view_assets(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Asset::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('admin.assets.index'));
        $response->assertOk();
    }

    // --- CREATE ---

    public function test_admin_can_create_asset(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $category = Category::factory()->create();
        $location = Location::factory()->create();
        $department = Department::factory()->create();
        $vendor = Vendor::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.assets.store'), [
            'name' => 'Dell Latitude 5430',
            'model' => 'Latitude 5430',
            'serial_number' => 'SN-12345',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'department_id' => $department->id,
            'vendor_id' => $vendor->id,
            'purchase_date' => '2024-01-15',
            'purchase_price' => '15000000',
            'warranty_expiry' => '2026-01-15',
            'status' => 'available',
            'description' => 'Laptop for development team',
            'specifications' => '{"ram": "16GB", "storage": "512GB SSD"}',
            'notes' => 'Brand new unit',
        ]);

        $response->assertRedirect(route('admin.assets.index'));
        $this->assertDatabaseHas('assets', [
            'name' => 'Dell Latitude 5430',
            'serial_number' => 'SN-12345',
            'status' => 'available',
        ]);
    }

    public function test_asset_tag_is_auto_generated(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        Asset::factory()->create(['asset_tag' => 'AST-00001']);
        Asset::factory()->create(['asset_tag' => 'AST-00002']);

        $generator = app(AssetTagGenerator::class);
        $tag = $generator->generate();

        $this->assertEquals('AST-00003', $tag);
    }

    public function test_asset_tag_starts_from_00001(): void
    {
        $generator = app(AssetTagGenerator::class);
        $tag = $generator->generate();

        $this->assertEquals('AST-00001', $tag);
    }

    public function test_asset_validation_fails_on_missing_name(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->post(route('admin.assets.store'), []);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_asset_create_page_has_relation_data(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Category::factory()->count(2)->create();
        Location::factory()->count(2)->create();
        Department::factory()->count(2)->create();
        Vendor::factory()->count(2)->create();

        $response = $this->actingAs($user)->get(route('admin.assets.create'));
        $response->assertOk();
        $response->assertViewHasAll(['categories', 'locations', 'departments', 'vendors']);
    }

    // --- UPDATE ---

    public function test_admin_can_update_asset(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $asset = Asset::factory()->create();

        $response = $this->actingAs($user)->put(route('admin.assets.update', $asset), [
            'name' => 'Updated Laptop',
            'model' => $asset->model,
            'status' => $asset->status,
        ]);

        $response->assertRedirect(route('admin.assets.index'));
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'Updated Laptop',
        ]);
    }

    public function test_admin_can_view_edit_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $asset = Asset::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.assets.edit', $asset));
        $response->assertOk();
        $response->assertViewHas('asset');
    }

    public function test_admin_can_view_show_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $asset = Asset::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.assets.show', $asset));
        $response->assertOk();
        $response->assertViewHas('asset');
    }

    // --- DELETE ---

    public function test_admin_cannot_delete_asset(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $asset = Asset::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.assets.destroy', $asset));
        $response->assertForbidden();
    }

    public function test_super_admin_can_delete_asset(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $asset = Asset::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.assets.destroy', $asset));
        $response->assertRedirect(route('admin.assets.index'));
        $this->assertSoftDeleted($asset);
    }

    // --- SEARCH & FILTER ---

    public function test_assets_index_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Asset::factory()->create(['status' => 'available', 'name' => 'Asset A']);
        Asset::factory()->create(['status' => 'maintenance', 'name' => 'Asset B']);

        $response = $this->actingAs($user)->get(route('admin.assets.index', ['status' => 'available']));
        $response->assertOk();
        $response->assertSee('Asset A');
        $response->assertDontSee('Asset B');
    }

    public function test_assets_index_can_be_searched(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        Asset::factory()->create(['name' => 'Dell Laptop', 'asset_tag' => 'AST-00001']);
        Asset::factory()->create(['name' => 'HP Monitor', 'asset_tag' => 'AST-00002']);

        $response = $this->actingAs($user)->get(route('admin.assets.index', ['search' => 'Dell']));
        $response->assertOk();
        $response->assertSee('Dell Laptop');
        $response->assertDontSee('HP Monitor');
    }

    public function test_assets_index_can_be_filtered_by_category(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $cat1 = Category::factory()->create(['name' => 'Laptop']);
        $cat2 = Category::factory()->create(['name' => 'Monitor']);

        Asset::factory()->create(['category_id' => $cat1->id, 'name' => 'ThinkPad']);
        Asset::factory()->create(['category_id' => $cat2->id, 'name' => 'Dell Monitor']);

        $response = $this->actingAs($user)->get(route('admin.assets.index', ['category_id' => $cat1->id]));
        $response->assertOk();
        $response->assertSee('ThinkPad');
        $response->assertDontSee('Dell Monitor');
    }

    // --- PHOTO UPLOAD ---

    public function test_photo_can_be_uploaded_during_asset_creation(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $file = UploadedFile::fake()->image('laptop.jpg', 200, 200);

        $response = $this->actingAs($user)->post(route('admin.assets.store'), [
            'name' => 'MacBook Pro',
            'photo' => $file,
        ]);

        $response->assertRedirect(route('admin.assets.index'));

        $asset = Asset::where('name', 'MacBook Pro')->first();
        $this->assertNotNull($asset);
        $this->assertNotNull($asset->photo);
        Storage::disk('public')->assertExists($asset->photo);
    }

    public function test_photo_can_be_updated(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $oldFile = UploadedFile::fake()->image('old.jpg', 200, 200);
        $asset = Asset::factory()->create();

        $response = $this->actingAs($user)->put(route('admin.assets.update', $asset), [
            'name' => $asset->name,
            'photo' => $oldFile,
        ]);

        $response->assertRedirect(route('admin.assets.index'));

        $asset->refresh();
        $this->assertNotNull($asset->photo);
        Storage::disk('public')->assertExists($asset->photo);
    }

    // --- QR CODE ---

    public function test_qr_code_is_generated_on_asset_creation(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->post(route('admin.assets.store'), [
            'name' => 'Asset With QR',
        ]);

        $response->assertRedirect(route('admin.assets.index'));

        $asset = Asset::where('name', 'Asset With QR')->first();
        $this->assertNotNull($asset);
        $this->assertNotNull($asset->qr_code);
        $this->assertStringContainsString('.svg', $asset->qr_code);
        Storage::disk('public')->assertExists($asset->qr_code);
    }

    public function test_qr_download_route_works(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $asset = Asset::factory()->create();
        $asset->qr_code = 'assets/qrcodes/test.svg';
        $asset->save();

        Storage::disk('public')->put($asset->qr_code, '<svg></svg>');

        $response = $this->actingAs($user)->get(route('admin.assets.qr', $asset));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/svg+xml');
    }

    // --- STATUS TRANSITIONS ---

    public function test_available_asset_can_be_assigned(): void
    {
        $asset = Asset::factory()->create(['status' => 'available']);
        $manager = app(AssetStatusManager::class);

        $this->assertTrue($manager->canBeAssigned($asset));
    }

    public function test_non_available_asset_cannot_be_assigned(): void
    {
        $asset = Asset::factory()->create(['status' => 'maintenance']);
        $manager = app(AssetStatusManager::class);

        $this->assertFalse($manager->canBeAssigned($asset));
    }

    public function test_status_transition_works(): void
    {
        $asset = Asset::factory()->create(['status' => 'available']);
        $manager = app(AssetStatusManager::class);

        $manager->transition($asset, 'maintenance');

        $this->assertEquals('maintenance', $asset->fresh()->status);
    }

    // --- DEPRECIATION ---

    public function test_straight_line_depreciation_calculates_correctly(): void
    {
        $asset = Asset::factory()->create([
            'purchase_price' => 10000000,
            'purchase_date' => '2024-01-01',
        ]);

        $calculator = app(DepreciationCalculator::class);
        $depreciation = $calculator->calculateStraightLine($asset, 5);

        $this->assertEquals(2000000, $depreciation);
    }

    public function test_current_value_calculates_correctly(): void
    {
        $asset = Asset::factory()->create([
            'purchase_price' => 12000000,
            'purchase_date' => now()->subYears(2)->format('Y-m-d'),
        ]);

        $calculator = app(DepreciationCalculator::class);
        $currentValue = $calculator->getCurrentValue($asset, 5);

        $expectedAnnual = 12000000 / 5;
        $expectedValue = 12000000 - ($expectedAnnual * 2);
        $this->assertEqualsWithDelta($expectedValue, $currentValue, 0.01);
    }

    // --- WIZARD TESTS ---

    public function test_asset_has_category_relation(): void
    {
        $category = Category::factory()->create();
        $asset = Asset::factory()->create(['category_id' => $category->id]);

        $this->assertInstanceOf(Category::class, $asset->category);
        $this->assertEquals($category->id, $asset->category->id);
    }

    public function test_asset_has_vendor_relation(): void
    {
        $vendor = Vendor::factory()->create();
        $asset = Asset::factory()->create(['vendor_id' => $vendor->id]);

        $this->assertInstanceOf(Vendor::class, $asset->vendor);
    }

    public function test_asset_has_location_relation(): void
    {
        $location = Location::factory()->create();
        $asset = Asset::factory()->create(['location_id' => $location->id]);

        $this->assertInstanceOf(Location::class, $asset->location);
    }

    public function test_asset_has_department_relation(): void
    {
        $department = Department::factory()->create();
        $asset = Asset::factory()->create(['department_id' => $department->id]);

        $this->assertInstanceOf(Department::class, $asset->department);
    }

    public function test_factory_creates_valid_asset(): void
    {
        $asset = Asset::factory()->create();

        $this->assertNotNull($asset->asset_tag);
        $this->assertNotNull($asset->name);
        $this->assertNotNull($asset->status);
    }
}
