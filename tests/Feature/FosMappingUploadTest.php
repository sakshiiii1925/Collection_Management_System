<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FosMappingUploadTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $id, string $name, string $type, array $more = []): Employee
    {
        $e = Employee::forceCreate(['employee_id' => $id, 'name_as_per_aadhaar' => $name, 'employee_status' => 'active'] + $more);
        EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => $type]);

        return $e;
    }

    public function test_upload_updates_good_rows_and_reports_bad_ones(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create(); $u->assignRole('Manager'); $this->actingAs($u);

        $this->person('M1', 'Meena Manager', 'TLD', ['designation' => 'Manager']);
        $this->person('T1', 'Sita Tele', 'TCO');
        $one = $this->person('F1', 'Fos One', 'FOS');
        $two = $this->person('F2', 'Fos Two', 'FOS');
        $two->officeDetails()->update(['manager_name' => 'Old Name']);

        $csv = "FOS ID,FOS,Manager,Product,Telecaller (TCO)\n"
            . "f1,Fos One,meena  manager,\"mudra, AUTO\",Sita Tele\n"
            . "F2,Fos Two,Nobody,,\n"
            . "F9,Ghost,,,\n";

        $this->get('/fos-mapping')->assertOk()->assertDontSee('Upload Mapping');
        $this->post('/fos-mapping/upload', ['file' => UploadedFile::fake()->createWithContent('map.csv', $csv)])
            ->assertRedirect('/fos-mapping')
            ->assertSessionHas('success', 'Mapping upload finished: 1 updated, 0 unchanged, 2 skipped.');

        $this->assertSame('Meena Manager', $one->fresh()->officeDetails->manager_name);
        $this->assertSame('Sita Tele', $one->fresh()->officeDetails->telecaller_name);
        $this->assertSame('MUDRA,AUTO', $one->fresh()->product);
        $this->assertSame('Old Name', $two->fresh()->officeDetails->manager_name);

        // The downloaded Excel file uploads back without changing anything
        $path = $this->get('/fos-mapping?download=xlsx')->assertOk()->baseResponse->getFile()->getPathname();
        $this->post('/fos-mapping/upload', ['file' => new UploadedFile($path, 'FOS_Mapping.xlsx', null, null, true)])
            ->assertSessionHas('success', 'Mapping upload finished: 0 updated, 2 unchanged, 0 skipped.');
    }

    public function test_upload_accepts_the_aprov_emp_id_format(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create(); $u->assignRole('Manager'); $this->actingAs($u);

        $this->person('M1', 'Meena Manager', 'TLD', ['designation' => 'Manager']);
        $this->person('P1', 'Pratap PM', 'TCO', ['designation' => 'Product Manager']);
        $this->person('T1', 'Sita Tele', 'TCO');
        $fos = $this->person('0105', 'Fos One', 'FOS');

        $tsv = "Aprov Emp Id\t  Product \tTeam Leader Name\tProduct Manager Name\tManager Name\tTele Caller Name\tFinance Name\n"
            . "105\tAUTO\tMeena Manager\tPratap PM\t77  Meena Manager\tSita Tele\thdfc\n";

        $this->post('/fos-mapping/upload', ['file' => UploadedFile::fake()->createWithContent('map.csv', $tsv)])
            ->assertSessionHas('success', 'Mapping upload finished: 1 updated, 0 unchanged, 0 skipped.');

        $o = $fos->fresh()->officeDetails;
        $this->assertSame(['Meena Manager', 'Pratap PM', 'Meena Manager', 'Sita Tele', 'HDFC'],
            [$o->team_leader_name, $o->product_manager_name, $o->manager_name, $o->telecaller_name, $o->finance_name]);
        $this->assertSame('AUTO', $fos->fresh()->product);

        $path = $this->get('/fos-mapping?download=xlsx&layout=upload')->assertOk()->baseResponse->getFile()->getPathname();
        $this->post('/fos-mapping/upload', ['file' => new UploadedFile($path, 'FOS_Mapping_Upload.xlsx', null, null, true)])
            ->assertSessionHas('success', 'Mapping upload finished: 0 updated, 1 unchanged, 0 skipped.');
    }

    public function test_one_fos_on_many_rows_is_merged_and_any_employee_can_be_named(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create(); $u->assignRole('Manager'); $this->actingAs($u);

        $this->person('1003', 'Vishal Raut', 'BOS');
        $this->person('1027', 'Vishal Londhe', 'BOS');
        $this->person('1285', 'Id Only', 'BOS');
        $fos = $this->person('1220', 'Inhouse Satara', 'FOS');

        $csv = "Aprov Emp Id,Product,Team Leader Name,Product Manager Name,Manager Name,Tele Caller Name,Finance Name\n"
            . "1220 Inhouse Satara,AUTO,1027 Vishal Londhe,1027 Vishal Londhe,1003 Vishal Raut,1285,MUTHOOT\n"
            . "1220 Inhouse Satara,TW,,1003 Vishal Raut,1003 Wrong Person,,\n"
            . "1220 Inhouse Satara,PL,,1003 Vishal Raut,1003 Vishal Raut,,\n";

        $this->post('/fos-mapping/upload', ['file' => UploadedFile::fake()->createWithContent('map.csv', $csv)])
            ->assertSessionHas('success', 'Mapping upload finished: 1 updated, 0 unchanged, 1 skipped.')
            ->assertSessionHas('upload_warnings', []); // a different Product Manager on a row is that product's own manager, not a clash

        $o = $fos->fresh()->officeDetails;
        $this->assertSame(['Vishal Londhe', 'Vishal Londhe', 'Vishal Raut', 'Id Only', 'MUTHOOT'],
            [$o->team_leader_name, $o->product_manager_name, $o->manager_name, $o->telecaller_name, $o->finance_name]);
        $this->assertSame('AUTO,PL', $fos->fresh()->product);
        // each product has the Product Manager of its row; the first one stays the default
        $fresh = $fos->fresh()->load(['officeDetails', 'productManagers']);
        $this->assertSame('Vishal Londhe', $fresh->productManagerFor('AUTO'));
        $this->assertSame('Vishal Raut', $fresh->productManagerFor('PL'));
    }
}
