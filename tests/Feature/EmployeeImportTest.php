<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EmployeeImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = "employee_id,name_as_per_aadhaar,email,primary_mobile,designation,branch_name,department,employee_status,create_login,role\n";

    private function admin(): User
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }

    private function csv(string $body, string $prefix = ''): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('employees.csv', $prefix . self::HEADER . $body);
    }

    public function test_csv_upload_creates_employees_and_reports_bad_rows(): void
    {
        $admin = $this->admin();
        Employee::create(['employee_id' => 'E3', 'name_as_per_aadhaar' => 'Existing']);

        $body = "E1,Asha Patil,asha@example.com,9876543210,FOS,PUNE,Field,active,no,\n"
            . "E2,Ravi Kumar,,9123456780,TCO,PUNE,Calling,active,no,\n"
            . "E3,Duplicate Id,,,,,,active,no,\n"
            . "E4,Bad Mobile,,12345,,,,active,no,\n"
            . "E5,Login Person,login@example.com,9000000001,FOS,PUNE,Field,active,yes,FOS\n";

        $this->actingAs($admin)->post('/employees/import', ['employee_file' => $this->csv($body)])
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('import_summary', fn ($s) => $s['created'] === 3 && $s['logins'] === 1 && count($s['errors']) === 2);

        $this->assertDatabaseHas('employees', ['employee_id' => 'E1', 'primary_mobile' => '9876543210']);
        $this->assertDatabaseHas('employee_office_details', ['branch_name' => 'PUNE', 'department' => 'Field']);
        $this->assertTrue(User::where('email', 'login@example.com')->first()->hasRole('FOS'));
        $this->actingAs($admin)->get('/employees')->assertOk()->assertSee('Asha Patil');
    }

    public function test_csv_saved_by_excel_with_bom_and_spaced_headers_still_imports(): void
    {
        $admin = $this->admin();
        $content = "\xEF\xBB\xBFEmployee ID,Name As Per Aadhaar,Email,Primary Mobile,Designation,Branch Name,Department,Employee Status,Create Login,Role\n"
            . "B1,Bom Person,,9111111111,FOS,PUNE,Field,active,no,\n";

        $file = UploadedFile::fake()->createWithContent('employees.csv', $content);

        $this->actingAs($admin)->post('/employees/import', ['employee_file' => $file])
            ->assertSessionHas('import_summary', fn ($s) => $s['created'] === 1 && $s['errors'] === []);
    }

    public function test_real_excel_file_imports(): void
    {
        $admin = $this->admin();
        $file = new UploadedFile(base_path('tests/fixtures/employees.xlsx'), 'employees.xlsx', null, null, true);

        $this->actingAs($admin)->post('/employees/import', ['employee_file' => $file])
            ->assertSessionHas('import_summary', fn ($s) => $s['created'] === 2 && $s['errors'] === []);

        $this->assertDatabaseHas('employees', ['employee_id' => '1001', 'primary_mobile' => '9876543210']);
    }

    public function test_only_permitted_roles_can_upload(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $fos = User::factory()->create();
        $fos->assignRole('FOS');

        $this->actingAs($fos)->post('/employees/import', ['employee_file' => $this->csv("E1,A,,,,,,active,no,\n")])
            ->assertRedirect(route('fos.dashboard'));
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_template_downloads(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/employees/import/template')->assertOk()->assertDownload('employee-upload-template.csv');
    }

    private const FULL_HEADER = "Emp Id,Emp Type,Name,Join Date,Birth Date,Gender,Mobile No,Aadhar No,PF Uan,Esic No,Bank Account No,IFSC Code,Pan No,Area,Permanent Mobile No,Policy No,Policy Startdate,Policy Enddate,Status,Branch,Finance\n";

    public function test_all_requested_columns_are_saved(): void
    {
        $admin = $this->admin();
        $row = "A100,fos,Meena Joshi,01-04-2024,15/08/1995,female,+91 98765 43210,1234 1234 1234,100123456789,1234567890,123456789012,sbin0001234,abcde1234f,BARAMATI,9123456780,POL12345,01-04-2024,31-03-2025,Active,PUNE,OM CONSULTANT\n";
        $file = UploadedFile::fake()->createWithContent('e.csv', self::FULL_HEADER . $row);

        $this->actingAs($admin)->post('/employees/import', ['employee_file' => $file])
            ->assertSessionHas('import_summary', fn ($s) => $s['created'] === 1 && $s['errors'] === []);

        $e = Employee::with(['officeDetails', 'bankKycDetails'])->where('employee_id', 'A100')->firstOrFail();
        $this->assertSame('Meena Joshi', $e->name_as_per_aadhaar);
        $this->assertSame('Female', $e->gender);
        $this->assertSame('2024-04-01', $e->date_of_joining->format('Y-m-d'));
        $this->assertSame('1995-08-15', $e->date_of_birth->format('Y-m-d'));
        $this->assertSame('9876543210', $e->primary_mobile);
        $this->assertSame('9123456780', $e->secondary_mobile);
        $this->assertSame('active', $e->employee_status);

        $o = $e->officeDetails;
        $this->assertSame('FOS', $o->employee_type);
        $this->assertSame('100123456789', $o->uan_number);
        $this->assertSame('1234567890', $o->esic_number);
        $this->assertSame('BARAMATI', $o->area_name);
        $this->assertSame('PUNE', $o->branch_name);
        $this->assertSame('OM CONSULTANT', $o->finance_name);
        $this->assertSame('POL12345', $o->insurance_policy_number);
        $this->assertSame('2024-04-01', $o->insurance_start_date->format('Y-m-d'));
        $this->assertSame('2025-03-31', $o->insurance_expiry_date->format('Y-m-d'));

        $b = $e->bankKycDetails;
        $this->assertSame('123412341234', $b->aadhaar_number);
        $this->assertSame('123456789012', $b->account_number);
        $this->assertSame('SBIN0001234', $b->ifsc_code);
        $this->assertSame('ABCDE1234F', $b->pan_number);

        // sensitive values are encrypted in the database
        $raw = \DB::table('employee_bank_kyc_details')->first();
        $this->assertStringNotContainsString('123412341234', $raw->aadhaar_number);
        $this->assertStringNotContainsString('ABCDE1234F', $raw->pan_number);
    }

    public function test_bad_values_skip_the_row_with_a_clear_message(): void
    {
        $admin = $this->admin();
        $base = ['B', 'FOS', 'Name', '01-04-2024', '15-08-1995', 'Male', '9876543210', '123412341234', '', '', '123456789012', 'SBIN0001234', 'ABCDE1234F', '', '', '', '', '', 'Active', 'PUNE', 'OM CONSULTANT'];
        $make = function (int $n, int $col, string $value) use ($base) {
            $r = $base; $r[0] = "B{$n}"; $r[$col] = $value;
            return implode(',', $r) . "\n";
        };
        $body = $make(1, 3, '31-02-2024')      // impossible date
            . $make(2, 7, '12345')             // short aadhaar
            . $make(3, 12, 'BADPAN')           // bad PAN
            . $make(4, 11, 'XX')               // bad IFSC
            . $make(5, 5, 'robot')             // bad gender
            . $make(6, 18, 'maybe')            // bad status
            . $make(7, 10, '1.23456789012E+17') // excel scientific number
            . $make(8, 6, '12345')             // bad mobile
            . $make(9, 1, 'Permanent');        // old employee type is no longer allowed
        $file = UploadedFile::fake()->createWithContent('e.csv', self::FULL_HEADER . $body);

        $this->actingAs($admin)->post('/employees/import', ['employee_file' => $file])
            ->assertSessionHas('import_summary', function ($s) {
                return $s['created'] === 0 && count($s['errors']) === 9
                    && str_contains($s['errors'][0], 'Join Date')
                    && str_contains($s['errors'][6], 'Text');
            });
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_bos_employee_with_month_first_dates_and_onroll_status(): void
    {
        $admin = $this->admin();
        $csv = self::FULL_HEADER
            . "1003,BOS,VISHAL VILAS RAUT,7-5-2008,6-30-1982,M,9923647373,123412341234,102111036567,3319179425,,,,BACK OFFICE,,,,,ONROLL,BARAMATI,OM CONSULTANT\n"
            . "1004,TLD,Second Person,12-1-2010,3-4-1985,F,9923647374,,,,,,,,,,,,OFFROLL,BARAMATI,OM CONSULTANT\n";
        $file = UploadedFile::fake()->createWithContent('e.csv', $csv);

        $this->actingAs($admin)->post('/employees/import', ['employee_file' => $file])
            ->assertSessionHas('import_summary', fn ($s) => $s['created'] === 2 && $s['errors'] === []);

        $e = Employee::with('officeDetails')->where('employee_id', '1003')->firstOrFail();
        $this->assertSame('BOS', $e->officeDetails->employee_type);
        $this->assertSame('2008-07-05', $e->date_of_joining->format('Y-m-d'));   // month-first, proven by 6-30-1982
        $this->assertSame('1982-06-30', $e->date_of_birth->format('Y-m-d'));
        $this->assertSame('active', $e->employee_status);
        $this->assertSame('BACK OFFICE', $e->officeDetails->area_name);
        $this->assertSame('BARAMATI', $e->officeDetails->branch_name);
        $this->assertSame('OM CONSULTANT', $e->officeDetails->finance_name);
        $this->assertSame('2010-12-01', Employee::where('employee_id', '1004')->first()->date_of_joining->format('Y-m-d'));
        $this->assertSame('inactive', Employee::where('employee_id', '1004')->first()->employee_status);
    }

    public function test_day_first_files_are_not_misread_as_month_first(): void
    {
        $admin = $this->admin();
        $csv = self::FULL_HEADER . "D1,FOS,Day First,07-05-2008,30-06-1982,M,9923647373,,,,,,,,,,,,Active,PUNE,OM CONSULTANT\n";
        $this->actingAs($admin)->post('/employees/import', ['employee_file' => UploadedFile::fake()->createWithContent('e.csv', $csv)]);
        $e = Employee::where('employee_id', 'D1')->firstOrFail();
        $this->assertSame('2008-05-07', $e->date_of_joining->format('Y-m-d'));
        $this->assertSame('1982-06-30', $e->date_of_birth->format('Y-m-d'));
    }

    public function test_excel_file_with_real_date_cells_and_your_headings(): void
    {
        $admin = $this->admin();
        $file = new UploadedFile(base_path('tests/fixtures/employees_full.xlsx'), 'employees_full.xlsx', null, null, true);

        $this->actingAs($admin)->post('/employees/import', ['employee_file' => $file])
            ->assertSessionHas('import_summary', fn ($s) => $s['created'] === 2 && $s['errors'] === []);

        $a = Employee::with('officeDetails')->where('employee_id', 'X100')->firstOrFail();
        $this->assertSame('1995-08-15', $a->date_of_birth->format('Y-m-d'));
        $this->assertSame('2024-04-01', $a->officeDetails->insurance_start_date->format('Y-m-d'));
        $this->assertSame('Bajaj Finance', $a->officeDetails->finance_name);

        $b = Employee::where('employee_id', 'X101')->firstOrFail();
        $this->assertSame('inactive', $b->employee_status);
        $this->assertSame('2024-04-05', $b->date_of_joining->format('Y-m-d'));
        $this->assertSame('Male', $b->gender);
    }

    public function test_finance_shows_on_employee_pages(): void
    {
        $admin = $this->admin();
        $row = "F1,TCO,Show Person,01-04-2024,15-08-1995,Male,9876543210,,,,,,,,,,,,Active,PUNE,ODFC\n";
        $this->actingAs($admin)->post('/employees/import', ['employee_file' => UploadedFile::fake()->createWithContent('e.csv', self::FULL_HEADER . $row)]);
        $e = Employee::where('employee_id', 'F1')->firstOrFail();

        $this->actingAs($admin)->get("/employees/{$e->id}")->assertOk()->assertSee('ODFC');
        $this->actingAs($admin)->get("/employees/{$e->id}/edit")->assertOk()->assertSee('<option value="ODFC" selected>', false);
    }

    public function test_the_downloadable_excel_template_uploads_as_is(): void
    {
        $admin = $this->admin();
        $file = new UploadedFile(public_path('assets/templates/employee_upload_template.xlsx'), 'employee_upload_template.xlsx', null, null, true);

        $this->actingAs($admin)->post('/employees/import', ['employee_file' => $file])
            ->assertSessionHas('import_summary', fn ($s) => $s['created'] === 1 && $s['errors'] === []);

        $this->assertDatabaseHas('employees', ['employee_id' => 'EMP001', 'primary_mobile' => '9876543210']);
        $this->actingAs($admin)->get('/employees/import')->assertOk()->assertSee('Download Excel Template');
    }

    public function test_master_page_has_upload_button_and_shows_summary(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/employees')->assertOk()->assertSee('Upload Employees');

        $csv = self::FULL_HEADER . "S1,FOS,Ok Person,01-04-2024,,,,,,,,,,,,,,,ONROLL,PUNE,OM CONSULTANT\nS2,XYZ,Bad Type,,,,,,,,,,,,,,,,,,\n";
        $this->actingAs($admin)->post('/employees/import', ['employee_file' => UploadedFile::fake()->createWithContent('e.csv', $csv)]);
        $this->actingAs($admin)->get('/employees')->assertSee('Upload finished')->assertSee('1 employee(s) created')->assertSee("Emp Type 'XYZ' is not valid");
    }

    public function test_employee_list_pagination_uses_bootstrap_not_giant_svg_arrows(): void
    {
        $admin = $this->admin();
        for ($i = 1; $i <= 20; $i++) {
            Employee::create(['employee_id' => "P{$i}", 'name_as_per_aadhaar' => "Person {$i}"]);
        }
        $this->actingAs($admin)->get('/employees')->assertOk()->assertSee('class="pagination"', false)->assertDontSee('<svg', false);
    }
}
