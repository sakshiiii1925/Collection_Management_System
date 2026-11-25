<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_super_admin_has_full_access(): void
    {
        $user = $this->userWithRole('Super Admin');

        $this->actingAs($user)->get('/employees')->assertOk();
        $this->actingAs($user)->get('/employees/create')->assertOk();
        $this->actingAs($user)->get('/manager/dashboard')->assertOk();
        $this->actingAs($user)->get('/fos/dashboard')->assertOk();
        $this->assertTrue($user->can('payroll.approve'));
    }

    public function test_fos_cannot_open_employee_master(): void
    {
        $user = $this->userWithRole('FOS');

        $this->actingAs($user)->get('/employees')->assertRedirect(route('fos.dashboard'));
        $this->actingAs($user)->get('/employees/create')->assertRedirect(route('fos.dashboard'));
        $this->actingAs($user)->get('/manager/dashboard')->assertRedirect(route('fos.dashboard'));
        $this->actingAs($user)->get('/fos/dashboard')->assertOk();
    }

    public function test_branch_manager_can_view_but_not_delete_employees(): void
    {
        $user = $this->userWithRole('Branch Manager');

        $this->actingAs($user)->get('/employees')->assertOk();
        $this->actingAs($user)->delete('/employees/1')->assertRedirect(route('branch-manager.dashboard'));
    }
}
