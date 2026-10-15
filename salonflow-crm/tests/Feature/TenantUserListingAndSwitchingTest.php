<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantUserListingAndSwitchingTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected User $salonOwnerCeylon;
    protected Tenant $tenantWayambaLtd;
    protected Tenant $tenantWayamba;
    protected Tenant $tenantCeylon;
    protected Tenant $tenantLanka;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.mysql.database' => 'salon_crm_saas']);
        DB::purge('mysql');
        DB::beginTransaction();

        $this->superAdmin = User::where('is_super_admin', true)->firstOrFail();
        $this->tenantWayambaLtd = Tenant::findOrFail(2);
        $this->tenantWayamba = Tenant::findOrFail(4);
        $this->tenantLanka = Tenant::findOrFail(9);
        $this->tenantCeylon = Tenant::findOrFail(10);
        $this->salonOwnerCeylon = User::findOrFail(47); // Sunil Rajapakse (Ceylon Beauty Spa Owner)

        TenantContext::clear();
    }

    protected function tearDown(): void
    {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        TenantContext::clear();
        parent::tearDown();
    }

    /**
     * TEST 01: Super Admin in All Companies mode sees users from every authorized company.
     */
    public function test_01_super_admin_all_companies_displays_all_company_users(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => null])
            ->get('/admin/users');

        $response->assertStatus(200);
        $response->assertViewIs('admin.users');
        $response->assertViewHas('isAllCompanies', true);

        // Verify users from multiple companies appear
        $response->assertSee('Platform Workspace (All Companies)');
        $response->assertSee('asadf@gmail.com'); // Wayamba Ltd (Tenant 2)
        $response->assertSee('wayaba@1234.com'); // Wayamba (Tenant 4)
        $response->assertSee('sunil.owner@ceylon-beauty.example.com'); // Ceylon (Tenant 10)
        $response->assertSee('kavinda.owner@lanka-royal.example.com'); // Lanka (Tenant 9)

        // Verify Company column header is displayed
        $response->assertSee('Company');

        // Check user count
        $users = $response->viewData('users');
        $this->assertGreaterThanOrEqual(21, count($users));
    }

    /**
     * TEST 02: Selecting Wayamba Diagnostic (Tenant 2) shows only Wayamba Diagnostic users.
     */
    public function test_02_super_admin_select_wayamba_diagnostic_ltd(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => $this->tenantWayambaLtd->id])
            ->get('/admin/users');

        $response->assertStatus(200);
        $response->assertViewHas('isAllCompanies', false);

        $users = $response->viewData('users');
        $this->assertCount(2, $users);

        $response->assertSee('asadf@gmail.com');
        $response->assertSee('Wayaba1@1234.com');

        // Assert Ceylon and Lanka users do NOT appear
        $response->assertDontSee('sunil.owner@ceylon-beauty.example.com');
        $response->assertDontSee('kavinda.owner@lanka-royal.example.com');
    }

    /**
     * TEST 03: Selecting [QA] Ceylon Beauty Spa (Tenant 10) shows only Ceylon Beauty Spa users.
     */
    public function test_03_super_admin_select_ceylon_beauty_spa(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => $this->tenantCeylon->id])
            ->get('/admin/users');

        $response->assertStatus(200);
        $response->assertViewHas('isAllCompanies', false);

        $users = $response->viewData('users');
        $this->assertCount(6, $users);

        $response->assertSee('sunil.owner@ceylon-beauty.example.com');
        $response->assertSee('menaka.bm@ceylon-beauty.example.com');
        $response->assertSee('chathura.stylist@ceylon-beauty.example.com');

        // Assert Wayamba user does NOT appear
        $response->assertDontSee('asadf@gmail.com');
    }

    /**
     * TEST 04: Switching back to All Companies returns all company users.
     */
    public function test_04_switch_back_to_all_companies(): void
    {
        // 1. Enter Ceylon context
        $this->actingAs($this->superAdmin)
            ->get("/super-admin/impersonate/{$this->tenantCeylon->id}");
        $this->assertEquals($this->tenantCeylon->id, session('impersonated_tenant_id'));

        // 2. Stop impersonating -> back to All Companies
        $stopResponse = $this->actingAs($this->superAdmin)
            ->get('/super-admin/stop-impersonating?redirect_to=' . urlencode('/admin/users'));
        $stopResponse->assertRedirect('/admin/users');
        $this->assertNull(session('impersonated_tenant_id'));

        // 3. Visit /admin/users -> all users return
        $response = $this->actingAs($this->superAdmin)
            ->get('/admin/users');

        $response->assertStatus(200);
        $response->assertViewHas('isAllCompanies', true);
        $users = $response->viewData('users');
        $this->assertGreaterThanOrEqual(21, count($users));
    }

    /**
     * TEST 05: Verify User 6 information between Wayamba Ltd, Wayamba, and All Companies.
     */
    public function test_05_compare_user_information_between_platform_and_company_views(): void
    {
        // In Wayamba Ltd (Tenant 2): Role is Receptionist, Branch is All Branches
        $resp2 = $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => 2])
            ->get('/admin/users');
        $users2 = collect($resp2->viewData('users'));
        $u6_in_2 = $users2->firstWhere('id', 6);
        $this->assertNotNull($u6_in_2);
        $this->assertEquals('Receptionist', $u6_in_2['role']);
        $this->assertEquals('All Branches', $u6_in_2['branch']);

        // In Wayamba (Tenant 4): Role is Stylist, Branch is Main Flagship Branch
        $resp4 = $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => 4])
            ->get('/admin/users');
        $users4 = collect($resp4->viewData('users'));
        $u6_in_4 = $users4->firstWhere('id', 6);
        $this->assertNotNull($u6_in_4);
        $this->assertEquals('Stylist', $u6_in_4['role']);
        $this->assertEquals('Main Flagship Branch', $u6_in_4['branch']);

        // In All Companies mode: Both rows are cleanly represented
        $respAll = $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => null])
            ->get('/admin/users');
        $usersAll = collect($respAll->viewData('users'));
        $u6_rows = $usersAll->where('id', 6);
        $this->assertCount(2, $u6_rows);

        $row_in_2 = $u6_rows->firstWhere('tenant_id', 2);
        $row_in_4 = $u6_rows->firstWhere('tenant_id', 4);

        $this->assertEquals('Receptionist', $row_in_2['role']);
        $this->assertEquals('All Branches', $row_in_2['branch']);

        $this->assertEquals('Stylist', $row_in_4['role']);
        $this->assertEquals('Main Flagship Branch', $row_in_4['branch']);
    }

    /**
     * TEST 06: Refreshing page retains selected workspace consistently.
     */
    public function test_06_refresh_retains_selected_workspace(): void
    {
        $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => $this->tenantCeylon->id]);

        $resp1 = $this->get('/admin/users');
        $resp1->assertStatus(200);
        $this->assertCount(6, $resp1->viewData('users'));

        // Subsequent request (refresh)
        $resp2 = $this->get('/admin/users');
        $resp2->assertStatus(200);
        $this->assertCount(6, $resp2->viewData('users'));
        $this->assertEquals($this->tenantCeylon->id, session('impersonated_tenant_id'));
    }

    /**
     * TEST 07: Switching company via topbar redirect maintains isolation.
     */
    public function test_07_switching_company_maintains_isolation(): void
    {
        // Switch to Lanka Royal Salon
        $this->actingAs($this->superAdmin)
            ->get("/super-admin/impersonate/{$this->tenantLanka->id}?redirect_to=" . urlencode('/admin/users'));

        $resp = $this->get('/admin/users');
        $resp->assertStatus(200);
        $this->assertCount(10, $resp->viewData('users'));
        $resp->assertSee('kavinda.owner@lanka-royal.example.com');
        $resp->assertDontSee('sunil.owner@ceylon-beauty.example.com');
    }

    /**
     * TEST 08: Create a company user in All Companies mode with target tenant_id.
     */
    public function test_08_create_company_user_in_all_companies_mode(): void
    {
        $role = Role::where('tenant_id', $this->tenantCeylon->id)->first()
            ?? Role::whereNull('tenant_id')->where('name', 'Senior Stylist')->firstOrFail();

        $branch = Branch::where('tenant_id', $this->tenantCeylon->id)->first();

        $response = $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => null])
            ->post('/admin/users', [
                'tenant_id' => $this->tenantCeylon->id,
                'name' => 'QA Newly Created Stylist',
                'email' => 'qa.new.stylist@example.com',
                'phone' => '+94 77 999 8888',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'role_id' => $role->id,
                'branch_id' => $branch?->id,
                'status' => 'active',
            ]);

        $response->assertSessionHas('success');

        $created = User::where('email', 'qa.new.stylist@example.com')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->tenants()->where('tenants.id', $this->tenantCeylon->id)->exists());
    }

    /**
     * TEST 09: Edit a company-specific role only affects that company membership.
     */
    public function test_09_edit_company_specific_role(): void
    {
        // User 6 in Tenant 2 (currently Receptionist) -> change to Salon Owner (Role 1)
        $roleOwner = Role::where('name', 'Salon Owner')->firstOrFail();

        $response = $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => 2])
            ->put('/admin/users/6', [
                'tenant_id' => 2,
                'name' => 'zasadsvfd',
                'phone' => '+94 77 123 4567',
                'role_id' => $roleOwner->id,
                'status' => 'active',
            ]);

        $response->assertSessionHas('success');

        $user6 = User::findOrFail(6);

        // Check role in Tenant 2 is now Salon Owner
        $roleIn2 = $user6->roles()->wherePivot('tenant_id', 2)->first();
        $this->assertEquals($roleOwner->id, $roleIn2->id);

        // Check role in Tenant 4 is STILL Stylist (Role 5)
        $roleIn4 = $user6->roles()->wherePivot('tenant_id', 4)->first();
        $this->assertEquals(5, $roleIn4->id);
    }

    /**
     * TEST 10: Logged in Salon Owner CANNOT view other companies' users or activate All Companies mode.
     */
    public function test_10_salon_owner_cannot_view_other_companies_users(): void
    {
        // Salon Owner Sunil (Ceylon Beauty Spa, Tenant 10)
        $response = $this->actingAs($this->salonOwnerCeylon)
            ->withSession(['active_tenant_id' => 10])
            ->get('/admin/users');

        $response->assertStatus(200);
        $response->assertViewHas('isAllCompanies', false);

        // Can see own salon users
        $response->assertSee('sunil.owner@ceylon-beauty.example.com');

        // Cannot see other companies' users
        $response->assertDontSee('asadf@gmail.com');
        $response->assertDontSee('kavinda.owner@lanka-royal.example.com');

        // Cannot force switch to Tenant 2 via query param
        $tamperedResponse = $this->actingAs($this->salonOwnerCeylon)
            ->get('/admin/users?tenant_id=2');
        $tamperedResponse->assertStatus(403);
    }

    /**
     * TEST 11: Attempt unauthorized password reset for a user in another tenant is denied.
     */
    public function test_11_unauthorized_password_reset_denied(): void
    {
        // Salon Owner of Tenant 10 attempts to reset password of User 3 (Tenant 2)
        $response = $this->actingAs($this->salonOwnerCeylon)
            ->withSession(['active_tenant_id' => 10])
            ->post('/admin/users/3/reset-password', [
                'password' => 'HackedPassword123!',
                'password_confirmation' => 'HackedPassword123!',
            ]);

        $response->assertStatus(403);
    }

    /**
     * TEST 12: Verify search, filters, and counts in All Companies mode.
     */
    public function test_12_verify_search_and_filters(): void
    {
        // 1. Search by email
        $respSearch = $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => null])
            ->get('/admin/users?search=asadf@gmail.com');

        $respSearch->assertStatus(200);
        $usersSearch = $respSearch->viewData('users');
        $this->assertCount(1, $usersSearch);
        $this->assertEquals('asadf@gmail.com', $usersSearch[0]['email']);

        // 2. Filter by Company (Tenant 10)
        $respCompany = $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => null])
            ->get('/admin/users?filter_tenant_id=10');

        $respCompany->assertStatus(200);
        $usersCompany = $respCompany->viewData('users');
        $this->assertGreaterThanOrEqual(6, count($usersCompany));
        foreach ($usersCompany as $u) {
            $this->assertEquals(10, $u['tenant_id']);
        }
    }

    /**
     * TEST 13: Verify sidebar and topbar context in All Companies mode.
     */
    public function test_13_sidebar_and_topbar_context(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->withSession(['impersonated_tenant_id' => null])
            ->get('/admin/users');

        $response->assertStatus(200);
        $currentTenant = $response->viewData('currentTenant');

        $this->assertNull($currentTenant['id']);
        $this->assertEquals('Platform Workspace (All Companies)', $currentTenant['name']);

        // Ensure sidebar/topbar view components receive this
        $response->assertSee('Platform Workspace (All Companies)');
    }
}
