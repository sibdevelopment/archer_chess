<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireDesktopErpLogin
{
    private const MESSAGE = 'Please use a desktop or laptop computer to log in to the ERP.';

    public function handle(Request $request, Closure $next): Response
    {
        // This is a browser compatibility policy, not device verification.
        if (! preg_match('/Android|iPhone|iPad|iPod|Mobile|Windows Phone|BlackBerry|BB10|Opera Mini|Kindle|Silk/i', $request->userAgent() ?? '')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => self::MESSAGE], 403);
        }

        return response()->view('Admin.Auth.desktop-required', ['message' => self::MESSAGE], 403);
    }
}
