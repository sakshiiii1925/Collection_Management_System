<?php

namespace App\Http\Controllers;

use App\Models\Employee;
<<<<<<< HEAD
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use DateTimeImmutable;
=======
use App\Models\User;
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use ZipArchive;
use DOMDocument;

class EmployeeImportController extends Controller
{
<<<<<<< HEAD
    /**
     * Column headers accepted in the upload file (after normalising to lower
     * case with underscores), grouped by the field they fill.
     */
    private const ALIASES = [
        'employee_id' => ['emp_id', 'employee_id', 'empid', 'emp_no', 'employee_no'],
        'employee_type' => ['emp_type', 'employee_type'],
        'name' => ['name', 'name_as_per_aadhaar', 'employee_name', 'emp_name'],
        'date_of_joining' => ['join_date', 'joining_date', 'date_of_joining', 'doj'],
        'date_of_birth' => ['birth_date', 'date_of_birth', 'dob'],
        'gender' => ['gender'],
        'primary_mobile' => ['mobile_no', 'primary_mobile', 'mobile', 'mobile_number'],
        'aadhaar_number' => ['aadhar_no', 'aadhaar_no', 'aadhaar_number', 'aadhar_number'],
        'uan_number' => ['pf_uan', 'uan', 'uan_no', 'uan_number'],
        'esic_number' => ['esic_no', 'esic', 'esic_number'],
        'account_number' => ['bank_account_no', 'bank_account_number', 'account_no', 'account_number'],
        'ifsc_code' => ['ifsc_code', 'ifsc'],
        'pan_number' => ['pan_no', 'pan', 'pan_number'],
        'area_name' => ['area', 'area_name'],
        'secondary_mobile' => ['permanent_mobile_no', 'permanent_mobile', 'secondary_mobile', 'alternate_mobile_no'],
        'insurance_policy_number' => ['policy_no', 'policy_number'],
        'insurance_start_date' => ['policy_startdate', 'policy_start_date'],
        'insurance_expiry_date' => ['policy_enddate', 'policy_end_date', 'policy_expiry_date'],
        'employee_status' => ['status', 'employee_status'],
        'branch_name' => ['branch', 'branch_name'],
        'finance_name' => ['finance', 'finance_name'],
        'email' => ['email', 'email_id'],
        'designation' => ['designation'],
        'department' => ['department'],
        'create_login' => ['create_login'],
        'role' => ['role'],
    ];

    /** True when this file writes numeric dates month-first (6-30-1982) instead of day-first. */
    private bool $monthFirst = false;

=======
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
    public function index()
    {
        abort_unless(auth()->user()->can('employees.import'), 403);
        $roles = Role::where('guard_name', 'web')->orderBy('name')->get();
        return view('employees.import', compact('roles'));
    }

    public function template()
    {
        abort_unless(auth()->user()->can('employees.import'), 403);
<<<<<<< HEAD
        $headers = ['Emp Id', 'Emp Type', 'Name', 'Join Date', 'Birth Date', 'Gender', 'Mobile No', 'Aadhar No', 'PF Uan', 'Esic No', 'Bank Account No', 'IFSC Code', 'Pan No', 'Area', 'Permanent Mobile No', 'Policy No', 'Policy Startdate', 'Policy Enddate', 'Status', 'Branch', 'Finance', 'Email', 'Designation', 'Department', 'Create Login', 'Role'];
        $sample = ['EMP001', 'FOS', 'Sample Employee', '01-04-2024', '15-08-1995', 'Male', '9876543210', '123412341234', '100123456789', '1234567890', '123456789012', 'SBIN0001234', 'ABCDE1234F', 'Kothrud', '9123456780', 'POL12345', '01-04-2024', '31-03-2025', 'ONROLL', 'Pune Main Branch', 'Sample Finance', 'employee@example.com', 'FOS', 'Field', 'no', ''];
=======
        $headers = ['employee_id','name_as_per_aadhaar','email','primary_mobile','designation','branch_name','department','employee_status','create_login','role'];
        $sample = ['EMP001','Sample Employee','employee@example.com','9876543210','TCO','Pune Main Branch','Operations','active','no','TCO'];
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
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
<<<<<<< HEAD
        $rawRows = $extension === 'xlsx' ? $this->readXlsx($file->getRealPath()) : $this->readCsv($file->getRealPath());
        if (!$rawRows) return back()->withErrors(['employee_file' => 'The uploaded file has no employee rows.']);
        if (count($rawRows) > 500) {
            return back()->withErrors(['employee_file' => 'Upload maximum 500 employees at a time.']);
        }

        $rows = array_map(fn ($r) => $this->canonicalRow($r), $rawRows);
        $this->monthFirst = $this->detectMonthFirst($rows);
        if (!array_key_exists('employee_id', $rows[0]) || !array_key_exists('name', $rows[0])) {
            return back()->withErrors(['employee_file' => 'The first row must contain the headings "Emp Id" and "Name". Download the template and keep its heading row unchanged.']);
        }

        /** @var User $actor */
        $actor = $request->user();
        $created = 0; $loginCount = 0; $errors = []; $credentials = [];
        foreach ($rows as $offset => $row) {
            $line = $offset + 2;
            $v = fn (string $key) => trim((string) ($row[$key] ?? ''));

            $employeeId = $v('employee_id');
            $name = $v('name');
            $email = $v('email');
            $createLogin = in_array(strtolower($v('create_login') ?: 'no'), ['yes','1','true'], true);
            $roleName = $v('role');

            if ($employeeId === '' || $name === '') { $errors[] = "Row {$line}: Emp Id and Name are required."; continue; }
            if (Employee::withTrashed()->where('employee_id', $employeeId)->exists()) { $errors[] = "Row {$line}: Emp Id {$employeeId} already exists, skipped."; continue; }

            // ---- validate and clean every field; the first problem skips the row
            $problem = null;
            $data = $this->cleanRow($row, $problem);
            if ($problem) { $errors[] = "Row {$line}: {$problem}"; continue; }

            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = "Row {$line}: email '{$email}' is not valid."; continue; }
            if ($createLogin && ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL))) { $errors[] = "Row {$line}: a valid email is required when create_login is yes."; continue; }
            if ($createLogin && User::where('email', strtolower($email))->exists()) { $errors[] = "Row {$line}: email {$email} already has a login."; continue; }

            /** @var Role|null $role */
            $role = null;
            if ($createLogin) {
                /** @var Role|null $role */
                $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();
                if (!$role) { $errors[] = "Row {$line}: unknown role '{$roleName}'."; continue; }
                if ($role->name === 'Super Admin' && !$actor->hasRole('Super Admin')) { $errors[] = "Row {$line}: only Super Admin can create Super Admin login."; continue; }
                if (!$actor->hasRole('Super Admin')) {
                    $actorPermissions = $actor->getAllPermissions()->pluck('name')->all();
                    if (array_diff($role->getAllPermissions()->pluck('name')->all(), $actorPermissions)) { $errors[] = "Row {$line}: your permissions do not allow assigning role '{$roleName}'."; continue; }
=======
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
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                }
            }

            try {
<<<<<<< HEAD
                DB::transaction(function () use ($data, $employeeId, $name, $email, $createLogin, $role, &$credentials, &$loginCount) {
                    $employee = Employee::create([
                        'employee_id' => $employeeId,
                        'name_as_per_aadhaar' => $name,
                        'gender' => $data['gender'],
                        'date_of_joining' => $data['date_of_joining'],
                        'date_of_birth' => $data['date_of_birth'],
                        'email' => $email ?: null,
                        'primary_mobile' => $data['primary_mobile'],
                        'secondary_mobile' => $data['secondary_mobile'],
                        'designation' => $data['designation'],
                        'employee_status' => $data['employee_status'],
                    ]);

                    $office = array_filter([
                        'employee_type' => $data['employee_type'],
                        'branch_name' => $data['branch_name'],
                        'area_name' => $data['area_name'],
                        'finance_name' => $data['finance_name'],
                        'department' => $data['department'],
                        'office_designation' => $data['designation'],
                        'uan_number' => $data['uan_number'],
                        'esic_number' => $data['esic_number'],
                        'insurance_policy_number' => $data['insurance_policy_number'],
                        'insurance_start_date' => $data['insurance_start_date'],
                        'insurance_expiry_date' => $data['insurance_expiry_date'],
                    ], fn ($x) => $x !== null);
                    if ($office) {
                        $employee->officeDetails()->create($office);
                    }

                    $bank = array_filter([
                        'aadhaar_number' => $data['aadhaar_number'],
                        'account_number' => $data['account_number'],
                        'ifsc_code' => $data['ifsc_code'],
                        'pan_number' => $data['pan_number'],
                    ], fn ($x) => $x !== null);
                    if ($bank) {
                        $employee->bankKycDetails()->create($bank);
                    }

                    if ($createLogin) {
                        $password = Str::password(14);
                        $mobileForLogin = ($data['primary_mobile'] && !User::where('mobile_number', $data['primary_mobile'])->exists()) ? $data['primary_mobile'] : null;
                        $user = User::create(['name' => $name, 'email' => strtolower($email), 'mobile_number' => $mobileForLogin, 'password' => $password]);
=======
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
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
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

<<<<<<< HEAD
    /**
     * Map the file's own headings (Emp Id, Aadhar No, ...) to internal field names.
     */
    private function canonicalRow(array $raw): array
    {
        $out = [];
        foreach (self::ALIASES as $field => $aliases) {
            foreach ($aliases as $alias) {
                if (array_key_exists($alias, $raw)) {
                    $out[$field] ??= '';
                    if ($out[$field] === '' ) {
                        $out[$field] = trim((string) $raw[$alias]);
                    }
                }
            }
        }
        return $out;
    }

    /**
     * Validate and normalise all fields. On the first problem, sets $problem and returns [].
     */
    private function cleanRow(array $row, ?string &$problem): array
    {
        $get = fn (string $k) => trim((string) ($row[$k] ?? ''));
        $data = [];

        // plain text fields
        $text = ['designation' => 100, 'department' => 100, 'branch_name' => 150, 'area_name' => 150, 'finance_name' => 150, 'insurance_policy_number' => 100, 'uan_number' => 50, 'esic_number' => 50];
        foreach ($text as $key => $max) {
            $value = $this->plain($get($key));
            if ($value !== '' && mb_strlen($value) > $max) { $problem = "{$this->label($key)} is longer than {$max} characters."; return []; }
            $data[$key] = $value === '' ? null : $value;
        }

        // numbers Excel may have turned into 1.23E+11
        foreach (['aadhaar_number', 'account_number', 'primary_mobile', 'secondary_mobile', 'uan_number', 'esic_number'] as $key) {
            if (preg_match('/^\d(\.\d+)?E\+\d+$/i', $get($key))) {
                $problem = "{$this->label($key)} '{$get($key)}' was saved by Excel as a scientific number. Format that column as Text and enter it again.";
                return [];
            }
        }

        // mobiles
        foreach (['primary_mobile', 'secondary_mobile'] as $key) {
            $raw = $get($key);
            if ($raw === '') { $data[$key] = null; continue; }
            $digits = preg_replace('/\D+/', '', $this->plain($raw));
            if (strlen($digits) === 12 && str_starts_with($digits, '91')) $digits = substr($digits, 2);
            if (strlen($digits) === 11 && str_starts_with($digits, '0')) $digits = substr($digits, 1);
            if (!preg_match('/^[0-9]{10}$/', $digits)) { $problem = "{$this->label($key)} must be exactly 10 digits."; return []; }
            $data[$key] = $digits;
        }

        // Aadhaar
        $aadhaar = preg_replace('/[\s\-]+/', '', $this->plain($get('aadhaar_number')));
        if ($aadhaar !== '' && !preg_match('/^[0-9]{12}$/', $aadhaar)) { $problem = 'Aadhar No must be exactly 12 digits.'; return []; }
        $data['aadhaar_number'] = $aadhaar === '' ? null : $aadhaar;

        // Bank account
        $account = preg_replace('/[\s\-]+/', '', $this->plain($get('account_number')));
        if ($account !== '' && !preg_match('/^[0-9]{6,20}$/', $account)) { $problem = 'Bank Account No must be 6 to 20 digits.'; return []; }
        $data['account_number'] = $account === '' ? null : $account;

        // IFSC
        $ifsc = strtoupper(preg_replace('/\s+/', '', $get('ifsc_code')));
        if ($ifsc !== '' && !preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) { $problem = "IFSC Code '{$ifsc}' is not valid (example SBIN0001234)."; return []; }
        $data['ifsc_code'] = $ifsc === '' ? null : $ifsc;

        // PAN
        $pan = strtoupper(preg_replace('/\s+/', '', $get('pan_number')));
        if ($pan !== '' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) { $problem = "Pan No '{$pan}' is not valid (example ABCDE1234F)."; return []; }
        $data['pan_number'] = $pan === '' ? null : $pan;

        // gender
        $gender = strtolower($get('gender'));
        $genders = ['m' => 'Male', 'male' => 'Male', 'f' => 'Female', 'female' => 'Female', 'o' => 'Other', 'other' => 'Other', 'transgender' => 'Other', 't' => 'Other'];
        if ($gender === '') { $data['gender'] = null; }
        elseif (isset($genders[$gender])) { $data['gender'] = $genders[$gender]; }
        else { $problem = "Gender '{$get('gender')}' is not recognised (use Male, Female or Other)."; return []; }

        // employee type: BOS, FOS, TCO or TLD only
        $type = strtoupper($this->plain($get('employee_type')));
        if ($type === '') { $data['employee_type'] = null; }
        elseif (in_array($type, EmployeeOfficeDetail::TYPES, true)) { $data['employee_type'] = $type; }
        else { $problem = "Emp Type '{$get('employee_type')}' is not valid (use " . implode(', ', EmployeeOfficeDetail::TYPES) . ")."; return []; }

        // status: ONROLL / Active count as active; OFFROLL / Inactive etc. as inactive
        $status = strtolower(preg_replace('/[\s_\-]+/', '', $get('employee_status')));
        if (in_array($status, ['', 'active', 'onroll', 'yes', 'y', '1'], true)) { $data['employee_status'] = 'active'; }
        elseif (in_array($status, ['inactive', 'offroll', 'resigned', 'left', 'terminated', 'no', 'n', '0'], true)) { $data['employee_status'] = 'inactive'; }
        else { $problem = "Status '{$get('employee_status')}' is not recognised (use ONROLL, OFFROLL, Active or Inactive)."; return []; }

        // dates
        foreach (['date_of_joining', 'date_of_birth', 'insurance_start_date', 'insurance_expiry_date'] as $key) {
            $parsed = $this->parseDate($get($key));
            if ($parsed === false) { $problem = "{$this->label($key)} '{$get($key)}' is not a valid date (use dd-mm-yyyy or mm-dd-yyyy)."; return []; }
            $data[$key] = $parsed;
        }
        if ($data['insurance_start_date'] && $data['insurance_expiry_date'] && $data['insurance_expiry_date'] < $data['insurance_start_date']) {
            $problem = 'Policy Enddate is before Policy Startdate.';
            return [];
        }

        return $data;
    }

    /**
     * Look at every numeric date in the file. A first part above 12 (30-06-1982) proves day-first;
     * a second part above 12 (6-30-1982) proves month-first. With no proof either way, day-first is used.
     */
    private function detectMonthFirst(array $rows): bool
    {
        $dayFirst = false; $monthFirst = false;
        foreach ($rows as $row) {
            foreach (['date_of_joining', 'date_of_birth', 'insurance_start_date', 'insurance_expiry_date'] as $key) {
                if (!preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.]\d{2,4}$/', trim((string) ($row[$key] ?? '')), $m)) continue;
                if ((int) $m[1] > 12) $dayFirst = true;
                if ((int) $m[2] > 12) $monthFirst = true;
            }
        }
        return $monthFirst && !$dayFirst;
    }

    /** Excel numbers such as 9876543210.0 -> 9876543210 */
    private function plain(string $value): string
    {
        return preg_match('/^\d+\.0+$/', $value) ? preg_replace('/\.0+$/', '', $value) : $value;
    }

    /**
     * Returns 'Y-m-d', null for blank, or false when the text is not a real date.
     * Accepts dd-mm-yyyy, dd/mm/yyyy, dd.mm.yyyy, yyyy-mm-dd, 05-Apr-2024 and Excel date serial numbers.
     */
    private function parseDate(string $value): string|null|false
    {
        $value = trim($value);
        if ($value === '') return null;

        if (preg_match('/^\d{4,5}(\.\d+)?$/', $value) && (float) $value > 1000 && (float) $value < 80000) {
            return (new DateTimeImmutable('1899-12-30'))->modify('+' . (int) $value . ' days')->format('Y-m-d');
        }

        $numeric = $this->monthFirst ? ['m-d-Y', 'm/d/Y', 'm.d.Y', 'm-d-y', 'm/d/y'] : ['d-m-Y', 'd/m/Y', 'd.m.Y', 'd-m-y', 'd/m/y'];
        foreach (array_merge($numeric, ['Y-m-d', 'Y/m/d', 'd-M-Y', 'd-M-y']) as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date && (!$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                $year = (int) $date->format('Y');
                if ($year >= 1900 && $year <= 2100) return $date->format('Y-m-d');
            }
        }

        return false;
    }

    private function label(string $key): string
    {
        return [
            'primary_mobile' => 'Mobile No', 'secondary_mobile' => 'Permanent Mobile No', 'aadhaar_number' => 'Aadhar No',
            'account_number' => 'Bank Account No', 'uan_number' => 'PF Uan', 'esic_number' => 'Esic No',
            'date_of_joining' => 'Join Date', 'date_of_birth' => 'Birth Date', 'insurance_start_date' => 'Policy Startdate',
            'insurance_expiry_date' => 'Policy Enddate', 'insurance_policy_number' => 'Policy No', 'branch_name' => 'Branch',
            'area_name' => 'Area', 'finance_name' => 'Finance', 'designation' => 'Designation', 'department' => 'Department',
        ][$key] ?? $key;
    }

=======
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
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

<<<<<<< HEAD
    /**
     * Excel adds a hidden BOM to "CSV UTF-8" files and people often type
     * headers like "Employee ID". Normalise them to employee_id.
     */
    private function normalizeHeader($value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', (string) $value);

        return preg_replace('/[^a-z0-9_]/', '', preg_replace('/[\s\-]+/', '_', strtolower(trim($value))));
    }

=======
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (!$handle) throw new \RuntimeException('Unable to read uploaded CSV.');
        $headers = fgetcsv($handle) ?: [];
<<<<<<< HEAD
        $headers = array_map(fn($v) => $this->normalizeHeader($v), $headers);
=======
        $headers = array_map(fn($v) => strtolower(trim((string)$v)), $headers);
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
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
<<<<<<< HEAD
            foreach ($doc->getElementsByTagName('si') as $si) { /** @var \DOMElement $si */ $text=''; foreach ($si->getElementsByTagName('t') as $t) $text .= $t->textContent; $shared[]=$text; }
=======
            foreach ($doc->getElementsByTagName('si') as $si) { $text=''; foreach ($si->getElementsByTagName('t') as $t) $text .= $t->textContent; $shared[]=$text; }
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
        }
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) { $zip->close(); throw new \RuntimeException('The workbook has no first worksheet.'); }
        $doc = new DOMDocument(); $doc->loadXML($sheetXml, LIBXML_NONET | LIBXML_NOBLANKS);
        $matrix = [];
        foreach ($doc->getElementsByTagName('row') as $rowNode) {
<<<<<<< HEAD
            /** @var \DOMElement $rowNode */
            $line=[];
            foreach ($rowNode->getElementsByTagName('c') as $cell) {
                /** @var \DOMElement $cell */
=======
            $line=[];
            foreach ($rowNode->getElementsByTagName('c') as $cell) {
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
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
<<<<<<< HEAD
        $headers=array_map(fn($v)=>$this->normalizeHeader($v), array_values($matrix[0]));
=======
        $headers=array_map(fn($v)=>strtolower(trim((string)$v)), array_values($matrix[0]));
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
        $rows=[];
        foreach (array_slice($matrix,1) as $line) {
            $values=[]; for($i=0;$i<count($headers);$i++) $values[$headers[$i]]=$line[$i] ?? '';
            if (count(array_filter($values,fn($v)=>trim((string)$v)!==''))) $rows[]=$values;
        }
        return $rows;
    }
<<<<<<< HEAD
}
=======
}
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
