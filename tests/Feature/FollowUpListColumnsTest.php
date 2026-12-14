<?php

namespace Tests\Feature;

use App\Models\{CollectionCase, FollowUp, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowUpListColumnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_follow_up_list_uses_the_feedback_column_format_on_screen_and_in_downloads(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $case = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'A1', 'loan_account_no' => 'LN-777', 'customer_name' => 'Asha Rao', 'finance_name' => 'FinX', 'product' => 'Car', 'emi_amount' => 4500, 'outstanding_amount' => 1000, 'status' => 'unpaid', 'bucket' => 1]));
        FollowUp::create(['case_id' => $case->id, 'due_date' => '2026-12-10', 'mode' => 'visit', 'status' => 'pending']);
        $this->actingAs($admin);

        $heads = ['Loan No', 'Srno', 'Customer Name', 'Visit Date', 'Person Contacted', 'Contact Place', 'Action Code', 'Followup Date', 'Action Amount', 'Contact Mode', 'Contact No', 'Agency Id', 'Total  EMI', 'TCO/FOS Name', 'Finance', 'Product'];
        $page = $this->get(route('follow-ups.visits'))->assertOk();
        foreach ($heads as $h) {
            $page->assertSee('<th class="' . (in_array($h, ['Total  EMI', 'Action Amount']) ? 'text-end' : '') . '">' . $h . '</th>', false);
        }
        $page->assertSee('LN-777')->assertSee('Asha Rao')->assertSee('FinX')->assertSee('4,500.00')->assertDontSee('Customer record');

        $csv = $this->get(route('follow-ups.visits', ['download' => 'csv']))->streamedContent();
        $first = str_getcsv(strtok(ltrim($csv, "\xEF\xBB\xBF"), "\n"));
        $this->assertSame($heads, $first);
        $this->assertStringContainsString('LN-777', $csv);
        $this->get(route('follow-ups.visits', ['download' => 'xlsx']))->assertOk();
    }
}
