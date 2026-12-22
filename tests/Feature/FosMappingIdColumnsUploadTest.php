<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FosMappingIdColumnsUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_with_emp_id_name_columns_and_download_roundtrip(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create(); $u->assignRole('Manager'); $this->actingAs($u);
        $mk = function ($id, $name, $type, $d = null) {
            $e = Employee::forceCreate(['employee_id' => $id, 'name_as_per_aadhaar' => $name, 'designation' => $d, 'employee_status' => 'active']);
            $e->officeDetails()->create(['employee_type' => $type, 'designation' => $d]);

            return $e;
        };
        $fos = $mk('1001', 'FOS ONE', 'FOS'); $mk('2001', 'TL ONE', 'TLD'); $mk('3001', 'TCO ONE', 'TCO');
        $mk('4001', 'MGR ONE', 'BOS', 'Manager'); $mk('5001', 'PM ONE', 'BOS', 'Product Manager');

        $this->get('/fos-mapping')->assertOk()->assertSee('Upload Mapping');

        $csv = "Emp Id FOS Name,Product,Emp Id Team Leader Name,Emp Id Product Manager Name,Emp Id Manager Name,Emp Id Tele Caller Name,Finance Name\n"
            . "1001  FOS ONE,TW,2001  TL ONE,5001,4001  MGR ONE,3001 TCO ONE,HDFC\n";
        $this->post('/fos-mapping/upload', ['file' => UploadedFile::fake()->createWithContent('m.csv', $csv)])
            ->assertRedirect('/fos-mapping')->assertSessionHas('success');
        $this->assertEmpty(session('upload_problems', []));

        $fos = $fos->fresh()->load('productManagers', 'officeDetails');
        $this->assertSame('TL ONE', $fos->mappingFor('TW', 'team_leader_name'));
        $this->assertSame('PM ONE', $fos->mappingFor('TW', 'product_manager_name'));
        $this->assertSame('MGR ONE', $fos->mappingFor('TW', 'manager_name'));
        $this->assertSame('TCO ONE', $fos->mappingFor('TW', 'telecaller_name'));
        $this->assertSame('HDFC', $fos->mappingFor('TW', 'finance_name'));

        // the download is in the same format and can be uploaded back
        $out = $this->get('/fos-mapping?download=csv&layout=upload')->assertOk()->streamedContent();
        $this->assertStringContainsString('Emp Id FOS Name', $out);
        $this->assertStringContainsString('2001  TL ONE', $out);
        $this->post('/fos-mapping/upload', ['file' => UploadedFile::fake()->createWithContent('back.csv', $out)])
            ->assertSessionHas('success');
        $this->assertEmpty(session('upload_problems', []));
    }
}
