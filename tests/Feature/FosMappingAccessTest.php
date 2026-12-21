<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FosMappingAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_and_manager_can_open_fos_mapping(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        foreach (['Super Admin', 'Manager', 'Branch Manager', 'Product Manager', 'TCO Manager', 'TCO', 'FOS', 'TEAM LEADER', 'HR Executive'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);
            $allowed = in_array($role, ['Super Admin', 'Manager'], true);

            foreach (['fos-mapping.index', 'fos-mapping.create'] as $route) {
                $response = $this->actingAs($user)->get(route($route));
                $allowed ? $response->assertOk() : $response->assertRedirect(route($user->dashboardRoute()));
            }
        }
    }
}
