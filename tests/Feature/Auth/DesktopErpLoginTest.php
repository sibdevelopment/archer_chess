<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class DesktopErpLoginTest extends TestCase
{
    private const MESSAGE = 'Please use a desktop or laptop computer to log in to the ERP.';
    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';
    private const ANDROID_TABLET = 'Mozilla/5.0 (Linux; Android 14; Tablet) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36';
    private const DESKTOP = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36';
    private const DESKTOP_SITE = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36';

    public function test_mobile_login_pages_show_the_desktop_notice(): void
    {
        foreach ([self::IPHONE, self::ANDROID_TABLET] as $agent) {
            foreach (['/login', '/student/login', '/register'] as $path) {
                $this->withHeader('User-Agent', $agent)->get($path)
                    ->assertForbidden()
                    ->assertSee(self::MESSAGE);
            }
        }
    }

    public function test_mobile_auth_submissions_are_denied_before_validation(): void
    {
        foreach (['/login', '/student/login/store', '/register'] as $path) {
            $this->withHeader('User-Agent', self::IPHONE)->postJson($path)
                ->assertForbidden()
                ->assertJsonPath('message', self::MESSAGE);
        }

        $this->assertGuest();
    }

    public function test_desktop_and_desktop_site_browsers_can_reach_login(): void
    {
        foreach ([self::DESKTOP, self::DESKTOP_SITE] as $agent) {
            foreach (['/login', '/student/login'] as $path) {
                $this->withHeader('User-Agent', $agent)->get($path)->assertOk();
            }
        }
    }
}
