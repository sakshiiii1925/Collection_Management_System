<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TcoPendingApprovalSheetMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_tco_sidebar_has_no_pending_approval_sheet_item_and_approval_page_tab_is_removed(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $tco = User::factory()->create();
        $tco->assignRole('TCO');

        $res = $this->actingAs($tco)->get(route('collections.approval', ['status' => 'verified']))->assertOk();
        $res->assertDontSee('Pending Approval Sheet')       // sidebar item was removed
            ->assertSee('Approval Sheet')                    // remaining tab
            ->assertDontSee('hourglass-split me-1', false);  // the old tab icon is gone
    }
}
