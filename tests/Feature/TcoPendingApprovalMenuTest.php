<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TcoPendingApprovalMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_tco_sidebar_has_pending_for_approval_and_keeps_collection_approval(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $tco = User::factory()->create();
        $tco->assignRole('TCO');

        $this->actingAs($tco)->get(route('collections.pending'))->assertOk()
            ->assertSee(route('collections.pending'), false)
            ->assertSee('Pending for Approval')->assertSee('Collection Approval');
    }
}
