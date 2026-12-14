<?php

namespace Tests\Feature;

use App\Models\{CollectionCase, FollowUp, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitPagesFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_visit_and_visit_response_are_visit_only_with_date_finance_product_filters(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $mk = fn ($no, $name, $fin, $prod) => CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => $no, 'loan_account_no' => 'LN-' . $no, 'customer_name' => $name, 'finance_name' => $fin, 'product' => $prod, 'outstanding_amount' => 1000, 'status' => 'unpaid', 'bucket' => 1]));
        $a = $mk('A', 'Alpha Cust', 'FinX', 'Car');
        $b = $mk('B', 'Bravo Cust', 'FinY', 'Bike');
        $c = $mk('C', 'Call Cust', 'FinX', 'Car');
        FollowUp::create(['case_id' => $a->id, 'due_date' => '2026-12-10', 'mode' => 'visit', 'status' => 'pending']);
        FollowUp::create(['case_id' => $b->id, 'due_date' => '2026-12-20', 'mode' => 'visit', 'status' => 'pending']);
        FollowUp::create(['case_id' => $c->id, 'due_date' => '2026-12-10', 'mode' => 'call', 'status' => 'pending']);
        $this->actingAs($admin);

        // List Visit: visits only, every tab shows them via "all"-style date filter; use completed-independent tab
        $r = $this->get(route('follow-ups.visits', ['tab' => 'all']))->assertOk();
        $r->assertSee('List Visit')->assertSee('Alpha Cust')->assertSee('Bravo Cust')->assertDontSee('Call Cust');
        $this->get(route('follow-ups.visits', ['tab' => 'all', 'from' => '2026-12-15']))->assertSee('Bravo Cust')->assertDontSee('Alpha Cust');
        $this->get(route('follow-ups.visits', ['tab' => 'all', 'to' => '2026-12-12']))->assertSee('Alpha Cust')->assertDontSee('Bravo Cust');
        $this->get(route('follow-ups.visits', ['tab' => 'all', 'finance_name' => 'FinY']))->assertSee('Bravo Cust')->assertDontSee('Alpha Cust');
        $this->get(route('follow-ups.visits', ['tab' => 'all', 'product' => 'Car']))->assertSee('Alpha Cust')->assertDontSee('Bravo Cust');
        $this->get(route('follow-ups.visits', ['tab' => 'all', 'mode' => 'call']))->assertDontSee('Call Cust'); // mode cannot be overridden

        // Visit Response: visit feedback only, same filters present
        $this->get(route('follow-ups.visit-response'))->assertOk()->assertSee('Visit Response')->assertSee('LN-A')->assertDontSee('LN-C')
            ->assertSee('name="from"', false)->assertSee('name="to"', false)->assertSee('name="finance_name"', false)->assertSee('name="product"', false);
        $this->get(route('follow-ups.visit-response', ['product' => 'Bike']))->assertSee('LN-B')->assertDontSee('LN-A');
        $this->get(route('follow-ups.visit-response', ['from' => '2026-12-15', 'to' => '2026-12-31']))->assertSee('LN-B')->assertDontSee('LN-A');

        // existing generic pages (used by TCO for calls) still show calls
        $this->get(route('follow-ups.index', ['tab' => 'all']))->assertSee('Call Cust');
        // sidebar shows the two visit pages
        $this->get(route('follow-ups.visits'))->assertSee('Visit Response');
    }
}
