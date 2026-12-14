<?php

namespace Tests\Feature;

use App\Models\{CollectionCase, FollowUp, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CallResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_call_response_and_visit_response_each_show_only_their_own_mode_and_are_in_the_menu(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $mk = fn ($no, $fin) => CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => $no, 'loan_account_no' => 'LN-' . $no, 'customer_name' => $no . ' Cust', 'finance_name' => $fin, 'product' => 'Car', 'outstanding_amount' => 1000, 'status' => 'unpaid', 'bucket' => 1]));
        $call = $mk('CALL1', 'FinX');
        $visit = $mk('VISIT1', 'FinY');
        FollowUp::create(['case_id' => $call->id, 'due_date' => today(), 'mode' => 'call', 'status' => 'completed', 'completed_at' => now()]);
        FollowUp::create(['case_id' => $visit->id, 'due_date' => today(), 'mode' => 'visit', 'status' => 'completed', 'completed_at' => now()]);
        $this->actingAs($admin);

        $r = $this->get(route('follow-ups.call-response'))->assertOk();
        $r->assertSee('Call Response')->assertSee('LN-CALL1')->assertDontSee('LN-VISIT1')
            ->assertSee('name="from"', false)->assertSee('name="finance_name"', false)->assertSee('name="product"', false)
            ->assertSee(route('follow-ups.visit-response'), false)->assertSee(route('follow-ups.call-response'), false);
        $this->get(route('follow-ups.call-response', ['mode' => 'visit']))->assertDontSee('LN-VISIT1'); // mode cannot be overridden
        $this->get(route('follow-ups.call-response', ['finance_name' => 'FinY']))->assertDontSee('LN-CALL1');

        $this->get(route('follow-ups.visit-response'))->assertOk()->assertSee('Visit Response')->assertSee('LN-VISIT1')->assertDontSee('LN-CALL1');

        $csv = $this->get(route('follow-ups.feedback.download', ['mode' => 'call', 'format' => 'csv']))->streamedContent();
        $this->assertStringContainsString('LN-CALL1', $csv);
        $this->assertStringNotContainsString('LN-VISIT1', $csv);
    }
}
