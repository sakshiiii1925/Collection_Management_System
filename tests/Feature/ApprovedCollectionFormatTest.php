<?php

namespace Tests\Feature;

use App\Models\{CollectionCase, CollectionReceipt, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovedCollectionFormatTest extends TestCase
{
    use RefreshDatabase;

    private const HEADINGS = ['Loan No', 'Customer Name', 'Finance', 'Product', 'Collection Mode', 'Payment Mode', 'Online Mode', 'Loan Bucket', 'Approval', 'FOS Name', 'Total EMI', 'CBC', 'LPP', 'Other Amonut', 'FC Amount', 'Settl. Amount', 'Paid Amount', 'Re-Enter Amount', 'Cheque Dd Date', 'Cheque Dd No', 'Cheque Dd Micr No', 'Cheque Dd Bank Name', 'Receipts Made By', 'Receipts Made Name', 'Receipt No', 'Receipt Date', 'Repo Date', 'Repo Kit No', 'Yard Parking Date', 'Yard Name', 'Vehicle Model', 'Vehicle Reg No', 'Vehicle Engin No', 'Vehicle Chasis No', 'Repo Col Type', 'Repo Team', 'Vehicle Handover', 'Remarks', 'Branch Name', 'Product Manager', 'Loan Pos'];

    public function test_approved_list_and_sheet_use_the_approved_collection_columns(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $case = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'C1', 'loan_account_no' => 'LN9001', 'customer_name' => 'Asha Pawar', 'finance_name' => 'HDFC', 'product' => 'CC', 'outstanding_amount' => 1000, 'pos_amount' => 104003.32, 'status' => 'open', 'bucket' => 1]));
        CollectionReceipt::unguarded(fn () => CollectionReceipt::create(['receipt_no' => 'R1', 'case_id' => $case->id, 'amount' => 6600, 'mode' => 'neft', 'online_mode' => 'imps', 'collection_mode' => 'field', 'collected_on' => today(), 'status' => 'verified', 'total_emi' => 6600, 'cheque_no' => '1488996633']));
        CollectionReceipt::unguarded(fn () => CollectionReceipt::create(['receipt_no' => 'R2', 'case_id' => $case->id, 'amount' => 100, 'mode' => 'cash', 'collected_on' => today(), 'status' => 'pending']));
        $q = ['from' => today()->subDay()->toDateString(), 'to' => today()->toDateString()];

        $html = $this->actingAs($admin)->get(route('collections.approved', $q))->assertOk()->assertSee('Cheque Dd Micr No')->assertSee('LN9001')->assertSee('IMPS')->getContent();
        $this->assertStringContainsString('Yard Parking Date', $html);
        $this->assertStringNotContainsString('R2', $html);

        $res = $this->actingAs($admin)->get(route('collections.sheet', $q + ['status' => 'verified']));
        $res->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'ap') . '.xlsx';
        file_put_contents($file, $res->streamedContent());
        $zip = new \ZipArchive();
        $zip->open($file);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml') . $zip->getFromName('xl/sharedStrings.xml');
        foreach ([self::HEADINGS[0], 'Settl. Amount', 'Vehicle Chasis No', 'Product Manager', 'LN9001'] as $needle) {
            $this->assertStringContainsString($needle, $xml);
        }
        $this->assertStringNotContainsString('R2', $xml);
    }
}
