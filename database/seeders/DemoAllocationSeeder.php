<?php

namespace Database\Seeders;

use App\Models\Agency;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use Illuminate\Database\Seeder;

/**
 * TEST DATA ONLY: a demo agency, branch SATARA, 3 FOS (9001-9003) and 2 telecallers (9101-9102)
 * so that demo_allocation_file.xlsx can be uploaded. Run: php artisan db:seed --class=DemoAllocationSeeder
 */
class DemoAllocationSeeder extends Seeder
{
    public function run(): void
    {
        $agency = Agency::firstOrCreate(['code' => 'DEMO01'], ['name' => 'DEMO CONSULTANT']);
        Branch::firstOrCreate(['code' => 'DEMO-SAT'], ['agency_id' => $agency->id, 'name' => 'SATARA']);

        foreach ([
            [9001, 'RAJESH FOS-ONE', 'FOS'], [9002, 'SANJAY FOS-TWO', 'FOS'], [9003, 'DEEPAK FOS-THREE', 'FOS'],
            [9101, 'PRIYA TELECALLER-A', 'TCO'], [9102, 'KAVITA TELECALLER-B', 'TCO'],
        ] as [$id, $name, $type]) {
            $e = Employee::firstOrCreate(['employee_id' => (string) $id], ['name_as_per_aadhaar' => $name, 'employee_status' => 'active']);
            EmployeeOfficeDetail::firstOrCreate(['employee_id' => $e->id], ['employee_type' => $type]);
        }
    }
}
