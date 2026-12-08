<?php

namespace App\Http\Controllers;

use App\Models\PtpMaster;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\ValidationException;

/** Reports > PTP Master: list, create and download the PTP sub-code / remark master. */
class PtpMasterController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:reports.view', only: ['index']),
            new Middleware('permission:reports.export', only: ['download']),
            new Middleware('permission:ptp_master.create', only: ['store']),
            new Middleware('permission:ptp_master.edit', only: ['edit', 'update']),
        ];
    }

    private function filtered(Request $request)
    {
        return PtpMaster::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $t = '%' . trim($request->search) . '%';
                $q->where(fn ($w) => $w->where('sub_code', 'like', $t)->orWhere('bank_remark', 'like', $t)->orWhere('remarks', 'like', $t));
            })
            ->when($request->filled('type'), fn ($q) => $request->type === '-'
                ? $q->whereNull('type')
                : $q->where('type', $request->type))
            ->when($request->filled('sub_code'), fn ($q) => $q->where('sub_code', $request->sub_code))
            ->orderBy('sub_code')->orderBy('id');
    }

    public function index(Request $request)
    {
        return view('reports.ptp-master', [
            'rows' => $this->filtered($request)->paginate(50)->withQueryString(),
            'count' => $this->filtered($request)->count(),
            'types' => PtpMaster::whereNotNull('type')->distinct()->orderBy('type')->pluck('type'),
            'subCodes' => PtpMaster::distinct()->orderBy('sub_code')->pluck('sub_code'),
        ]);
    }

    /** Validate + normalise the form; refuses an exact duplicate of another entry. */
    private function validated(Request $request, ?PtpMaster $self = null): array
    {
        $data = $request->validate([
            'sub_code' => ['required', 'string', 'max:30'],
            'bank_remark' => ['required', 'string', 'max:255'],
            'remarks' => ['required', 'string', 'max:150'],
            'type' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z]+$/'],
        ]);
        $data = array_map(fn ($v) => is_string($v) ? trim(preg_replace('/\s+/', ' ', $v)) : $v, $data);
        $data['sub_code'] = strtoupper($data['sub_code']);
        $data['type'] = ($data['type'] ?? '') !== '' ? strtoupper($data['type']) : null;

        $exists = PtpMaster::where('sub_code', $data['sub_code'])->where('bank_remark', $data['bank_remark'])
            ->where('remarks', $data['remarks'])
            ->when($self, fn ($q) => $q->where('id', '!=', $self->id))
            ->when($data['type'] === null, fn ($q) => $q->whereNull('type'), fn ($q) => $q->where('type', $data['type']))
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages(['sub_code' => 'This PTP entry already exists.']);
        }

        return $data;
    }

    public function store(Request $request)
    {
        PtpMaster::create($this->validated($request));

        return redirect()->route('reports.ptp-master')->with('success', 'PTP master entry added.');
    }

    public function edit(PtpMaster $ptp)
    {
        return view('reports.ptp-master-edit', [
            'ptp' => $ptp,
            'types' => PtpMaster::whereNotNull('type')->distinct()->orderBy('type')->pluck('type'),
            'subCodes' => PtpMaster::distinct()->orderBy('sub_code')->pluck('sub_code'),
        ]);
    }

    /** List filters to return to after editing, carried in back[...] so they never clash with the form fields. */
    private function back(Request $request): array
    {
        return array_intersect_key((array) $request->input('back', []), array_flip(['search', 'sub_code', 'type', 'page']));
    }

    public function update(Request $request, PtpMaster $ptp)
    {
        $ptp->update($this->validated($request, $ptp));

        return redirect()->route('reports.ptp-master', $this->back($request))->with('success', 'PTP master entry updated.');
    }

    public function download(Request $request)
    {
        $book = new SimpleXlsx('ptp-master', ['Ptp Sub Code', 'Ptp Bank Remark', 'Ptp Remarks', 'Ptp Type'], 30);
        $this->filtered($request)->chunkById(500, function ($chunk) use ($book) {
            foreach ($chunk as $r) {
                $book->addRow([$r->sub_code, $r->bank_remark, $r->remarks, $r->type]);
            }
        });
        $tmp = tempnam(sys_get_temp_dir(), 'ptp');
        $book->save($tmp);

        return response()->download($tmp, 'PTP_Master_' . now()->format('Ymd_His') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
