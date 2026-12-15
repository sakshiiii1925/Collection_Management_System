<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Product Manager limits: no Daily Collection List; Follow-ups is just "Customer Visit Response" (fos.responses); the follow-up pages redirect there. */
class ProductManagerVisitResponseOnly
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->hasRole('Product Manager') && !$user->hasAnyRole(['Super Admin', 'Agency Owner'])) {
            if ($request->routeIs('collections.daily*')) {
                return redirect()->route('fos.product-collection');
            }
            if ($request->routeIs('follow-ups.*') && !$request->routeIs('follow-ups.feedback.download')) {
                return redirect()->route('fos.responses');
            }
        }

        return $next($request);
    }
}
