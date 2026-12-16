<?php

namespace Tests\Feature;

use App\Models\{CollectionCase, CollectionReceipt, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalDialogAndDownloadTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $u = User::factory()->create();
        $u->assignRole('Super Admin');
        $this->actingAs($u);

        return $u;
    }

    private function receipt(): CollectionReceipt
    {
        $case = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'C1', 'loan_account_no' => 'LN-778899', 'customer_name' => 'Asha', 'outstanding_amount' => 1000, 'status' => 'unpaid', 'bucket' => 1]));

        return CollectionReceipt::unguarded(fn () => CollectionReceipt::create(['receipt_no' => 'R1', 'case_id' => $case->id, 'amount' => 400, 'mode' => 'cash', 'collected_on' => today(), 'status' => 'pending']));
    }

    public function test_approval_lists_and_all_download_formats(): void
    {
        $this->admin();
        $this->receipt();

        // no Action column or bulk bar: a pending case is approved from its Loan No page
        $this->get(route('collections.pending'))->assertOk()->assertSee('LN-778899')->assertDontSee('>Action<', false)->assertDontSee('id="cxConfirm"', false);
        $this->get(route('collections.approval'))->assertOk()->assertSee('Download as', false)->assertDontSee('LN-778899')->assertDontSee('id="bulkForm"', false); // approved only
        $this->get(route('collections.pending'))->assertOk()->assertSee('Download as', false);
        $this->get(route('collections.approved'))->assertOk()->assertSee('Download as', false);

        foreach (['xlsx', 'csv', 'tsv', 'json'] as $f) {
            $res = $this->get(route('collections.sheet', ['status' => 'pending', 'format' => $f]));
            $res->assertOk();
            $this->assertStringContainsString('.' . $f, $res->headers->get('content-disposition'));
        }
        $this->assertStringContainsString('LN-778899', $this->get(route('collections.sheet', ['status' => 'pending', 'format' => 'csv']))->streamedContent());
        $json = json_decode($this->get(route('collections.sheet', ['status' => 'pending', 'format' => 'json']))->streamedContent(), true);
        $this->assertSame('LN-778899', $json[0]['Loan No']);
        $this->get(route('collections.sheet', ['status' => 'pending', 'format' => 'exe']))->assertSessionHasErrors('format');
    }
}
