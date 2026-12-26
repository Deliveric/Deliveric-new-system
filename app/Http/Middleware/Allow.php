<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Usage: ->middleware('allow') — resolves "<resource>.view" for GET, "<resource>.manage" otherwise. */
class Allow
{
    public function handle(Request $request, Closure $next)
    {
        $res = $request->route('resource');
        if ($res) {
            abort_unless(config("deliveric.resources.$res"), 404);
            $perm = $res . ($request->isMethod('GET') ? '.view' : '.manage');
            // create/edit forms are GET but need manage rights
            if ($request->isMethod('GET') && ($request->route()->getName() !== 'crud.index')) {
                $perm = $res . '.manage';
            }
            abort_unless($request->user()?->allowed($perm), 403, 'You do not have permission for this.');
        }
        return $next($request);
    }
}
