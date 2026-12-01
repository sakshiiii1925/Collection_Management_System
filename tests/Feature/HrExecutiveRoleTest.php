<?php

namespace Tests\Feature;

use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrExecutiveRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_executive_role_works(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $u = User::factory()->create();
        $u->assignRole('HR Executive');
        $this->assertSame('hr-executive.dashboard', $u->dashboardRoute());
        $this->actingAs($u);

        $this->get('/hr-executive/dashboard')->assertOk()->assertSee('HR Executive Dashboard');
        $this->get('/employees')->assertOk();
        $this->get('/employees/create')->assertOk()->assertSee('WOFF-TW');
        // HR Executive may view every role dashboard (view-only); no management screens
        $this->get('/manager/dashboard')->assertOk();
        $this->get('/fos/dashboard')->assertOk();
        $this->get('/role-permissions')->assertRedirect();
        $this->assertContains('MUDRA', EmployeeOfficeDetail::PRODUCTS);
        $this->assertCount(18, EmployeeOfficeDetail::PRODUCTS);
    }
}
