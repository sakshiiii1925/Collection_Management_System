<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TcoApprovalSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_tco_sidebar_has_collection_approval_but_no_pending_approval_sheet(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $tco = User::factory()->create();
        $tco->assignRole('TCO');

        $this->actingAs($tco)->get(route('collections.approval'))->assertOk()
            ->assertSee('Collection Approval')->assertDontSee('<span>Pending Approval Sheet</span>', false);
    }
}
