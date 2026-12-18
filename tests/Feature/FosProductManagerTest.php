<?php

namespace Tests\Feature;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\FosProductManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FosProductManagerTest extends TestCase
{
    use RefreshDatabase;

    private function seedRoles(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    private function person(string $id, string $name, string $type, array $office = [], array $more = []): Employee
    {
        $e = Employee::forceCreate(['employee_id' => $id, 'name_as_per_aadhaar' => $name, 'employee_status' => 'active'] + $more);
        EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => $type] + $office);

        return $e;
    }

    private function giveCase(Employee $fos, string $no, string $product): CollectionCase
    {
        $c = CollectionCase::forceCreate(['case_no' => $no, 'customer_name' => $no, 'product' => $product, 'outstanding_amount' => 100, 'dpd' => 10, 'status' => 'unpaid']);
        CaseAllocation::forceCreate(['case_id' => $c->id, 'employee_id' => $fos->id, 'role_type' => 'FOS', 'allocated_at' => now()]);

        return $c;
    }

    public function test_mapping_page_saves_a_product_manager_per_product(): void
    {
        $this->seedRoles();
        $u = User::factory()->create(); $u->assignRole('Manager'); $this->actingAs($u);
        $this->person('P1', 'Pratap PM', 'BOS', [], ['designation' => 'Product Manager']);
        $this->person('P2', 'Rekha PM', 'BOS', [], ['designation' => 'Product Manager']);
        $fos = $this->person('F1', 'Fos One', 'FOS');

        $this->get(route('fos-mapping.edit', $fos))->assertOk()->assertSee('Mapping per product');

        $this->put(route('fos-mapping.update', $fos), [
            'product' => ['MUDRA', 'AUTO'],
            'product_manager_name' => 'Pratap PM',
            'product_map' => ['MUDRA' => ['product_manager_name' => 'Pratap PM'], 'AUTO' => ['product_manager_name' => 'Rekha PM'], 'TW' => ['product_manager_name' => 'Rekha PM']], // TW is not ticked: ignored
        ])->assertRedirect(route('fos-mapping.index'));

        $fos = $fos->fresh()->load(['officeDetails', 'productManagers']);
        $this->assertSame(['AUTO' => 'Rekha PM', 'MUDRA' => 'Pratap PM'], $fos->productManagers->pluck('product_manager_name', 'product')->sortKeys()->all());
        $this->assertSame('Rekha PM', $fos->productManagerFor('auto'));
        $this->assertSame('Pratap PM', $fos->productManagerFor('CC')); // no own manager -> the default one
        $this->assertSame('MUDRA: Pratap PM, AUTO: Rekha PM', $fos->productManagerSummary());

        // blank clears the product's own manager
        $this->put(route('fos-mapping.update', $fos), ['product' => ['MUDRA', 'AUTO'], 'product_manager_name' => 'Pratap PM', 'product_map' => ['MUDRA' => ['product_manager_name' => ''], 'AUTO' => ['product_manager_name' => 'Rekha PM']]]);
        $this->assertSame(1, FosProductManager::count());

        $this->get(route('fos-mapping.index'))->assertOk()->assertSee('Rekha PM');
        $this->get(route('fos-mapping.index', ['product_manager_name' => 'Rekha PM']))->assertOk()->assertSee('Fos One');
        $this->get(route('fos-mapping.index', ['product_manager_name' => 'Nobody']))->assertOk()->assertDontSee('Fos One');
    }

    public function test_product_manager_sees_only_the_cases_of_the_products_they_manage(): void
    {
        $this->seedRoles();
        $pm1 = User::factory()->create(); $pm1->assignRole('Product Manager');
        $pm2 = User::factory()->create(); $pm2->assignRole('Product Manager');
        $a = $this->person('P1', 'Pratap PM', 'BOS');
        $a->forceFill(['user_id' => $pm1->id])->save();
        $b = $this->person('P2', 'Rekha PM', 'BOS');
        $b->forceFill(['user_id' => $pm2->id])->save();

        // one FOS with two products and two managers, plus a FOS that only has a default manager
        $fos = $this->person('F1', 'Fos One', 'FOS', ['product_manager_name' => 'Pratap PM'], ['product' => 'MUDRA,AUTO']);
        FosProductManager::create(['employee_id' => $fos->id, 'product' => 'MUDRA', 'product_manager_name' => 'Pratap PM']);
        FosProductManager::create(['employee_id' => $fos->id, 'product' => 'AUTO', 'product_manager_name' => 'Rekha PM']);
        $plain = $this->person('F2', 'Fos Two', 'FOS', ['product_manager_name' => 'Pratap PM']);

        $mudra = $this->giveCase($fos, 'C-MUDRA', 'MUDRA');
        $auto = $this->giveCase($fos, 'C-AUTO', 'auto');
        $other = $this->giveCase($plain, 'C-PLAIN', 'TW');

        $ids = fn (User $u) => CollectionCase::visibleTo($u)->pluck('case_no')->sort()->values()->all();
        $this->assertSame(['C-MUDRA', 'C-PLAIN'], $ids($pm1));
        $this->assertSame(['C-AUTO'], $ids($pm2));

        // the same rule drives the filter of the allocation pages
        $this->assertSame(['C-AUTO'], CollectionCase::handledByProductManager('Rekha PM')->pluck('case_no')->all());
    }

    public function test_upload_rows_per_product_set_each_products_manager_and_download_round_trips(): void
    {
        $this->seedRoles();
        $u = User::factory()->create(); $u->assignRole('Manager'); $this->actingAs($u);
        $this->person('P1', 'Pratap PM', 'BOS', [], ['designation' => 'Product Manager']);
        $this->person('P2', 'Rekha PM', 'BOS', [], ['designation' => 'Product Manager']);
        $fos = $this->person('F1', 'Fos One', 'FOS');

        $csv = "Aprov Emp Id,Product,Product Manager Name\nF1,MUDRA,Pratap PM\nF1,AUTO,Rekha PM\n";
        $this->post('/fos-mapping/upload', ['file' => UploadedFile::fake()->createWithContent('map.csv', $csv)])
            ->assertRedirect('/fos-mapping')
            ->assertSessionHas('success', 'Mapping upload finished: 1 updated, 0 unchanged, 0 skipped.')
            ->assertSessionHas('upload_warnings', []);

        $fos = $fos->fresh()->load('productManagers');
        $this->assertSame('Pratap PM', $fos->productManagerFor('MUDRA'));
        $this->assertSame('Rekha PM', $fos->productManagerFor('AUTO'));

        // the upload-layout download has one row per FOS product, each with its own manager
        $csvOut = $this->get('/fos-mapping?download=csv&layout=upload')->assertOk()->streamedContent();
        $this->assertStringContainsString('Rekha PM', $csvOut);
        $this->assertStringContainsString('Pratap PM', $csvOut);

        // ...and uploads back unchanged
        $this->post('/fos-mapping/upload', ['file' => UploadedFile::fake()->createWithContent('back.csv', $csvOut)])
            ->assertSessionHas('success', 'Mapping upload finished: 0 updated, 1 unchanged, 0 skipped.');
    }
}
