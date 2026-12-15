<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Support\StaffGooglePolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleStaffLoginController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        abort_unless(StaffGooglePolicy::enabled(), 404);
        abort_unless(config('services.google.client_id') && config('services.google.client_secret')
            && config('services.google.redirect'), 503);

        $state = Str::random(64);
        $verifier = Str::random(64);
        $request->session()->put('staff_google_oauth', [
            'state' => $state,
            'verifier' => $verifier,
            'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986));
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(StaffGooglePolicy::enabled(), 404);

        $attempt = $request->session()->pull('staff_google_oauth');
        $state = $request->query('state');
        $code = $request->query('code');
        if (! is_array($attempt) || ! is_string($state) || ! is_string($code) || $code === ''
            || $attempt['expires'] < now()->timestamp || ! hash_equals($attempt['state'], $state)) {
            return $this->failed();
        }

        try {
            $token = Http::asForm()->acceptJson()->timeout(10)->withoutRedirecting()
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'redirect_uri' => config('services.google.redirect'),
                    'code_verifier' => $attempt['verifier'],
                ])->throw()->json('access_token');

            if (! is_string($token) || $token === '') {
                return $this->failed();
            }

            // This access token came from the server-side exchange for this login attempt.
            $profile = Http::withToken($token)->acceptJson()->timeout(10)->withoutRedirecting()
                ->get('https://openidconnect.googleapis.com/v1/userinfo')->throw()->json();
        } catch (\Illuminate\Http\Client\HttpClientException $exception) {
            return $this->failed();
        }

        $subject = $profile['sub'] ?? null;
        $email = $profile['email'] ?? null;
        if (! is_string($subject) || $subject === '' || strlen($subject) > 255 || ! is_string($email)
            || ($profile['email_verified'] ?? false) !== true) {
            return $this->failed();
        }
        $email = Str::lower($email);
        $canBindByEmail = Str::endsWith($email, '@gmail.com')
            || (is_string($profile['hd'] ?? null) && $profile['hd'] !== '');

        $session = DB::transaction(function () use ($subject, $email, $canBindByEmail) {
            $accounts = DB::table('staff_google_accounts');
            $candidate = (clone $accounts)->where('google_subject', $subject)->first();
            if (! $candidate && $canBindByEmail) {
                $candidate = (clone $accounts)->whereNull('google_subject')->where('email', $email)->first();
            }
            if (! $candidate) {
                return null;
            }

            $user = User::whereKey($candidate->user_id)->lockForUpdate()->first();
            $account = (clone $accounts)->where('user_id', $candidate->user_id)->lockForUpdate()->first();
            if (! $user || ! $account || $user->status !== 'ACTIVE' || ! StaffGooglePolicy::isStaff($user)
                || $account->session_key !== $candidate->session_key || $account->email !== $email
                || ($account->google_subject !== null && $account->google_subject !== $subject)) {
                return null;
            }
            if ($account->google_subject === null) {
                if (! $canBindByEmail) {
                    return null;
                }
                (clone $accounts)->where('user_id', $user->id)->update([
                    'google_subject' => $subject,
                    'updated_at' => now(),
                ]);
            }
            return [$user, $account->session_key];
        });

        if (! $session) {
            return $this->failed();
        }

        [$user, $key] = $session;
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('staff_google_session', $key);

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    private function failed(): RedirectResponse
    {
        return redirect()->route('login')->withErrors([
            'google' => 'Google sign-in failed. Use the account linked by your Super Admin and try again.',
        ]);
    }
}
