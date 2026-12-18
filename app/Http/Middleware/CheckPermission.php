<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// F3: route guard that reads the RBAC matrix, e.g. ->middleware('perm:exams.manage')
class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!$request->user() || !$request->user()->hasPermission($permission)) {
            abort(403, "Your role does not have the '{$permission}' permission.");
        }
        return $next($request);
    }
}
