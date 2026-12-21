<?php

namespace Tests\Feature;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FosPerProductMappingTest extends TestCase
{
    use RefreshDatabase;

    private function people(): void
    {
        // every "1234  NAME" in the file must be in Employee Master (1007 is the FOS)
        $csv = file_get_contents(base_path('tests/fixtures/fos_mapping_product_wise.csv'));
        preg_match_all('/\b(\d{4})(?:  ([A-Z][A-Z ]+?))?(?=,|$)/m', $csv, $m, PREG_SET_ORDER);
        $made = [];
        foreach ($m as $x) {
            if (isset($made[$x[1]])) {
                continue;
            }
            $made[$x[1]] = true;
            $name = trim($x[2] ?? '') ?: 'TCO ' . $x[1];
            $e = Employee::forceCreate(['employee_id' => $x[1], 'name_as_per_aadhaar' => $name]);
            $e->officeDetails()->create(['employee_type' => $x[1] === '1007' ? 'FOS' : 'BOS']);
        }
    }

    public function test_upload_keeps_one_full_mapping_per_product(): void
    {
        $perm = Permission::firstOrCreate(['name' => 'employees.edit', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web'])); // FOS Mapping is for Super Admin and Manager
        $user->givePermissionTo($perm, Permission::firstOrCreate(['name' => 'fos.view', 'guard_name' => 'web']));
        $this->people();

        $file = new UploadedFile(base_path('tests/fixtures/fos_mapping_product_wise.csv'), 'map.csv', 'text/csv', null, true);
        $this->actingAs($user)->post(route('fos-mapping.upload'), ['file' => $file])
            ->assertSessionHas('success')->assertSessionHas('upload_problems', []);

        $fos = Employee::where('employee_id', '1007')->first()->load('productManagers', 'officeDetails');
        $this->assertEqualsCanonicalizing(['HL', 'AUTO', 'TW', 'WOFF-AUTO', 'CTG', 'WOFF-CTG', 'WOFF-TW', 'CC'], $fos->product_list);

        // AUTO: the FOS is his own Team Leader, with its own Product Manager, Manager and Telecaller
        $this->assertSame('AMRUT BALASAHEB LANGORE', $fos->mappingFor('AUTO', 'team_leader_name'));
        $this->assertSame('BHUMIKA SHIVAJI PATIL', $fos->mappingFor('AUTO', 'product_manager_name'));
        $this->assertSame('BHAUSO MACHINDRA BHOSALE', $fos->mappingFor('AUTO', 'manager_name'));
        // TW: everything different
        $this->assertSame('BARAMATI TEAM LEADER', $fos->mappingFor('TW', 'team_leader_name'));
        $this->assertSame('PRAKASH RAVAN MANE', $fos->mappingFor('TW', 'product_manager_name'));
        $this->assertSame('VISHAL VILAS RAUT', $fos->mappingFor('TW', 'manager_name'));
        $this->assertSame('RUPALI VIJAY SHINDE', $fos->mappingFor('TW', 'telecaller_name'));
        // a telecaller given as a bare code
        $this->assertSame('TCO 1286', $fos->mappingFor('WOFF-AUTO', 'telecaller_name'));
        $this->assertSame('HDFC', $fos->mappingFor('CC', 'finance_name'));

        // the second upload of the same file changes nothing
        $this->actingAs($user)->post(route('fos-mapping.upload'), ['file' => new UploadedFile(base_path('tests/fixtures/fos_mapping_product_wise.csv'), 'map.csv', 'text/csv', null, true)])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '0 updated, 1 unchanged'));

        // the download comes back in the same shape: one row per FOS and product
        $out = $this->actingAs($user)->get(route('fos-mapping.index', ['download' => 'csv', 'layout' => 'upload']))->streamedContent();
        $this->assertStringContainsString('WOFF-TW', $out);
        $this->assertStringContainsString('TAUFIQ SHABBIR SAYYAD', $out);
        $this->actingAs($user)->get(route('fos-mapping.index'))->assertOk()->assertSee('PRAKASH RAVAN MANE');
        $this->actingAs($user)->get(route('fos-mapping.edit', $fos))->assertOk();
    }

    public function test_each_person_sees_only_the_products_mapped_to_them(): void
    {
        $perm = Permission::firstOrCreate(['name' => 'employees.edit', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web'])); // FOS Mapping is for Super Admin and Manager
        $user->givePermissionTo($perm);
        $this->people();
        $this->actingAs($user)->post(route('fos-mapping.upload'), ['file' => new UploadedFile(base_path('tests/fixtures/fos_mapping_product_wise.csv'), 'map.csv', 'text/csv', null, true)]);

        $fos = Employee::where('employee_id', '1007')->first();
        $make = function (string $no, string $product) use ($fos) {
            $c = CollectionCase::forceCreate(['case_no' => $no, 'customer_name' => 'X', 'product' => $product]);
            CaseAllocation::forceCreate(['case_id' => $c->id, 'employee_id' => $fos->id, 'role_type' => 'FOS']);

            return $c->id;
        };
        $tw = $make('C1', 'TW');
        $auto = $make('C2', 'AUTO');
        $cc = $make('C3', 'CC');
        $ids = fn (string $field, string $name) => CollectionCase::handledByPerson($field, $name)->pluck('id')->all();

        $this->assertSame([$tw], $ids('product_manager_name', 'PRAKASH RAVAN MANE'));
        $this->assertSame([$auto], $ids('product_manager_name', 'BHUMIKA SHIVAJI PATIL'));
        $this->assertSame([$cc], $ids('product_manager_name', 'ROHINI SUDHIR KHAMKAR'));
        // the FOS is his own Team Leader only for AUTO (and CTG); Baramati Team Leader has TW and CC
        $this->assertSame([$auto], $ids('team_leader_name', 'AMRUT BALASAHEB LANGORE'));
        $this->assertEqualsCanonicalizing([$tw, $cc], $ids('team_leader_name', 'BARAMATI TEAM LEADER'));
        $this->assertSame([$tw], $ids('telecaller_name', 'RUPALI VIJAY SHINDE'));
    }
}
