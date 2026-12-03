<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The demo has no passwords. A team member is picked in the header and kept in the session,
 * so the audit log has a real authenticated actor to record.
 */
class ActingAs
{
    public function handle(Request $request, Closure $next)
    {
        $id = $request->session()->get('acting_as') ?? User::query()->orderBy('id')->value('id');

        if ($id !== null) {
            Auth::loginUsingId($id);
        }

        return $next($request);
    }
}
