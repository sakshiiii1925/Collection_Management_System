<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\Employee;

abstract class Controller
{
    /** 403 unless the logged-in user may see this case (FOS/TCO: own cases, Branch Manager: own branches). */
    protected function authorizeCase(CollectionCase $case): void
    {
        abort_unless(
            CollectionCase::visibleTo(auth()->user())->whereKey($case->id)->exists(),
            403,
            'You do not have access to this case.'
        );
    }

    /** The employee record linked to the logged-in user, if any. */
    protected function currentEmployeeId(): ?int
    {
        return Employee::where('user_id', auth()->id())->value('id');
    }
}
