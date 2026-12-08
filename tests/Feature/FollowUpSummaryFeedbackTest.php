<?php

namespace Tests\Feature;

use App\Models\CollectionCase;
use App\Models\FollowUp;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowUpSummaryFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function setUpData(): User
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $u = User::factory()->create();
        $u->assignRole('Manager');
        $case = CollectionCase::create(['case_no' => 'T-1', 'loan_account_no' => 'LN100', 'customer_name' => 'Asha', 'outstanding_amount' => 1000, 'dpd' => 40]);
        foreach (['call' => '2026-12-02', 'visit' => '2026-12-03', 'confirmation' => '2026-12-04', 'sms' => '2026-12-04', 'call ' => '2026-11-01'] as $mode => $d) {
            FollowUp::create(['case_id' => $case->id, 'due_date' => $d, 'mode' => trim($mode), 'status' => 'pending']);
        }

        return $u;
    }

    public function test_summary_has_contact_mode_filter_and_no_feedback_excel_button(): void
    {
        $u = $this->setUpData();
        $q = ['from' => '2026-12-01', 'to' => '2026-12-08'];

        $this->actingAs($u)->get(route('reports.follow-up-summary', $q))
            ->assertOk()->assertSee('Contact Mode')->assertSee('Confirmation')->assertSee('Download Feedback Report')
            ->assertDontSee('Download Feedback Excel')->assertDontSee('Feedback detail');

        $this->actingAs($u)->get(route('reports.follow-up-summary', $q + ['mode' => 'visit']))
            ->assertOk()->assertViewHas('totals', fn ($t) => $t['total'] === 1);
    }

    public function test_feedback_report_matrix_counts_by_action_code(): void
    {
        $u = $this->setUpData();
        $case = CollectionCase::first();
        FollowUp::create(['case_id' => $case->id, 'due_date' => '2026-12-05', 'mode' => 'call', 'status' => 'completed', 'outcome' => 'promise_to_pay', 'completed_at' => '2026-12-05 10:00:00']);
        FollowUp::create(['case_id' => $case->id, 'due_date' => '2026-12-05', 'mode' => 'call', 'status' => 'completed', 'outcome' => 'no_answer', 'completed_at' => '2026-12-05 11:00:00']);
        FollowUp::create(['case_id' => $case->id, 'due_date' => '2026-12-05', 'mode' => 'visit', 'status' => 'completed', 'outcome' => 'no_answer', 'completed_at' => '2026-12-05 12:00:00']);
        $q = ['from' => '2026-12-01', 'to' => '2026-12-08'];

        $this->actingAs($u)->get(route('reports.follow-up-summary', $q + ['mode' => 'call']))->assertOk()->assertSee('Feedback Report')
            ->assertViewHas('feedbackReport', fn ($r) => $r['sum']['total'] === 2 && $r['sum']['counts']['Ptp'] === 1 && $r['sum']['counts']['Nc'] === 1);
        $this->actingAs($u)->get(route('reports.follow-up-summary', $q))
            ->assertViewHas('feedbackReport', fn ($r) => $r['sum']['total'] === 3 && $r['sum']['counts']['Nc'] === 2);

        $this->actingAs($u)->get(route('reports.follow-up-summary.download', $q + ['format' => 'report']))->assertOk()->assertDownload();
    }
}
