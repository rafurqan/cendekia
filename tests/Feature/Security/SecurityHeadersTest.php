<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_baseline_security_headers_are_added_to_web_responses(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_is_added_only_for_secure_requests(): void
    {
        Route::get('security-header-probe', fn () => response('ok'));

        $response = $this->get('https://localhost/security-header-probe');

        $response->assertOk();
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_content_security_policy_header_is_added_when_configured(): void
    {
        config()->set('cendekia.security.content_security_policy', "default-src 'self'; object-src 'none'");

        Route::get('security-header-csp-probe', fn () => response('ok'));

        $response = $this->get('/security-header-csp-probe');

        $response->assertOk();
        $response->assertHeader('Content-Security-Policy', "default-src 'self'; object-src 'none'");
    }
}
