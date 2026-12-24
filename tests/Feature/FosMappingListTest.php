<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FosMappingListTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_shows_assignments_and_filters(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create(); $u->assignRole('Manager'); $this->actingAs($u);

        $mk = function ($code, $name, $type, $extra = [], $product = null) {
            $e = Employee::forceCreate(['employee_id' => $code, 'name_as_per_aadhaar' => $name, 'employee_status' => 'active', 'product' => $product]);
            EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => $type] + $extra);
        };
        $mk('F1', 'Fos One', 'FOS', ['manager_name' => 'Meena M', 'telecaller_name' => 'Sita T', 'product_manager_name' => 'Pratap PM', 'team_leader_name' => 'Tara TL', 'finance_name' => 'HDFC', 'branch_name' => 'PUNE'], 'HDFC');
        $mk('F2', 'Fos Two', 'FOS', ['manager_name' => 'Other M', 'branch_name' => 'SATARA']);
        $mk('T1', 'Sita T', 'TCO');
        $mk('F3', 'Fos Unmapped', 'FOS');

        $this->get('/fos-mapping')->assertOk()->assertDontSee('Fos Unmapped');
        $this->get('/fos-mapping?show=all')->assertOk()->assertSee('Fos Unmapped');

        $this->get('/fos-mapping')->assertOk()->assertSee('Fos One')->assertSee('Fos Two')->assertSee('Meena M')->assertSee('Sita T')->assertSee('Pratap PM');
        // one row per product
        $two = Employee::where('employee_id', 'F1')->first();
        $two->update(['product' => ['HDFC', 'TW']]);
        $two->productManagers()->create(['product' => 'TW', 'product_manager_name' => 'Rekha PM']);
        $rows = $this->get('/fos-mapping')->viewData('fos')->getCollection();
        $this->assertEqualsCanonicalizing(['HDFC', 'TW'], $rows->where('e.employee_id', 'F1')->pluck('product')->all());
        $this->assertSame(2, $rows->filter(fn ($r) => $r['e']->employee_id === 'F1')->count());
        $this->get('/fos-mapping?manager_name=Meena M')->assertOk()->assertSee('Fos One')->assertDontSee('Fos Two');
        $this->get('/fos-mapping?product=HDFC')->assertOk()->assertSee('Fos One')->assertDontSee('Fos Two');
        $this->get('/fos-mapping?search=Two')->assertOk()->assertSee('Fos Two')->assertDontSee('Fos One');

        // the search looks at every column shown (branch, manager, product ...)
        $this->get('/fos-mapping?search=satara')->assertOk()->assertSee('Fos Two')->assertDontSee('Fos One');
        $this->get('/fos-mapping?search=Rekha')->assertOk()->assertSee('Fos One')->assertDontSee('Fos Two');
        $this->get('/fos-mapping?search=nothing-like-this')->assertOk()->assertSee('No mapping matches your search.');

        // downloads: Excel, CSV and PDF hold the rows as shown, with the search applied
        $csv = $this->get('/fos-mapping?download=csv&search=Two')->assertOk()->streamedContent();
        $this->assertStringContainsString('Fos Two', $csv);
        $this->assertStringNotContainsString('Fos One', $csv);
        $this->assertStringNotContainsString('Fos Unmapped', $csv);
        $this->assertStringContainsString('Telecaller (TCO)', $csv);
        $this->assertNotNull($this->get('/fos-mapping?download=xlsx')->assertOk()->baseResponse->getFile());
        $pdf = $this->get('/fos-mapping?download=pdf&search=Two')->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('Fos Two', $pdf);
        $this->assertStringNotContainsString('Fos One', $pdf);
        $this->assertStringEndsWith('%%EOF', $pdf);
    }
}
