<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllocationUploadAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tco_and_product_manager_can_open_allocation_data_upload_but_not_reallocation(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);

        foreach (['TCO', 'Product Manager'] as $role) {
            $u = User::factory()->create();
            $u->assignRole($role);
            $this->actingAs($u)->get(route('allocations.import'))->assertOk();
            $this->actingAs($u)->get(route('allocations.list'))->assertOk()->assertSee('Allocation Data Upload');
        }

        $tco = User::factory()->create();
        $tco->assignRole('TCO');
        $this->actingAs($tco)->get(route('allocations.reallocation'))->assertRedirect(); // not allowed: bounced away
    }
}
