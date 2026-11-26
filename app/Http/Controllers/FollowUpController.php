<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\FollowUp;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class FollowUpController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:followups.view', only: ['index']),
            new Middleware('permission:followups.create', only: ['store']),
            new Middleware('permission:followups.edit', only: ['complete', 'cancel']),
        ];
    }

    public function index(Request $request)
    {
        $tab = $request->get('tab', 'overdue');
        $visible = CollectionCase::visibleTo($request->user())->select('id');

        $base = FollowUp::query()->whereIn('case_id', $visible)
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->employee_id));

        $counts = [
            'overdue' => (clone $base)->overdue()->count(),
            'today' => (clone $base)->dueToday()->count(),
            'upcoming' => (clone $base)->pending()->whereDate('due_date', '>', today())->count(),
            'completed' => (clone $base)->where('status', 'completed')->count(),
        ];

        $followUps = (clone $base)
            ->with(['case', 'employee'])
            ->when($tab === 'overdue', fn ($q) => $q->overdue()->orderBy('due_date'))
            ->when($tab === 'today', fn ($q) => $q->dueToday())
            ->when($tab === 'upcoming', fn ($q) => $q->pending()->whereDate('due_date', '>', today())->orderBy('due_date'))
            ->when($tab === 'completed', fn ($q) => $q->where('status', 'completed')->latest('completed_at'))
            ->when($tab === 'all', fn ($q) => $q->latest('due_date'))
            ->paginate(20)
            ->withQueryString();

        return view('followups.index', [
            'followUps' => $followUps,
            'tab' => $tab,
            'counts' => $counts,
            'staff' => Employee::ofType(['FOS', 'TCO'])->orderBy('name_as_per_aadhaar')->get(['id', 'name_as_per_aadhaar']),
        ]);
    }

    /** Schedule a follow-up on a case. */
    public function store(Request $request, CollectionCase $case)
    {
        $this->authorizeCase($case);

        $data = $request->validate([
            'due_date' => ['required', 'date', 'after_or_equal:today'],
            'mode' => ['required', Rule::in(array_keys(FollowUp::MODES))],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        // Default the owner: the caller if they're FOS/TCO, else whoever the case is allocated to
        $data['employee_id'] = $data['employee_id']
            ?? $this->currentEmployeeId()
            ?? $case->currentAllocations()->orderByRaw("role_type = 'FOS' desc")->value('employee_id');

        $case->followUps()->create($data + ['status' => 'pending', 'created_by' => $request->user()->id]);

        return back()->with('success', 'Follow-up scheduled.');
    }

    /** Record the result of a follow-up; optionally schedule the next one. */
    public function complete(Request $request, FollowUp $followUp)
    {
        $this->authorizeCase($followUp->case);
        abort_unless($followUp->status === 'pending', 422, 'This follow-up is already closed.');

        $data = $request->validate([
            'outcome' => ['required', Rule::in(array_keys(FollowUp::OUTCOMES))],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'promise_date' => ['nullable', 'required_if:outcome,promise_to_pay', 'date', 'after_or_equal:today'],
            'promise_amount' => ['nullable', 'required_if:outcome,promise_to_pay', 'numeric', 'min:1'],
            'next_due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $followUp->update([
            'status' => 'completed',
            'outcome' => $data['outcome'],
            'remarks' => $data['remarks'] ?? $followUp->remarks,
            'promise_date' => $data['outcome'] === 'promise_to_pay' ? $data['promise_date'] : null,
            'promise_amount' => $data['outcome'] === 'promise_to_pay' ? $data['promise_amount'] : null,
            'completed_at' => now(),
        ]);

        $case = $followUp->case;
        $updates = ['last_follow_up_on' => today()];
        if ($case->isActive() && $case->status !== 'partially_paid') {
            $updates['status'] = $data['outcome'] === 'promise_to_pay' ? 'promised' : 'in_progress';
        }
        $case->update($updates);

        if (! empty($data['next_due_date'])) {
            $case->followUps()->create([
                'employee_id' => $followUp->employee_id,
                'due_date' => $data['next_due_date'],
                'mode' => $followUp->mode,
                'status' => 'pending',
                'created_by' => $request->user()->id,
            ]);
        }

        return back()->with('success', 'Follow-up recorded.');
    }

    public function cancel(FollowUp $followUp)
    {
        $this->authorizeCase($followUp->case);
        abort_unless($followUp->status === 'pending', 422, 'This follow-up is already closed.');

        $followUp->update(['status' => 'cancelled']);

        return back()->with('success', 'Follow-up cancelled.');
    }
}
