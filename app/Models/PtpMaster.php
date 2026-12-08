<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PtpMaster extends Model
{
    protected $fillable = ['sub_code', 'bank_remark', 'remarks', 'type'];
}
