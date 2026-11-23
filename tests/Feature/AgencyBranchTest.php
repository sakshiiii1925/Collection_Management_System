<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgencyBranchTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function agencyPayload(array $over = []): array
    {
        return array_merge([
            'name' => 'Alpha Recovery',
            'code' => 'alpha01',
            'status' => 'active',
            'mobile' => '9876543210',
            'pincode' => '411001',
        ], $over);
    }

    public function test_super_admin_can_create_agency_and_branch(): void
    {
        $admin = $this->userWithRole('Super Admin');

        $this->actingAs($admin)->post('/agencies', $this->agencyPayload())
            ->assertRedirect(route('agencies.index'));

        $agency = Agency::firstOrFail();
        $this->assertSame('ALPHA01', $agency->code);

        $this->actingAs($admin)->post('/branches', [
            'agency_id' => $agency->id, 'name' => 'Pune Main', 'code' => 'pn01', 'status' => 'active',
        ])->assertRedirect(route('branches.index'));

        $this->assertDatabaseHas('branches', ['code' => 'PN01', 'agency_id' => $agency->id]);
        $this->actingAs($admin)->get('/agencies')->assertOk()->assertSee('Alpha Recovery');
        $this->actingAs($admin)->get('/branches')->assertOk()->assertSee('Pune Main');
        $this->actingAs($admin)->get('/agencies/create')->assertOk();
    }

    public function test_agency_with_branches_cannot_be_deleted(): void
    {
        $admin = $this->userWithRole('Super Admin');
        $agency = Agency::create($this->agencyPayload(['code' => 'A1']));
        Branch::create(['agency_id' => $agency->id, 'name' => 'B', 'code' => 'B1', 'status' => 'active']);

        $this->actingAs($admin)->delete("/agencies/{$agency->id}")->assertSessionHasErrors('agency');
        $this->assertNotSoftDeleted($agency);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $admin = $this->userWithRole('Super Admin');
        Agency::create($this->agencyPayload(['code' => 'DUP']));

        $this->actingAs($admin)->post('/agencies', $this->agencyPayload(['code' => 'dup']))
            ->assertSessionHasErrors('code');
    }

    public function test_fos_is_blocked_from_agencies_and_branches(): void
    {
        $fos = $this->userWithRole('FOS');

        $this->actingAs($fos)->get('/agencies')->assertRedirect(route('fos.dashboard'));
        $this->actingAs($fos)->get('/branches')->assertRedirect(route('fos.dashboard'));
        $this->actingAs($fos)->post('/agencies', $this->agencyPayload())->assertRedirect(route('fos.dashboard'));
        $this->assertDatabaseCount('agencies', 0);
    }

    public function test_branch_manager_can_view_branches_only(): void
    {
        $user = $this->userWithRole('Branch Manager');

        $this->actingAs($user)->get('/branches')->assertOk();
        $this->actingAs($user)->get('/branches/create')->assertRedirect(route('branch-manager.dashboard'));
        $this->actingAs($user)->get('/agencies')->assertRedirect(route('branch-manager.dashboard'));
    }

    public function test_restored_import_and_role_routes_are_protected(): void
    {
        $admin = $this->userWithRole('Super Admin');
        $fos = User::factory()->create();
        $fos->assignRole('FOS');

        $this->actingAs($admin)->get('/employees/import')->assertOk();
        $this->actingAs($admin)->get('/role-permissions')->assertOk();
        $this->actingAs($fos)->get('/employees/import')->assertRedirect(route('fos.dashboard'));
        $this->actingAs($fos)->get('/role-permissions')->assertRedirect(route('fos.dashboard'));
    }
}
