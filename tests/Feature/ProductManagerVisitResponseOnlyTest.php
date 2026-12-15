<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagerVisitResponseOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_manager_sees_only_visit_response(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $pm = User::factory()->create();
        $pm->assignRole('Product Manager');

        $this->actingAs($pm)->get('/follow-ups/visits')->assertRedirect(route('fos.responses'));
        $this->actingAs($pm)->get('/follow-ups/visit-response')->assertRedirect(route('fos.responses'));
        $this->actingAs($pm)->get('/follow-ups/call-response')->assertRedirect(route('fos.responses'));
        $this->actingAs($pm)->get('/fos/responses')->assertOk()
            ->assertSee('Customer Visit Response')->assertDontSee('Call Response')->assertDontSee('List Visit')
            ->assertDontSee('>Visit Response<', false);
    }

    public function test_product_manager_has_product_wise_collection_and_no_daily_collection(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $pm = User::factory()->create();
        $pm->assignRole('Product Manager');

        $this->actingAs($pm)->get('/collections/daily')->assertRedirect(route('fos.product-collection'));
        $this->actingAs($pm)->get('/collections')->assertOk()
            ->assertSee('Product-wise Collection')->assertDontSee('Daily Collection List');
    }

    public function test_other_roles_keep_all_follow_up_pages(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $tco = User::factory()->create();
        $tco->assignRole('TCO Manager');
        $this->actingAs($tco)->get('/follow-ups/visits')->assertOk();
        $this->actingAs($tco)->get('/follow-ups/call-response')->assertOk();
    }

    public function test_admin_follow_ups_menu_has_only_customer_responses(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)->get('/tco/responses')->assertOk()
            ->assertSee('TCO Customer Response')->assertSee('FOS Customer Response')
            ->assertDontSee('List Visit')->assertDontSee('>Call Response<', false)->assertDontSee('>Visit Response<', false);
    }
}
