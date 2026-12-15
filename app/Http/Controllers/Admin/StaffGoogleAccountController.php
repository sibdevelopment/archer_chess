<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\StaffGooglePolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffGoogleAccountController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeSuperAdmin($request);

        $search = $request->validate(['search' => 'nullable|string|max:100'])['search'] ?? '';
        $staff = User::query()
            ->leftJoin('staff_google_accounts as google', 'google.user_id', '=', 'users.id')
            ->whereHas('roles')
            ->whereDoesntHave('roles', fn ($query) => $query->whereIn('name', ['SuperAdmin', 'Student']))
            ->when($search !== '', fn ($query) => $query->where(function ($fields) use ($search) {
                $fields->where('users.first_name', 'like', '%' . $search . '%')
                    ->orWhere('users.last_name', 'like', '%' . $search . '%')
                    ->orWhere('users.email', 'like', '%' . $search . '%');
            }))
            ->with('roles')
            ->orderBy('users.first_name')
            ->orderBy('users.id')
            ->paginate(25, ['users.*', 'google.email as linked_google_email', 'google.google_subject as linked_google_subject'])
            ->withQueryString();

        return view('Admin.StaffGoogleAccounts.index', compact('staff', 'search'));
    }

    public function update(Request $request, int $staffId)
    {
        $this->authorizeSuperAdmin($request);
        $email = $request->input('google_email');
        if (is_string($email)) {
            $request->merge(['google_email' => Str::lower(trim($email))]);
        }
        $email = $request->validate([
            'google_email' => ['required', 'string', 'email', 'max:254', Rule::unique('staff_google_accounts', 'email')->ignore($staffId, 'user_id')],
        ])['google_email'];

        $changed = DB::transaction(function () use ($email, $staffId) {
            $this->lockStaff($staffId);
            $account = DB::table('staff_google_accounts')->where('user_id', $staffId)->first();
            if ($account?->email === $email) {
                return false;
            }

            DB::table('staff_google_accounts')->updateOrInsert(['user_id' => $staffId], [
                'email' => $email,
                'google_subject' => null,
                'session_key' => (string) Str::uuid(),
                'created_at' => $account?->created_at ?? now(),
                'updated_at' => now(),
            ]);
            return true;
        });
        if ($changed) {
            Log::notice('Staff Google account linked or replaced', ['actor_id' => $request->user()->id, 'staff_id' => $staffId]);
        }

        return back()->with('google_status', $changed ? 'Google account saved.' : 'Google account was already linked.');
    }

    public function destroy(Request $request, int $staffId)
    {
        $this->authorizeSuperAdmin($request);
        DB::transaction(function () use ($staffId) {
            $this->lockStaff($staffId);
            DB::table('staff_google_accounts')->where('user_id', $staffId)->delete();
        });
        Log::notice('Staff Google account removed', ['actor_id' => $request->user()->id, 'staff_id' => $staffId]);

        return back()->with('google_status', 'Google access revoked.');
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless(StaffGooglePolicy::isSuperAdmin($request->user()) && $request->user()->status === 'ACTIVE', 403);
    }

    private function lockStaff(int $staffId): void
    {
        $user = User::whereKey($staffId)->lockForUpdate()->firstOrFail();
        abort_unless(StaffGooglePolicy::isStaff($user), 404);
    }
}
