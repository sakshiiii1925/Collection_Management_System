<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The mapping of one product of one FOS: Team Leader, Product Manager, Manager, Telecaller, Finance (see the fos_product_managers migrations). */
class FosProductManager extends Model
{
    /** The mapping fields a product can override; a blank one uses the FOS default in employee_office_details. */
    public const FIELDS = ['team_leader_name', 'product_manager_name', 'manager_name', 'telecaller_name', 'finance_name'];

    protected $fillable = ['employee_id', 'product', 'team_leader_name', 'product_manager_name', 'manager_name', 'telecaller_name', 'finance_name'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
