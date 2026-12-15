<?php

namespace App\Http\Middleware;

use App\Support\StaffGooglePolicy;
use Closure;
use Illuminate\Http\Request;

class Token
{
    public function handle(Request $request, Closure $next)
    {
        if (!\Auth::guard('api')->check() || ! StaffGooglePolicy::allowsLegacyApi(\Auth::guard('api')->user())) {
            return response()->json(['message' => 'User not logged in'], 401);
        } else {
            return $next($request);
        }

    }
}
