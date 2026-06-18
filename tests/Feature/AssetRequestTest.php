<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetRequest;
use App\Models\Category;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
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

    private function createAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        return $user;
    }

    private function createSuperAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');
        return $user;
    }

    // --- ACCESS CONTROL: Employee Routes ---

    public function test_guest_cannot_access_employee_requests(): void
    {
        $response = $this->get(route('employee.requests.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_can_view_own_requests(): void
    {
        $user = $this->createEmployee();

        AssetRequest::factory()->count(3)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('employee.requests.index'));
        $response->assertOk();
        $response->assertViewHas('requests');
    }

    public function test_manager_cannot_access_employee_requests(): void
    {
        $user = $this->createManager();

        $response = $this->actingAs($user)->get(route('employee.requests.index'));
        $response->assertForbidden();
    }

    public function test_employee_can_see_create_form(): void
    {
        $user = $this->createEmployee();

        $response = $this->actingAs($user)->get(route('employee.requests.create'));
        $response->assertOk();
        $response->assertViewHasAll(['categories', 'assets']);
    }

    // --- EMPLOYEE: CREATE ---

    public function test_employee_can_create_request(): void
    {
        $user = $this->createEmployee();

        $response = $this->actingAs($user)->post(route('employee.requests.store'), [
            'title' => 'Need a new laptop',
            'description' => 'My current laptop is slow',
            'priority' => 'high',
        ]);

        $response->assertRedirect(route('employee.requests.index'));
        $this->assertDatabaseHas('asset_requests', [
            'user_id' => $user->id,
            'title' => 'Need a new laptop',
            'status' => 'pending',
        ]);
    }

    public function test_employee_can_create_request_with_category(): void
    {
        $user = $this->createEmployee();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)->post(route('employee.requests.store'), [
            'title' => 'Need a monitor',
            'description' => 'For dual monitor setup',
            'priority' => 'medium',
            'category_id' => $category->id,
        ]);

        $response->assertRedirect(route('employee.requests.index'));
        $this->assertDatabaseHas('asset_requests', [
            'user_id' => $user->id,
            'category_id' => $category->id,
        ]);
    }

    public function test_employee_can_create_request_with_specific_asset(): void
    {
        $user = $this->createEmployee();
        $asset = Asset::factory()->create(['status' => 'available']);

        $response = $this->actingAs($user)->post(route('employee.requests.store'), [
            'title' => 'Request for specific laptop',
            'priority' => 'urgent',
            'asset_id' => $asset->id,
        ]);

        $response->assertRedirect(route('employee.requests.index'));
        $this->assertDatabaseHas('asset_requests', [
            'user_id' => $user->id,
            'asset_id' => $asset->id,
        ]);
    }

    public function test_employee_request_validation_fails_on_missing_title(): void
    {
        $user = $this->createEmployee();

        $response = $this->actingAs($user)->post(route('employee.requests.store'), []);
        $response->assertSessionHasErrors(['title']);
    }

    public function test_employee_request_validation_fails_on_invalid_priority(): void
    {
        $user = $this->createEmployee();

        $response = $this->actingAs($user)->post(route('employee.requests.store'), [
            'title' => 'Test',
            'priority' => 'invalid',
        ]);
        $response->assertSessionHasErrors(['priority']);
    }

    // --- EMPLOYEE: VIEW OWN ---

    public function test_employee_can_view_own_request_detail(): void
    {
        $user = $this->createEmployee();
        $assetRequest = AssetRequest::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('employee.requests.show', $assetRequest));
        $response->assertOk();
        $response->assertViewHas('assetRequest');
    }

    public function test_employee_cannot_view_others_request(): void
    {
        $user1 = $this->createEmployee();
        $user2 = $this->createEmployee();
        $assetRequest = AssetRequest::factory()->create(['user_id' => $user2->id]);

        $response = $this->actingAs($user1)->get(route('employee.requests.show', $assetRequest));
        $response->assertForbidden();
    }

    // --- EMPLOYEE: CANCEL ---

    public function test_employee_can_cancel_own_pending_request(): void
    {
        $user = $this->createEmployee();
        $assetRequest = AssetRequest::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->put(route('employee.requests.cancel', $assetRequest));
        $response->assertRedirect(route('employee.requests.index'));
        $this->assertDatabaseHas('asset_requests', [
            'id' => $assetRequest->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_employee_cannot_cancel_approved_request(): void
    {
        $user = $this->createEmployee();
        $assetRequest = AssetRequest::factory()->create([
            'user_id' => $user->id,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($user)->put(route('employee.requests.cancel', $assetRequest));
        $response->assertForbidden();
    }

    public function test_employee_cannot_cancel_others_request(): void
    {
        $user1 = $this->createEmployee();
        $user2 = $this->createEmployee();
        $assetRequest = AssetRequest::factory()->create([
            'user_id' => $user2->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user1)->put(route('employee.requests.cancel', $assetRequest));
        $response->assertForbidden();
    }

    // --- ACCESS CONTROL: Manager Routes ---

    public function test_guest_cannot_access_manager_requests(): void
    {
        $response = $this->get(route('manager.requests.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_cannot_access_manager_requests(): void
    {
        $user = $this->createEmployee();

        $response = $this->actingAs($user)->get(route('manager.requests.index'));
        $response->assertForbidden();
    }

    public function test_manager_can_access_requests(): void
    {
        $user = $this->createManager();

        $response = $this->actingAs($user)->get(route('manager.requests.index'));
        $response->assertOk();
    }

    public function test_manager_sees_only_department_requests(): void
    {
        $manager = $this->createManager();
        $department = Department::factory()->create(['manager_id' => $manager->id]);

        $emp1 = $this->createEmployee();
        $emp1->update(['department_id' => $department->id]);

        $emp2 = $this->createEmployee();

        $req1 = AssetRequest::factory()->create(['user_id' => $emp1->id, 'status' => 'pending']);
        $req2 = AssetRequest::factory()->create(['user_id' => $emp2->id, 'status' => 'pending']);

        $response = $this->actingAs($manager)->get(route('manager.requests.index'));
        $response->assertOk();
        $response->assertSee($req1->title);
        $response->assertDontSee($req2->title);
    }

    // --- MANAGER: APPROVE ---

    public function test_manager_can_approve_department_request(): void
    {
        $manager = $this->createManager();
        $department = Department::factory()->create(['manager_id' => $manager->id]);

        $employee = $this->createEmployee();
        $employee->update(['department_id' => $department->id]);

        $assetRequest = AssetRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($manager)->put(route('manager.requests.approve', $assetRequest));
        $response->assertRedirect(route('manager.requests.index'));

        $assetRequest->refresh();
        $this->assertEquals('approved', $assetRequest->status);
        $this->assertEquals($manager->id, $assetRequest->approved_by);
        $this->assertNotNull($assetRequest->approved_at);
    }

    public function test_manager_can_approve_with_assigned_asset(): void
    {
        $manager = $this->createManager();
        $department = Department::factory()->create(['manager_id' => $manager->id]);

        $employee = $this->createEmployee();
        $employee->update(['department_id' => $department->id]);

        $assetRequest = AssetRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'pending',
        ]);

        $asset = Asset::factory()->create(['status' => 'available']);

        $response = $this->actingAs($manager)->put(route('manager.requests.approve', $assetRequest), [
            'assigned_asset_id' => $asset->id,
        ]);

        $response->assertRedirect(route('manager.requests.index'));

        $assetRequest->refresh();
        $this->assertEquals('approved', $assetRequest->status);
        $this->assertEquals($asset->id, $assetRequest->assigned_asset_id);
    }

    public function test_manager_cannot_approve_other_department_request(): void
    {
        $manager = $this->createManager();
        $otherDepartment = Department::factory()->create();
        $employee = $this->createEmployee();
        $employee->update(['department_id' => $otherDepartment->id]);

        $assetRequest = AssetRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($manager)->put(route('manager.requests.approve', $assetRequest));
        $response->assertForbidden();
    }

    // --- MANAGER: REJECT ---

    public function test_manager_can_reject_department_request(): void
    {
        $manager = $this->createManager();
        $department = Department::factory()->create(['manager_id' => $manager->id]);

        $employee = $this->createEmployee();
        $employee->update(['department_id' => $department->id]);

        $assetRequest = AssetRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($manager)->put(route('manager.requests.reject', $assetRequest), [
            'rejection_reason' => 'Budget constraints',
        ]);

        $response->assertRedirect(route('manager.requests.index'));

        $assetRequest->refresh();
        $this->assertEquals('rejected', $assetRequest->status);
        $this->assertEquals('Budget constraints', $assetRequest->rejection_reason);
        $this->assertEquals($manager->id, $assetRequest->approved_by);
    }

    public function test_manager_must_provide_rejection_reason(): void
    {
        $manager = $this->createManager();
        $department = Department::factory()->create(['manager_id' => $manager->id]);

        $employee = $this->createEmployee();
        $employee->update(['department_id' => $department->id]);

        $assetRequest = AssetRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($manager)->put(route('manager.requests.reject', $assetRequest));
        $response->assertSessionHasErrors(['rejection_reason']);
    }

    public function test_manager_cannot_reject_other_department_request(): void
    {
        $manager = $this->createManager();
        $otherDepartment = Department::factory()->create();
        $employee = $this->createEmployee();
        $employee->update(['department_id' => $otherDepartment->id]);

        $assetRequest = AssetRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($manager)->put(route('manager.requests.reject', $assetRequest), [
            'rejection_reason' => 'Not needed',
        ]);
        $response->assertForbidden();
    }

    // --- ACCESS CONTROL: Admin Routes ---

    public function test_guest_cannot_access_admin_requests(): void
    {
        $response = $this->get(route('admin.requests.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_employee_cannot_access_admin_requests(): void
    {
        $user = $this->createEmployee();

        $response = $this->actingAs($user)->get(route('admin.requests.index'));
        $response->assertForbidden();
    }

    public function test_admin_can_view_all_requests(): void
    {
        $admin = $this->createAdmin();

        AssetRequest::factory()->count(3)->create(['user_id' => $this->createEmployee()->id]);

        $response = $this->actingAs($admin)->get(route('admin.requests.index'));
        $response->assertOk();
        $response->assertViewHas('requests');
    }

    public function test_admin_can_filter_requests_by_status(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();

        AssetRequest::factory()->create(['user_id' => $employee->id, 'status' => 'pending', 'title' => 'Pending Request']);
        AssetRequest::factory()->create(['user_id' => $employee->id, 'status' => 'approved', 'title' => 'Approved Request']);

        $response = $this->actingAs($admin)->get(route('admin.requests.index', ['status' => 'pending']));
        $response->assertOk();
        $response->assertSee('Pending Request');
        $response->assertDontSee('Approved Request');
    }

    public function test_super_admin_can_view_all_requests(): void
    {
        $user = $this->createSuperAdmin();

        $response = $this->actingAs($user)->get(route('admin.requests.index'));
        $response->assertOk();
    }

    // --- MODEL RELATIONS ---

    public function test_asset_request_belongs_to_user(): void
    {
        $employee = $this->createEmployee();
        $assetRequest = AssetRequest::factory()->create(['user_id' => $employee->id]);

        $this->assertInstanceOf(User::class, $assetRequest->user);
        $this->assertEquals($employee->id, $assetRequest->user->id);
    }

    public function test_asset_request_belongs_to_asset(): void
    {
        $employee = $this->createEmployee();
        $asset = Asset::factory()->create();
        $assetRequest = AssetRequest::factory()->create([
            'user_id' => $employee->id,
            'asset_id' => $asset->id,
        ]);

        $this->assertInstanceOf(Asset::class, $assetRequest->asset);
        $this->assertEquals($asset->id, $assetRequest->asset->id);
    }

    public function test_asset_request_belongs_to_category(): void
    {
        $employee = $this->createEmployee();
        $category = Category::factory()->create();
        $assetRequest = AssetRequest::factory()->create([
            'user_id' => $employee->id,
            'category_id' => $category->id,
        ]);

        $this->assertInstanceOf(Category::class, $assetRequest->category);
    }

    public function test_factory_creates_valid_asset_request(): void
    {
        $employee = $this->createEmployee();
        $assetRequest = AssetRequest::factory()->create(['user_id' => $employee->id]);

        $this->assertNotNull($assetRequest->title);
        $this->assertNotNull($assetRequest->priority);
        $this->assertEquals('pending', $assetRequest->status);
    }
}
