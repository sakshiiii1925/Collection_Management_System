<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\FollowUp;
use App\Models\User;
use App\Support\SheetReader;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Follow-up (call / visit history) data upload, as a 4-step wizard:
 *   1 Data Load Source -> 2 Data / Table Mapping -> 3 Data Validation -> 4 Data Load Results
 * Every row is one contact already made (Visit Date). It is stored as a COMPLETED follow-up; the latest
 * row of each loan can also schedule the next follow-up from its "Followup Date".
 */
class FollowUpImportController extends Controller implements HasMiddleware
{
    public const COLUMNS = [
        'Loan No', 'Srno', 'Customer Name', 'Visit Date', 'Contact To', 'Contact By/Place', 'PTP Description',
        'Followup Date', 'Action Amount', 'Cont By', 'Contact No', 'Emp  Name ',
    ];

    /** key => [label, required] */
    public const TARGETS = [
        'loan_no' => ['Loan No', true],
        'visit_date' => ['Visit Date', true],
        'description' => ['PTP Description (call note)', false],
        'followup_date' => ['Followup Date (next / promise date)', false],
        'action_amount' => ['Action Amount (promise amount)', false],
        'contact_by' => ['Contact By/Place (mobile / visit ...)', false],
        'contact_to' => ['Contact To (customer ...)', false],
        'contact_no' => ['Contact No', false],
        'emp_name' => ['Emp Name (code and name)', false],
        'srno' => ['Srno (order of the contact)', false],
    ];

    private const ALIASES = [
        'loan_no' => ['loan_account_no', 'loan_number', 'loanno', 'case_no'],
        'visit_date' => ['contact_date', 'call_date', 'date'],
        'description' => ['ptp_description', 'remarks', 'remark', 'note', 'notes', 'feedback'],
        'followup_date' => ['follow_up_date', 'next_followup_date', 'next_date'],
        'action_amount' => ['ptp_amount', 'promise_amount', 'amount'],
        'contact_by' => ['contact_byplace', 'contact_by_place', 'mode'],
        'emp_name' => ['employee', 'employee_name', 'emp', 'fos_name', 'emp_id', 'cont_by_name'],
    ];

    private const SEPARATORS = ['tab' => "\t", 'comma' => ',', 'semicolon' => ';', 'pipe' => '|', 'space' => ' '];

    public static function middleware(): array
    {
        return [new Middleware('permission:followups.import')];
    }

    // ------------------------------------------------------------------ step 1: data load source

    public function form()
    {
        return view('follow-ups.import', ['step' => 1]);
    }

    public function source(Request $request)
    {
        $request->validate([
            'import_from' => ['required', 'in:file,paste'],
            'file' => ['required_if:import_from,file', 'nullable', 'file', 'mimes:csv,txt,tsv,xlsx', 'max:20480'],
            'paste_data' => ['required_if:import_from,paste', 'nullable', 'string'],
            'separator' => ['required_if:import_from,paste', 'nullable', 'in:tab,comma,semicolon,pipe,space,other'],
            'custom_separator' => ['required_if:separator,other', 'nullable', 'string', 'max:1'],
            'enclosure' => ['nullable', 'string', 'max:1'],
            'has_header' => ['nullable', 'boolean'],
            'advanced' => ['nullable', 'boolean'],
            'file_separator' => ['nullable', 'in:auto,tab,comma,semicolon,pipe'],
            'file_enclosure' => ['nullable', 'string', 'max:1'],
            'schedule_next' => ['nullable', 'boolean'],
        ], [
            'file.required_if' => 'Choose a file to upload.',
            'paste_data.required_if' => 'Paste the data to load.',
            'separator.required_if' => 'Choose the separator used in the pasted data.',
            'custom_separator.required_if' => 'Type the separator character.',
        ]);

        $hasHeader = $request->boolean('has_header');
        $advanced = $request->boolean('advanced');
        // Scheduling the next follow-up is on unless Advanced Settings is open and the box was cleared
        $scheduleNext = $advanced ? $request->boolean('schedule_next') : true;

        try {
            if ($request->import_from === 'file') {
                $upload = $request->file('file');
                $fileSep = $advanced && ($request->file_separator ?? 'auto') !== 'auto' ? self::SEPARATORS[$request->file_separator] : null;
                $rows = SheetReader::read($upload->getRealPath(), $upload->getClientOriginalExtension(), $hasHeader, $fileSep,
                    $advanced ? (string) ($request->file_enclosure ?? '"') : '"');
                $label = $upload->getClientOriginalName();
            } else {
                $sep = $request->separator === 'other' ? $request->custom_separator : self::SEPARATORS[$request->separator];
                $rows = SheetReader::readText((string) $request->paste_data, $sep, (string) ($request->enclosure ?? ''), $hasHeader);
                $label = 'Pasted data';
            }
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()])->withInput();
        }
        if (! $rows) {
            return back()->withErrors([$request->import_from === 'file' ? 'file' : 'paste_data' => 'No data rows were found.'
                . ($hasHeader ? ' The first line must be the column headings, followed by the data.' : '')])->withInput();
        }

        $this->discard($request);
        $token = bin2hex(random_bytes(12));
        File::ensureDirectoryExists(storage_path('app/followup_upload'));
        file_put_contents($this->path($token), json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));

        $headers = array_keys($rows[0]);
        $request->session()->put('fu_import', [
            'token' => $token, 'label' => $label, 'rows' => count($rows), 'has_header' => $hasHeader,
            'schedule_next' => $scheduleNext, 'headers' => $headers, 'mapping' => $this->autoMap($headers),
        ]);

        return redirect()->route('follow-ups.import.mapping');
    }

    // ------------------------------------------------------------------ step 2: data / table mapping

    public function mapping(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('follow-ups.import')->withErrors(['file' => 'Start by choosing the data to load.']);
        }
        $rows = $this->loadRows($state);

        return view('follow-ups.import', [
            'step' => 2, 'state' => $state, 'targets' => self::TARGETS,
            'sample' => $rows[0] ?? [], 'preview' => array_slice($rows, 0, 3),
        ]);
    }

    public function saveMapping(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('follow-ups.import');
        }
        $mapping = [];
        foreach (array_keys(self::TARGETS) as $key) {
            $src = (string) ($request->input("mapping.{$key}") ?? '');
            if ($src !== '' && in_array($src, $state['headers'], true)) {
                $mapping[$key] = $src;
            }
        }
        $state['mapping'] = $mapping;
        $request->session()->put('fu_import', $state);

        foreach (['loan_no', 'visit_date'] as $key) {
            if (! isset($mapping[$key])) {
                return back()->withErrors(['mapping' => self::TARGETS[$key][0] . ' must be mapped to a column of your data.']);
            }
        }

        return redirect()->route('follow-ups.import.validate');
    }

    // ------------------------------------------------------------------ step 3 / 4

    public function validateData(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('follow-ups.import');
        }
        $result = $this->process($this->canonical($this->loadRows($state), $state), $state, false, $request->user());

        return view('follow-ups.import', ['step' => 3, 'state' => $state, 'result' => $result]);
    }

    public function import(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('follow-ups.import');
        }
        $result = $this->process($this->canonical($this->loadRows($state), $state), $state, true, $request->user());
        $result['label'] = $state['label'];
        $this->discard($request);
        $request->session()->put('fu_import_result', $result);

        return redirect()->route('follow-ups.import.results');
    }

    public function results(Request $request)
    {
        $result = $request->session()->get('fu_import_result');

        return $result ? view('follow-ups.import', ['step' => 4, 'result' => $result]) : redirect()->route('follow-ups.import');
    }

    public function cancel(Request $request)
    {
        $this->discard($request);
        $request->session()->forget('fu_import_result');

        return redirect()->route('follow-ups.import');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::COLUMNS);
            fputcsv($out, ['1010210000123456', '1', 'SAMPLE CUSTOMER', now()->subDay()->format('d-M-Y'), 'CUSTOMER', 'MOBILE',
                '#TC# CALL TO CUSTOMER HE HAS GIVEN PTP AS ON ' . now()->addDays(5)->format('d-M-Y'), now()->addDays(5)->format('d-M-Y'),
                '5000', 'TC', '9999999999', '1904  SAMPLE TELE CALLER']);
            fclose($out);
        }, 'follow_up_upload_template.csv', ['Content-Type' => 'text/csv']);
    }

    // ------------------------------------------------------------------ wizard state

    private function path(string $token): string
    {
        return storage_path('app/followup_upload/' . preg_replace('/[^a-f0-9]/', '', $token) . '.json');
    }

    private function state(Request $request): ?array
    {
        $state = $request->session()->get('fu_import');

        return ($state && is_file($this->path($state['token']))) ? $state : null;
    }

    private function loadRows(array $state): array
    {
        return json_decode((string) file_get_contents($this->path($state['token'])), true) ?: [];
    }

    private function discard(Request $request): void
    {
        if ($state = $request->session()->pull('fu_import')) {
            @unlink($this->path($state['token']));
        }
    }

    private function autoMap(array $headers): array
    {
        $map = [];
        foreach (array_keys(self::TARGETS) as $key) {
            foreach (array_merge([$key], self::ALIASES[$key] ?? []) as $candidate) {
                if (in_array($candidate, $headers, true)) {
                    $map[$key] = $candidate;
                    break;
                }
            }
        }

        return $map;
    }

    private function canonical(array $rows, array $state): array
    {
        return array_map(function ($row) use ($state) {
            $new = [];
            foreach ($state['mapping'] as $key => $col) {
                $new[$key] = $row[$col] ?? '';
            }

            return $new;
        }, $rows);
    }

    // ------------------------------------------------------------------ the loader (validate or commit)

    private function process(array $rows, array $state, bool $commit, User $user): array
    {
        $scheduleNext = (bool) ($state['schedule_next'] ?? true);
        $today = now()->toDateString();

        // Cases named in the file that this user may see
        $wanted = collect($rows)->map(fn ($r) => $this->loanNo($r['loan_no'] ?? ''))->filter()->unique()->values();
        $cases = [];
        foreach ($wanted->chunk(500) as $chunk) {
            CollectionCase::visibleTo($user)
                ->where(fn ($q) => $q->whereIn('loan_account_no', $chunk)->orWhereIn('case_no', $chunk))
                ->get(['id', 'case_no', 'loan_account_no', 'status', 'last_follow_up_on'])
                ->each(function ($c) use (&$cases) {
                    if ($c->loan_account_no) {
                        $cases[strtoupper($c->loan_account_no)] = $c;
                    }
                    $cases[strtoupper($c->case_no)] ??= $c;
                });
        }

        // Employees by code (the number in "1904  NAME")
        $byCode = [];
        foreach (Employee::get(['id', 'employee_id']) as $e) {
            $byCode[$this->empCode($e->employee_id)] = $e->id;
        }

        // Contacts already stored (so loading the same file twice does not duplicate)
        $existing = [];
        $caseIds = collect($cases)->pluck('id')->unique();
        foreach ($caseIds->chunk(500) as $chunk) {
            FollowUp::whereIn('case_id', $chunk)->where('status', 'completed')->get(['case_id', 'due_date', 'mode', 'remarks'])
                ->each(function ($f) use (&$existing) {
                    $k = $this->key($f->case_id, $f->due_date->toDateString(), $f->mode, (string) $f->remarks);
                    $existing[$k] = ($existing[$k] ?? 0) + 1;
                });
        }
        $pendingExisting = [];
        foreach ($caseIds->chunk(500) as $chunk) {
            FollowUp::whereIn('case_id', $chunk)->where('status', 'pending')->get(['case_id', 'due_date'])
                ->each(function ($f) use (&$pendingExisting) {
                    $pendingExisting[$f->case_id . '|' . $f->due_date->toDateString()] = true;
                });
        }

        $stats = ['rows' => count($rows), 'created' => 0, 'scheduled' => 0, 'promises' => 0, 'skipped' => 0, 'warnings' => 0, 'loans' => 0];
        $problems = [];
        $preview = [];
        $seen = [];
        $items = [];      // accepted contacts
        $latest = [];     // case id => index of its latest contact in $items
        $line = ($state['has_header'] ?? true) ? 1 : 0;

        $err = function (int $row, string $msg) use (&$problems, &$stats) {
            $problems[] = ['level' => 'error', 'row' => $row, 'msg' => $msg . ' Row skipped.'];
            $stats['skipped']++;
        };
        $warn = function (int $row, string $msg) use (&$problems, &$stats) {
            $problems[] = ['level' => 'warning', 'row' => $row, 'msg' => $msg];
            $stats['warnings']++;
        };

        foreach ($rows as $r) {
            $line++;

            $loanNo = $this->loanNo($r['loan_no'] ?? '');
            if ($loanNo === null) {
                $err($line, 'Loan No "' . ($r['loan_no'] ?? '') . '" is blank or was converted to scientific notation by Excel (format the column as Text).');

                continue;
            }
            $case = $cases[strtoupper($loanNo)] ?? null;
            if (! $case) {
                $err($line, "Loan No {$loanNo} was not found among the cases available to you.");

                continue;
            }

            $visit = $this->date($r['visit_date'] ?? '');
            if ($visit === null) {
                $err($line, 'Visit Date "' . ($r['visit_date'] ?? '') . '" is blank or not a valid date (use dd-mmm-yyyy, e.g. 06-NOV-2026).');

                continue;
            }
            if ($visit > $today) {
                $err($line, "Visit Date {$visit} is in the future; a contact that is already done cannot be dated later than today.");

                continue;
            }

            $next = $this->date($r['followup_date'] ?? '');
            if (($r['followup_date'] ?? '') !== '' && $next === null) {
                $warn($line, 'Followup Date "' . $r['followup_date'] . '" is not a valid date; ignored.');
            }
            $amount = $this->num($r['action_amount'] ?? '');

            $note = trim(preg_replace('/\s+/', ' ', str_replace('#TC#', ' ', (string) ($r['description'] ?? ''))));
            $mode = $this->mode($r['contact_by'] ?? '');
            $outcome = $this->outcome($note);

            $promiseDate = $promiseAmount = null;
            if ($outcome === 'promise_to_pay') {
                $promiseDate = $next ?: $visit;
                $promiseAmount = $amount && $amount > 0 ? $amount : null;
                if (! $next) {
                    $warn($line, 'Promise to pay without a Followup Date; the Visit Date is used as the promise date.');
                }
            }

            $employee = null;
            $rawEmp = trim((string) ($r['emp_name'] ?? ''));
            if ($rawEmp !== '') {
                if (preg_match('/^\s*(\d+)/', $rawEmp, $m)) {
                    $employee = $byCode[$this->empCode($m[1])] ?? null;
                }
                if (! $employee) {
                    $warn($line, "Employee \"{$rawEmp}\" was not found in Employee Master by code. Follow-up loaded without an owner.");
                }
            }

            $extra = array_filter([
                ($r['contact_to'] ?? '') !== '' ? 'Contact: ' . trim($r['contact_to']) : null,
                ($r['contact_no'] ?? '') !== '' ? 'No. ' . trim($r['contact_no']) : null,
            ]);
            $remarks = trim($note . ($extra ? ' (' . implode(', ', $extra) . ')' : ''));

            // Duplicate check by count: the same call written twice in the file (e.g. Srno 2 and 3 with the same note)
            // is kept, but a contact that is already stored is not loaded again.
            $key = $this->key($case->id, $visit, $mode, $remarks);
            $seen[$key] = ($seen[$key] ?? 0) + 1;
            if (($existing[$key] ?? 0) >= $seen[$key]) {
                $err($line, 'This contact is already recorded for the loan on ' . $visit . '.');

                continue;
            }

            $order = [$visit, (int) ($r['srno'] ?? 0), $line];
            $items[] = [
                'case' => $case, 'order' => $order,
                'data' => [
                    'case_id' => $case->id, 'employee_id' => $employee, 'due_date' => $visit, 'mode' => $mode,
                    'status' => 'completed', 'outcome' => $outcome, 'remarks' => $remarks ?: null,
                    'promise_date' => $promiseDate, 'promise_amount' => $promiseAmount,
                    'completed_at' => Carbon::parse($visit)->setTime(12, 0), 'created_by' => $user->id,
                ],
                'next' => $next, 'amount' => $amount,
            ];
            $idx = array_key_last($items);
            if (! isset($latest[$case->id]) || $order > $items[$latest[$case->id]]['order']) {
                $latest[$case->id] = $idx;
            }
            $stats['created']++;
            $stats['promises'] += $outcome === 'promise_to_pay' ? 1 : 0;

            if (count($preview) < 15) {
                $preview[] = ['row' => $line, 'loan_no' => $loanNo, 'visit' => $visit, 'mode' => FollowUp::MODES[$mode], 'outcome' => FollowUp::OUTCOMES[$outcome],
                    'next' => $next, 'note' => mb_strimwidth($note, 0, 60, '…')];
            }
        }

        // The latest contact of each loan may schedule the next follow-up (only if that date is still ahead)
        $schedule = [];
        if ($scheduleNext) {
            foreach ($latest as $caseId => $i) {
                $it = $items[$i];
                if ($it['next'] && $it['next'] >= $today && ! isset($pendingExisting[$caseId . '|' . $it['next']])) {
                    $schedule[$caseId] = $it;
                }
            }
            $stats['scheduled'] = count($schedule);
        }
        $stats['loans'] = count($latest);

        if ($commit && $items) {
            DB::transaction(function () use ($items, $latest, $schedule, $user, $today) {
                foreach ($items as $it) {
                    FollowUp::create($it['data']);
                }
                foreach ($schedule as $caseId => $it) {
                    FollowUp::create([
                        'case_id' => $caseId, 'employee_id' => $it['data']['employee_id'], 'due_date' => $it['next'],
                        'mode' => $it['data']['mode'], 'status' => 'pending', 'created_by' => $user->id,
                        'remarks' => $it['data']['outcome'] === 'promise_to_pay' ? 'Promise to pay' . ($it['amount'] ? ' ₹' . number_format($it['amount']) : '') : null,
                    ]);
                }
                // Keep the case in step with its latest contact (same rules as completing a follow-up, never downgrading)
                foreach ($latest as $caseId => $i) {
                    $it = $items[$i];
                    $case = CollectionCase::find($caseId);
                    $updates = [];
                    if (! $case->last_follow_up_on || $case->last_follow_up_on->toDateString() < $it['data']['due_date']) {
                        $updates['last_follow_up_on'] = $it['data']['due_date'];
                    }
                    if ($case->isActive() && $case->status !== 'partially_paid') {
                        if ($it['data']['outcome'] === 'promise_to_pay' && $it['data']['promise_date'] >= $today) {
                            $updates['status'] = 'promised';
                        } elseif ($case->status === 'open') {
                            $updates['status'] = 'in_progress';
                        }
                    }
                    if ($updates) {
                        $case->update($updates);
                    }
                }
            });
        }

        $stats['valid'] = $stats['rows'] - $stats['skipped'];
        usort($problems, fn ($a, $b) => [$a['level'] === 'error' ? 0 : 1, $a['row']] <=> [$b['level'] === 'error' ? 0 : 1, $b['row']]);

        return ['stats' => $stats, 'problems' => array_slice($problems, 0, 200), 'problem_total' => count($problems), 'preview' => $preview];
    }

    // ------------------------------------------------------------------ helpers

    private function key($caseId, string $date, string $mode, string $remarks): string
    {
        return $caseId . '|' . $date . '|' . $mode . '|' . md5($remarks);
    }

    /** Work out the follow-up outcome from the free-text call note. */
    private function outcome(string $note): string
    {
        $n = strtolower($note);
        $has = fn (array $words) => (bool) array_filter($words, fn ($w) => str_contains($n, $w));

        return match (true) {
            $has(['ptp']) => 'promise_to_pay',
            $has(['invalid', 'wrong number', 'number is wrong', 'wrong']) => 'wrong_number',
            $has(['left message', 'call back', 'callback']) => 'callback',
            $has(['not receiving', 'switched off', 'not rachable', 'not reachable', 'out of service', 'incoming is stop',
                'not any answer', 'cut to call', 'busy', 'no answer', 'not picking', 'not responding']) => 'no_answer',
            $has(['refus']) => 'refused',
            $has(['will pay', 'will deposit', 'paid']) => 'paid',
            default => 'other',
        };
    }

    private function mode($v): string
    {
        $v = strtolower(trim((string) $v));

        return match (true) {
            $v === '' => 'call',
            str_contains($v, 'whatsapp') => 'whatsapp',
            str_contains($v, 'sms') => 'sms',
            str_contains($v, 'visit'), str_contains($v, 'field'), str_contains($v, 'home'), str_contains($v, 'office'), str_contains($v, 'resid') => 'visit',
            default => 'call', // MOBILE, PHONE, CALL, TELE ...
        };
    }

    private function empCode($v): string
    {
        $v = strtoupper(trim((string) $v));
        if (preg_match('/^\d+\.0+$/', $v)) {
            $v = explode('.', $v)[0];
        }

        return ltrim($v, '0') === '' && $v !== '' ? '0' : ltrim($v, '0');
    }

    private function loanNo($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^(\d+)(?:\.(\d+))?E\+(\d+)$/i', $v, $m)) {
            return strlen($m[1] . ($m[2] ?? '')) < 12 ? null : sprintf('%.0f', (float) $v);
        }
        if (preg_match('/^\d+\.0+$/', $v)) {
            $v = explode('.', $v)[0];
        }

        return strtoupper(substr($v, 0, 40));
    }

    private function num($v): ?float
    {
        $v = str_replace([',', '₹', ' '], '', (string) $v);

        return $v !== '' && is_numeric($v) ? (float) $v : null;
    }

    private function date($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) { // Excel serial date
            return Carbon::create(1899, 12, 30)->addDays((int) $v)->toDateString();
        }
        $v = preg_replace('/\s+\d{1,2}:\d{2}(:\d{2})?$/', '', $v);
        foreach (['d-M-Y', 'd-m-Y', 'd/m/Y', 'Y-m-d', 'd-M-y', 'd-m-y', 'd/m/y'] as $f) {
            try {
                $d = Carbon::createFromFormat($f, $v);
                if ($d && strcasecmp($d->format($f), $v) === 0) { // case-insensitive: 06-NOV-2026
                    return $d->toDateString();
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }
}
