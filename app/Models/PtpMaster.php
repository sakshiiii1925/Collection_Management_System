<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PtpMaster extends Model
{
    protected $fillable = ['sub_code', 'bank_remark', 'remarks', 'type'];

    /** PTP Master types each role may use: TCO = calling (TC), FOS = field visit (FV); CF (confirmation) codes are shared. */
    public const TYPES_BY_ROLE = ['TCO' => ['TC', 'CF'], 'FOS' => ['FV', 'CF']];

    /** Codes offered when recording a follow-up result. $role null = every type (admins / unknown role). */
    public function scopeForRole(Builder $q, ?string $role): Builder
    {
        $types = self::TYPES_BY_ROLE[strtoupper((string) $role)] ?? array_merge(...array_values(self::TYPES_BY_ROLE));

        return $q->whereIn('type', $types)->orderBy('sub_code')->orderBy('remarks');
    }

    /** Codes for a role grouped by sub code, loaded once per request (many forms on one page). */
    public static function optionsFor(?string $role)
    {
        static $cache = [];

        return $cache[$role ?? '*'] ??= self::forRole($role)->get(['id', 'sub_code', 'remarks', 'type'])
            ->groupBy('sub_code');
    }

    /** Which FollowUp::OUTCOMES bucket a PTP sub code counts as (keeps the existing reports and case status working). */
    public static function outcomeFor(string $subCode): string
    {
        return match (strtoupper(trim($subCode))) {
            'PTP' => 'promise_to_pay',
            'PAID', 'PIGMY' => 'paid',
            'RTP' => 'refused',
            'NC', 'RNR', 'NRR' => 'no_answer',
            'WRONG_CONTACT' => 'wrong_number',
            'CLB', 'LMCB' => 'callback',
            default => 'other',
        };
    }

    /** "NC - BUSY" */
    public function label(): string
    {
        return $this->sub_code . ' - ' . $this->remarks;
    }
}
