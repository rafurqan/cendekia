<?php

namespace Tests\Feature\Auth;

use App\Contracts\PublishesTemporaryPasswordResetMessages;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;
use Mockery;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response
            ->assertSeeVolt('pages.auth.forgot-password')
            ->assertStatus(200);
    }

    public function test_temporary_password_can_be_requested(): void
    {
        $user = User::factory()->create([
            'must_change_password' => false,
        ]);
        $previousPasswordHash = $user->password;
        $publishedTemporaryPassword = null;

        $user->createToken('api:Test Device', ['api'], now()->addMinutes(120));
        $user->apiRefreshTokens()->create([
            'token_hash' => hash('sha256', 'refresh-token'),
            'device_name' => 'Test Device',
            'expires_at' => now()->addDays(30),
            'last_used_at' => now(),
        ]);

        $publisher = Mockery::mock(PublishesTemporaryPasswordResetMessages::class);
        $publisher->shouldReceive('publish')
            ->once()
            ->withArgs(function (User $publishedUser, string $temporaryPassword) use ($previousPasswordHash, $user, &$publishedTemporaryPassword): bool {
                $this->assertTrue($publishedUser->is($user));
                $this->assertNotSame($previousPasswordHash, $temporaryPassword);
                $this->assertMatchesRegularExpression('/[a-z]/', $temporaryPassword);
                $this->assertMatchesRegularExpression('/[A-Z]/', $temporaryPassword);
                $this->assertMatchesRegularExpression('/[0-9]/', $temporaryPassword);
                $this->assertMatchesRegularExpression('/[^A-Za-z0-9]/', $temporaryPassword);

                $publishedTemporaryPassword = $temporaryPassword;

                return true;
            });
        $this->app->instance(PublishesTemporaryPasswordResetMessages::class, $publisher);

        $component = Volt::test('pages.auth.forgot-password')
            ->set('email', $user->email)
            ->call('sendTemporaryPassword');

        $component
            ->assertHasNoErrors()
            ->assertSet('email', '')
            ->assertSee('Jika email terdaftar, password sementara baru akan segera dikirim ke inbox Anda.');

        $user->refresh();

        $this->assertNotNull($publishedTemporaryPassword);
        $this->assertTrue(Hash::check($publishedTemporaryPassword, $user->password));
        $this->assertTrue($user->must_change_password);
        $this->assertNotNull($user->remember_token);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, $user->apiRefreshTokens()->whereNull('revoked_at')->count());

        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'auth.password_reset_requested',
            'subject_type' => 'user',
            'subject_id' => $user->id,
        ]);
    }

    public function test_temporary_password_request_keeps_response_generic_for_unknown_email(): void
    {
        $publisher = Mockery::mock(PublishesTemporaryPasswordResetMessages::class);
        $publisher->shouldNotReceive('publish');
        $this->app->instance(PublishesTemporaryPasswordResetMessages::class, $publisher);

        Volt::test('pages.auth.forgot-password')
            ->set('email', 'tidak-terdaftar@example.com')
            ->call('sendTemporaryPassword')
            ->assertHasNoErrors()
            ->assertSet('email', '')
            ->assertSee('Jika email terdaftar, password sementara baru akan segera dikirim ke inbox Anda.');
    }

    public function test_temporary_password_request_is_rate_limited_briefly(): void
    {
        $user = User::factory()->create();
        $publisher = Mockery::mock(PublishesTemporaryPasswordResetMessages::class);
        $publisher->shouldReceive('publish')->once();
        $this->app->instance(PublishesTemporaryPasswordResetMessages::class, $publisher);

        Volt::test('pages.auth.forgot-password')
            ->set('email', $user->email)
            ->call('sendTemporaryPassword')
            ->assertHasNoErrors();

        Volt::test('pages.auth.forgot-password')
            ->set('email', $user->email)
            ->call('sendTemporaryPassword')
            ->assertHasErrors(['email']);
    }
}
