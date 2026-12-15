<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StaffGoogleLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'services.google.enabled' => true,
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'https://dev.archerchessacademy.com/auth/google/callback',
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('email');
            $table->string('mobile')->nullable();
            $table->string('device_id')->nullable();
            $table->string('status')->default('ACTIVE');
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        require_once database_path('migrations/2023_08_15_165611_create_permission_tables.php');
        (new \CreatePermissionTables())->up();
        (require database_path('migrations/2026_12_11_120000_create_staff_google_accounts_table.php'))->up();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Route::middleware(['web', 'auth'])->get('/test/staff-google-session', fn () => response()->noContent());
    }

    public function test_linked_staff_can_sign_in_by_google_and_revocation_ends_the_session(): void
    {
        $coach = $this->user('Coach');
        $this->link($coach);
        $this->fakeGoogle();
        $response = $this->get(route('google.staff.redirect'));
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $params);
        $this->assertSame('S256', $params['code_challenge_method']);

        $this->get(route('google.staff.callback', ['state' => $params['state'], 'code' => 'test-code']))
            ->assertRedirect('/admin/dashboard/dashboard')
            ->assertSessionHas('staff_google_session', 'link-key');
        $this->assertAuthenticatedAs($coach);
        $this->assertDatabaseHas('staff_google_accounts', ['user_id' => $coach->id, 'google_subject' => 'subject-1']);
        $this->get('/test/staff-google-session')->assertNoContent();
        DB::table('staff_google_accounts')->where('user_id', $coach->id)->delete();
        $this->get('/test/staff-google-session')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_wrong_state_is_rejected_before_contacting_google(): void
    {
        Http::fake();
        $this->get(route('google.staff.redirect'));
        $this->get(route('google.staff.callback', ['state' => 'wrong', 'code' => 'test-code']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('google');
        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_staff_login_screen_exposes_google_and_keeps_super_admin_entry(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee(route('google.staff.redirect'))
            ->assertSee('Super Admin password sign-in');
    }

    public function test_deactivation_rotates_the_session_key_even_if_staff_is_reactivated(): void
    {
        $coach = $this->user('Coach');
        $this->link($coach, 'subject-1');
        $coach->update(['status' => 'INACTIVE']);
        $coach->update(['status' => 'ACTIVE']);
        $this->actingAs($coach)->withSession(['staff_google_session' => 'link-key'])
            ->get('/test/staff-google-session')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_unlinked_and_mismatched_google_accounts_cannot_sign_in(): void
    {
        $this->fakeGoogle();
        $this->attemptGoogle()->assertSessionHasErrors('google');
        $this->link($this->user('Coach'), 'different-subject');
        $this->attemptGoogle()->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_super_admin_can_assign_a_google_account_but_other_staff_cannot(): void
    {
        $super = $this->user('SuperAdmin');
        $coach = $this->user('Coach');
        $admin = $this->user('Admin');
        $this->link($admin, 'admin-subject');
        $url = route('staff-google-accounts.update', $coach->id);

        $this->actingAs($admin)->withSession(['staff_google_session' => 'link-key'])
            ->put($url, ['google_email' => 'other@gmail.com'])->assertForbidden();
        $this->actingAs($super)
            ->put($url, ['google_email' => ' Coach.Test@Gmail.com '])->assertRedirect();
        $this->assertDatabaseHas('staff_google_accounts', ['user_id' => $coach->id, 'email' => 'coach.test@gmail.com']);
        $this->get(route('staff-google-accounts.index'))->assertOk()->assertSee('coach.test@gmail.com');
        $this->delete(route('staff-google-accounts.destroy', $coach->id))->assertRedirect();
        $this->assertDatabaseMissing('staff_google_accounts', ['user_id' => $coach->id]);
    }

    public function test_staff_password_login_is_blocked_and_super_admin_password_login_remains_available(): void
    {
        $coach = $this->user('Coach');
        $super = $this->user('SuperAdmin');
        $this->post(route('login'), ['email' => $coach->email, 'password' => 'test-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post(route('login'), ['email' => $super->email, 'password' => 'test-password'])
            ->assertRedirect('/admin/dashboard/dashboard');
        $this->assertAuthenticatedAs($super);
    }

    public function test_student_login_rejects_staff_and_still_accepts_students(): void
    {
        $coach = $this->user('Coach', '1111111111');
        $student = $this->user('Student', '2222222222');
        $this->post(route('student.login.store'), ['mobile' => $coach->mobile, 'password' => 'test-password']);
        $this->assertGuest();
        $this->post(route('student.login.store'), ['mobile' => $student->mobile, 'password' => 'test-password'])
            ->assertRedirect('/admin/student-dashboard');
        $this->assertAuthenticatedAs($student);
    }

    private function user(string $role, ?string $mobile = null): User
    {
        $user = User::create([
            'first_name' => $role,
            'email' => strtolower($role) . '@example.test',
            'status' => 'ACTIVE',
            'password' => Hash::make('test-password'),
            'mobile' => $mobile,
            'device_id' => 'test-password',
        ]);
        $user->assignRole(Role::findOrCreate($role, 'web'));
        return $user;
    }

    private function link(User $user, ?string $subject = null): void
    {
        DB::table('staff_google_accounts')->insert([
            'user_id' => $user->id,
            'email' => strtolower($user->first_name) . '.test@gmail.com',
            'google_subject' => $subject,
            'session_key' => 'link-key',
        ]);
    }

    private function fakeGoogle(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'mock-token']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'subject-1',
                'email' => 'coach.test@gmail.com',
                'email_verified' => true,
            ]),
        ]);
    }

    private function attemptGoogle()
    {
        $response = $this->get(route('google.staff.redirect'));
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $params);
        return $this->get(route('google.staff.callback', ['state' => $params['state'], 'code' => 'test-code']));
    }
}
