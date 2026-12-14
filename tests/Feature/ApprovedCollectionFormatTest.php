<?php

namespace Tests\Feature;

use App\Models\{CollectionCase, CollectionReceipt, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovedCollectionFormatTest extends TestCase
{
    use RefreshDatabase;

    private const HEADINGS = ['Loan No', 'Customer Name', 'Finance', 'Product', 'Approval', 'Case Status', 'Payment Mode', 'Loan Bucket', 'Paid Amount', 'Total EMI', 'CBC', 'LPP', 'Loan Pos', 'Collection Mode', 'Trid', 'FOS Name', 'Receipt No', 'Receipt Date', 'Loan Total Amount', 'Approved By'];

    public function test_approved_list_and_sheet_use_the_approved_collection_columns(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $case = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'C1', 'loan_account_no' => 'LN9001', 'customer_name' => 'Asha Pawar', 'finance_name' => 'HDFC', 'product' => 'CC', 'outstanding_amount' => 1000, 'pos_amount' => 104003.32, 'status' => 'unpaid', 'bucket' => 1]));
        CollectionReceipt::unguarded(fn () => CollectionReceipt::create(['receipt_no' => 'R1', 'case_id' => $case->id, 'amount' => 6600, 'mode' => 'neft', 'online_mode' => 'imps', 'collection_mode' => 'field', 'collected_on' => today(), 'status' => 'verified', 'total_emi' => 6600, 'cheque_no' => '1488996633']));
        CollectionReceipt::unguarded(fn () => CollectionReceipt::create(['receipt_no' => 'PENDING-77', 'case_id' => $case->id, 'amount' => 100, 'mode' => 'cash', 'collected_on' => today(), 'status' => 'pending']));
        $q = ['from' => today()->subDay()->toDateString(), 'to' => today()->toDateString()];

        $html = $this->actingAs($admin)->get(route('collections.approved', $q))->assertOk()->assertSee('Loan Total Amount')->assertSee('LN9001')->getContent();
        $html = substr($html, strpos($html, '<thead'));
        $last = -1;
        foreach (self::HEADINGS as $h) { // columns appear in the agreed order
            $pos = strpos($html, '>' . $h . '<');
            $this->assertNotFalse($pos, $h);
            $this->assertGreaterThan($last, $pos, $h);
            $last = $pos;
        }
        $this->assertStringNotContainsString('PENDING-77', $html);

        $res = $this->actingAs($admin)->get(route('collections.sheet', $q + ['status' => 'verified']));
        $res->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'ap') . '.xlsx';
        file_put_contents($file, $res->streamedContent());
        $zip = new \ZipArchive();
        $zip->open($file);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml') . $zip->getFromName('xl/sharedStrings.xml');
        foreach ([self::HEADINGS[0], 'Trid', 'Loan Total Amount', 'Approved By', 'LN9001'] as $needle) {
            $this->assertStringContainsString($needle, $xml);
        }
        $this->assertStringNotContainsString('PENDING-77', $xml);
    }
}
