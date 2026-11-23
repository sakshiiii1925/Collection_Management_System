<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use ZipArchive;
use DOMDocument;

class EmployeeImportController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('employees.import'), 403);
        $roles = Role::where('guard_name', 'web')->orderBy('name')->get();
        return view('employees.import', compact('roles'));
    }

    public function template()
    {
        abort_unless(auth()->user()->can('employees.import'), 403);
        $headers = ['employee_id','name_as_per_aadhaar','email','primary_mobile','designation','branch_name','department','employee_status','create_login','role'];
        $sample = ['EMP001','Sample Employee','employee@example.com','9876543210','TCO','Pune Main Branch','Operations','active','no','TCO'];
        return response()->streamDownload(function () use ($headers, $sample) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            fputcsv($out, $sample);
            fclose($out);
        }, 'employee-upload-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('employees.import'), 403);
        $request->validate([
            'employee_file' => ['required','file','mimes:csv,txt,xlsx','max:10240'],
        ]);

        $file = $request->file('employee_file');
        $extension = strtolower($file->getClientOriginalExtension());
        $rows = $extension === 'xlsx' ? $this->readXlsx($file->getRealPath()) : $this->readCsv($file->getRealPath());
        if (count($rows) > 500) {
            return back()->withErrors(['employee_file' => 'Upload maximum 500 employees at a time.']);
        }
        if (!$rows) return back()->withErrors(['employee_file' => 'The uploaded file has no employee rows.']);

        $created = 0; $loginCount = 0; $errors = []; $credentials = [];
        foreach ($rows as $offset => $row) {
            $line = $offset + 2;
            $employeeId = trim((string)($row['employee_id'] ?? ''));
            $name = trim((string)($row['name_as_per_aadhaar'] ?? ''));
            $email = trim((string)($row['email'] ?? ''));
            $createLogin = in_array(strtolower(trim((string)($row['create_login'] ?? 'no'))), ['yes','1','true'], true);
            $roleName = trim((string)($row['role'] ?? ''));

            if ($employeeId === '' || $name === '') { $errors[] = "Row {$line}: employee_id and name_as_per_aadhaar are required."; continue; }
            if (Employee::where('employee_id', $employeeId)->exists()) { $errors[] = "Row {$line}: Employee ID {$employeeId} already exists."; continue; }
            if ($createLogin && ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL))) { $errors[] = "Row {$line}: a valid email is required when create_login is yes."; continue; }
            if ($createLogin && User::where('email', $email)->exists()) { $errors[] = "Row {$line}: email {$email} already has a login."; continue; }

            $role = null;
            if ($createLogin) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
                if (!$role) { $errors[] = "Row {$line}: unknown role '{$roleName}'."; continue; }
                if ($role->name === 'Super Admin' && !auth()->user()->hasRole('Super Admin')) { $errors[] = "Row {$line}: only Super Admin can create Super Admin login."; continue; }
                if (!auth()->user()->hasRole('Super Admin')) {
                    $actorPermissions = auth()->user()->getAllPermissions()->pluck('name')->all();
                    if (array_diff($role->permissions()->pluck('name')->all(), $actorPermissions)) { $errors[] = "Row {$line}: your permissions do not allow assigning role '{$roleName}'."; continue; }
                }
            }

            try {
                DB::transaction(function () use ($row, $employeeId, $name, $email, $createLogin, $role, &$credentials, &$loginCount) {
                    $employee = Employee::create([
                        'employee_id' => $employeeId,
                        'name_as_per_aadhaar' => $name,
                        'email' => $email ?: null,
                        'primary_mobile' => trim((string)($row['primary_mobile'] ?? '')) ?: null,
                        'designation' => trim((string)($row['designation'] ?? '')) ?: null,
                        'employee_status' => strtolower(trim((string)($row['employee_status'] ?? 'active'))) === 'inactive' ? 'inactive' : 'active',
                    ]);
                    $branch = trim((string)($row['branch_name'] ?? ''));
                    $department = trim((string)($row['department'] ?? ''));
                    if ($branch !== '' || $department !== '') {
                        $employee->officeDetails()->create([
                            'branch_name' => $branch ?: null,
                            'department' => $department ?: null,
                            'office_designation' => trim((string)($row['designation'] ?? '')) ?: null,
                        ]);
                    }
                    if ($createLogin) {
                        $password = Str::password(14);
                        $user = User::create(['name' => $name, 'email' => $email, 'password' => $password, 'is_active' => true]);
                        $user->assignRole($role);
                        $employee->user()->associate($user);
                        $employee->save();
                        $credentials[] = ['employee_id' => $employeeId, 'name' => $name, 'email' => $email, 'role' => $role->name, 'temporary_password' => $password];
                        $loginCount++;
                    }
                });
                $created++;
            } catch (\Throwable $e) {
                report($e);
                $errors[] = "Row {$line}: record could not be saved. Check the employee data and try again.";
            }
        }

        if ($credentials) {
            session(['bulk_login_credentials' => $credentials]);
        }
        return redirect()->route('employees.index')->with('import_summary', [
            'created' => $created, 'logins' => $loginCount, 'errors' => $errors,
        ]);
    }

    public function credentials()
    {
        abort_unless(auth()->user()->can('employee_logins.create'), 403);
        $credentials = session()->pull('bulk_login_credentials');
        abort_unless($credentials, 404, 'No temporary credentials are available. They can only be downloaded once after import.');
        return response()->streamDownload(function () use ($credentials) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Employee ID','Name','Email','Role','Temporary Password']);
            foreach ($credentials as $row) fputcsv($out, [$row['employee_id'],$row['name'],$row['email'],$row['role'],$row['temporary_password']]);
            fclose($out);
        }, 'employee-temporary-login-credentials.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (!$handle) throw new \RuntimeException('Unable to read uploaded CSV.');
        $headers = fgetcsv($handle) ?: [];
        $headers = array_map(fn($v) => strtolower(trim((string)$v)), $headers);
        $rows = [];
        while (($values = fgetcsv($handle)) !== false) {
            if (count(array_filter($values, fn($v) => trim((string)$v) !== '')) === 0) continue;
            $mapped = [];
            foreach ($headers as $index => $header) {
                if ($header !== '') $mapped[$header] = trim((string)($values[$index] ?? ''));
            }
            $rows[] = $mapped;
        }
        fclose($handle);
        return $rows;
    }

    private function readXlsx(string $path): array
    {
        if (!class_exists(ZipArchive::class) || !class_exists(DOMDocument::class)) {
            abort(500, 'XLSX upload requires PHP extensions ext-zip and ext-xml. Enable both extensions and retry.');
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new \RuntimeException('Invalid XLSX file.');
        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $doc = new DOMDocument(); $doc->loadXML($sharedXml, LIBXML_NONET | LIBXML_NOBLANKS);
            foreach ($doc->getElementsByTagName('si') as $si) { $text=''; foreach ($si->getElementsByTagName('t') as $t) $text .= $t->textContent; $shared[]=$text; }
        }
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) { $zip->close(); throw new \RuntimeException('The workbook has no first worksheet.'); }
        $doc = new DOMDocument(); $doc->loadXML($sheetXml, LIBXML_NONET | LIBXML_NOBLANKS);
        $matrix = [];
        foreach ($doc->getElementsByTagName('row') as $rowNode) {
            $line=[];
            foreach ($rowNode->getElementsByTagName('c') as $cell) {
                $ref=$cell->getAttribute('r'); preg_match('/^[A-Z]+/', $ref, $m); $letters=$m[0] ?? 'A';
                $col=0; foreach (str_split($letters) as $letter) $col=$col*26+(ord($letter)-64); $col--;
                $value=''; $type=$cell->getAttribute('t');
                if ($type === 'inlineStr') { foreach ($cell->getElementsByTagName('t') as $t) $value .= $t->textContent; }
                else { $v=$cell->getElementsByTagName('v')->item(0); $value=$v?->textContent ?? ''; if ($type === 's') $value=$shared[(int)$value] ?? ''; }
                $line[$col]=$value;
            }
            if ($line) { ksort($line); $max = max(array_keys($line)); $dense=[]; for ($i=0; $i<=$max; $i++) $dense[$i]=$line[$i] ?? ''; $matrix[]=$dense; }
        }
        $zip->close();
        if (!$matrix) return [];
        $headers=array_map(fn($v)=>strtolower(trim((string)$v)), array_values($matrix[0]));
        $rows=[];
        foreach (array_slice($matrix,1) as $line) {
            $values=[]; for($i=0;$i<count($headers);$i++) $values[$headers[$i]]=$line[$i] ?? '';
            if (count(array_filter($values,fn($v)=>trim((string)$v)!==''))) $rows[]=$values;
        }
        return $rows;
    }
}
