<?php

namespace App\Http\Middleware;

use App\Support\StaffGooglePolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffGoogleSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! StaffGooglePolicy::enabled() || ! ($user = Auth::user())
            || StaffGooglePolicy::isStudent($user) || StaffGooglePolicy::isSuperAdmin($user)) {
            return $next($request);
        }

        $key = $request->session()->get('staff_google_session');
        if (is_string($key) && $user->status === 'ACTIVE' && StaffGooglePolicy::isStaff($user)
            && DB::table('staff_google_accounts')->where('user_id', $user->getKey())
                ->where('session_key', $key)->whereNotNull('google_subject')->exists()) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['message' => 'Sign in with your linked Google account.'], 401)
            : redirect()->route('login')->withErrors(['google' => 'Sign in with your linked Google account.']);
    }
}
