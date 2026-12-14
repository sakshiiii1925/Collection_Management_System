<?php

namespace Tests\Feature;

use App\Http\Controllers\EmployeeLoginController;
use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDashboardScopeTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $role): User
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    public function test_every_role_lands_on_its_own_dashboard_and_cannot_open_others(): void
    {
        $roles = ['Manager' => 'manager', 'Branch Manager' => 'branch-manager', 'Product Manager' => 'product-manager',
            'TCO Manager' => 'tco-manager', 'TCO' => 'tco', 'FOS' => 'fos', 'TEAM LEADER' => 'team-leader'];

        foreach ($roles as $role => $slug) {
            $u = $this->login($role);
            $this->actingAs($u)->get("/{$slug}/dashboard")->assertOk();
            foreach (array_diff($roles, [$slug]) as $other) {
                $this->actingAs($u)->get("/{$other}/dashboard")->assertRedirect(route("{$slug}.dashboard"));
            }
            $this->actingAs($u)->get('/')->assertRedirect(route("{$slug}.dashboard")); // admin home is Super Admin only
            auth()->logout();
            User::query()->delete();
        }
    }

    public function test_super_admin_opens_everything_and_hr_executive_has_a_login_role(): void
    {
        $admin = $this->login('Super Admin');
        foreach (['/', '/manager/dashboard', '/fos/dashboard', '/tco/dashboard', '/team-leader/dashboard', '/hr-executive/dashboard'] as $p) {
            $this->actingAs($admin)->get($p)->assertOk();
        }
        $this->assertContains('HR Executive', EmployeeLoginController::LOGIN_ROLES);
    }

    public function test_team_leader_and_product_manager_only_see_cases_of_their_mapped_fos(): void
    {
        $tl = $this->login('TEAM LEADER');
        $pm = User::factory()->create();
        $pm->assignRole('Product Manager');

        $mk = function ($code, $name, $type, $office = [], $user = null) {
            $e = Employee::create(['employee_id' => $code, 'name_as_per_aadhaar' => $name, 'employee_status' => 'active']);
            if ($user) {
                $e->forceFill(['user_id' => $user->id])->save(); // user_id is not mass-assignable
            }
            $e->officeDetails()->create(['employee_type' => $type] + $office);

            return $e;
        };
        $mk('TL1', 'Tina Lead', 'TLD', [], $tl);
        $mk('PM1', 'Pratap PM', 'BOS', [], $pm);
        $mine = $mk('F1', 'Mine Fos', 'FOS', ['team_leader_name' => 'Tina Lead', 'product_manager_name' => 'Pratap PM']);
        $other = $mk('F2', 'Other Fos', 'FOS', ['team_leader_name' => 'Someone Else', 'product_manager_name' => 'Another PM']);

        $c1 = CollectionCase::create(['case_no' => 'C1', 'customer_name' => 'Mine Cust', 'outstanding_amount' => 100, 'dpd' => 10, 'status' => 'unpaid']);
        $c2 = CollectionCase::create(['case_no' => 'C2', 'customer_name' => 'Other Cust', 'outstanding_amount' => 100, 'dpd' => 10, 'status' => 'unpaid']);
        foreach ([[$c1, $mine], [$c2, $other]] as [$c, $f]) {
            CaseAllocation::create(['case_id' => $c->id, 'employee_id' => $f->id, 'role_type' => 'FOS', 'allocated_at' => now()]);
        }

        // FOS-wise visits for the Product Manager dashboard
        \App\Models\FollowUp::create(['case_id' => $c1->id, 'employee_id' => $mine->id, 'due_date' => today(), 'mode' => 'visit', 'status' => 'completed', 'completed_at' => now()]);
        $this->actingAs($pm)->get(route('product-manager.dashboard'))->assertOk()
            ->assertDontSee('Visits (today)')->assertDontSee('FOS-wise Collection, Month-wise');
        $this->actingAs($pm)->get(route('fos.performance'))->assertOk()->assertSee('Mine Fos')->assertDontSee('Other Fos')->assertSee('Visits (today)');

        foreach ([$tl, $pm] as $u) {
            $this->assertSame(['C1'], CollectionCase::visibleTo($u)->pluck('case_no')->all());
            $this->actingAs($u)->get(route($u->dashboardRoute()))->assertOk()->assertSee('Mine Fos')->assertDontSee('Other Fos');
        }
    }
}
