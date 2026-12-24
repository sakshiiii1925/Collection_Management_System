<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Lets only one request at a time create or approve collection receipts, so two users cannot get the same
 * receipt number or together go over a case's balance.
 */
class LockCollections
{
    public const KEY = 'collection-receipts';

    public function handle(Request $request, Closure $next, int $wait = 15)
    {
        // held long enough for a large import file; released as soon as the request ends
        $lock = Cache::lock(self::KEY, 900);

        try {
            $lock->block($wait);
        } catch (LockTimeoutException) {
            return back()->withInput()->with('access_denied', 'Another collection is being saved. Please try again in a moment.')
                ->withErrors(['receipt' => 'Another collection is being saved. Please try again in a moment.']);
        }

        try {
            // route models were loaded before the lock: read them again
            foreach ($request->route()->parameters() as $value) {
                if ($value instanceof Model) {
                    $value->refresh();
                }
            }

            return $next($request);
        } finally {
            $lock->release();
        }
    }
}
