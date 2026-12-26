<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Usage: ->middleware('can-do:shipments.view') */
class CanDo
{
    public function handle(Request $request, Closure $next, string $perm)
    {
        abort_unless($request->user()?->allowed($perm), 403, 'You do not have permission for this.');
        return $next($request);
    }
}
