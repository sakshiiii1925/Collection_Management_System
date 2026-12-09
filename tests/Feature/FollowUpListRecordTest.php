<?php

namespace Tests\Feature;

use App\Models\{CollectionCase, FollowUp, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowUpListRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_shows_customer_record_and_filters_visit_or_call(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $a = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'A1', 'loan_account_no' => 'LN-CALL', 'customer_name' => 'Call Cust', 'mobile' => '9000000001', 'outstanding_amount' => 1000, 'status' => 'open', 'bucket' => 2, 'dpd' => 40, 'address' => 'Hidden Street 5']));
        $b = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'B1', 'loan_account_no' => 'LN-VISIT', 'customer_name' => 'Visit Cust', 'mobile' => '9000000002', 'outstanding_amount' => 2000, 'status' => 'open', 'bucket' => 3, 'dpd' => 70, 'address' => 'Gandhi Road 12']));
        FollowUp::create(['case_id' => $a->id, 'due_date' => today(), 'mode' => 'call', 'status' => 'pending']);
        FollowUp::create(['case_id' => $b->id, 'due_date' => today(), 'mode' => 'visit', 'status' => 'pending']);

        $this->actingAs($admin)->get(route('follow-ups.index', ['tab' => 'today']))->assertOk()
            ->assertSee('Customer record')->assertSee('LN-CALL')->assertSee('9000000001')->assertSee('Gandhi Road 12')->assertDontSee('Hidden Street 5');
        $this->actingAs($admin)->get(route('follow-ups.index', ['tab' => 'today', 'mode' => 'visit']))->assertOk()->assertSee('Visit Cust')->assertDontSee('Call Cust');
        $this->actingAs($admin)->get(route('follow-ups.index', ['tab' => 'today', 'mode' => 'call']))->assertOk()->assertSee('Call Cust')->assertDontSee('Visit Cust');
        $this->actingAs($admin)->get(route('follow-ups.index', ['tab' => 'today', 'search' => 'LN-VISIT']))->assertOk()->assertSee('Visit Cust')->assertDontSee('Call Cust');
    }
}
