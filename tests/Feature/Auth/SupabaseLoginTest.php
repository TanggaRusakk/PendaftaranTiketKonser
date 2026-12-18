<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

const SUPABASE_ID = '11111111-2222-3333-4444-555555555555';

beforeEach(function () {
    config([
        'services.supabase.url' => 'https://demo.supabase.co',
        'services.supabase.publishable_key' => 'sb_publishable_test',
    ]);
});

function fakeSupabaseUser(array $overrides = [], int $status = 200): void
{
    Http::fake([
        'demo.supabase.co/auth/v1/user' => Http::response(array_merge([
            'id' => SUPABASE_ID,
            'email' => 'Budi@Example.com',
            'email_confirmed_at' => '2026-12-18T00:00:00Z',
            'user_metadata' => ['name' => 'Budi Santoso'],
        ], $overrides), $status),
    ]);
}

test('login and register pages render', function () {
    $this->get('/login')->assertInertia(fn ($page) => $page->component('auth/Login'));
    $this->get('/register')->assertInertia(fn ($page) => $page->component('auth/Register'));
});

test('a verified Supabase token creates the Laravel user and logs in', function () {
    fakeSupabaseUser();

    $this->post('/auth/supabase', ['access_token' => 'valid-token'])->assertRedirect('/dashboard');

    $user = User::firstWhere('supabase_id', SUPABASE_ID);
    expect($user->email)->toBe('budi@example.com')
        ->and($user->name)->toBe('Budi Santoso')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->password)->toBeNull();
    $this->assertAuthenticatedAs($user);

    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer valid-token')
        && $request->hasHeader('apikey', 'sb_publishable_test'));
});

test('an existing account from before Supabase Auth is linked by its email', function () {
    $old = User::factory()->create(['email' => 'budi@example.com', 'name' => 'Nama Lama']);
    fakeSupabaseUser();

    $this->post('/auth/supabase', ['access_token' => 'valid-token'])->assertRedirect('/dashboard');

    expect($old->fresh()->supabase_id)->toBe(SUPABASE_ID)
        ->and($old->fresh()->name)->toBe('Nama Lama')
        ->and(User::count())->toBe(1);
    $this->assertAuthenticatedAs($old);
});

test('an invalid or expired token is rejected', function () {
    fakeSupabaseUser(['msg' => 'invalid JWT'], 401);

    $this->post('/auth/supabase', ['access_token' => 'bad-token'])->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('an unconfirmed email cannot log in', function () {
    fakeSupabaseUser(['email_confirmed_at' => null]);

    $this->post('/auth/supabase', ['access_token' => 'valid-token'])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('an email already linked to another Supabase account is refused', function () {
    User::factory()->create(['email' => 'budi@example.com', 'supabase_id' => '99999999-2222-3333-4444-555555555555']);
    fakeSupabaseUser();

    $this->post('/auth/supabase', ['access_token' => 'valid-token'])->assertSessionHasErrors('email');

    $this->assertGuest();
});

// ===== Cadangan saat email konfirmasi Supabase gagal terkirim =====

function fakeSignup(int $status, array $body, int $adminStatus = 200): void
{
    Http::fake([
        'demo.supabase.co/auth/v1/signup*' => Http::response($body, $status),
        'demo.supabase.co/auth/v1/admin/users' => Http::response(['id' => SUPABASE_ID, 'email' => 'budi@example.com'], $adminStatus),
    ]);
}

$registration = ['name' => 'Budi Santoso', 'email' => 'budi@example.com', 'password' => 'rahasia-123'];

test('when Supabase cannot send the confirmation email, the account is created without it', function () use ($registration) {
    config(['services.supabase.secret_key' => 'sb_secret_test']);
    fakeSignup(500, ['code' => 500, 'error_code' => 'unexpected_failure', 'msg' => 'Error sending confirmation email']);

    $this->from('/register')->post('/auth/supabase/register-without-email', $registration)
        ->assertSessionHasNoErrors()
        ->assertRedirect('/register');

    Http::assertSent(fn ($request) => $request->url() === 'https://demo.supabase.co/auth/v1/admin/users'
        && $request['email_confirm'] === true
        && $request['user_metadata']['email_unverified'] === true
        && $request->hasHeader('apikey', 'sb_secret_test'));
});

test('no fallback account is created while email can be sent', function () use ($registration) {
    config(['services.supabase.secret_key' => 'sb_secret_test']);
    fakeSignup(200, ['id' => SUPABASE_ID]);

    $this->post('/auth/supabase/register-without-email', $registration)->assertSessionHasErrors(['status' => 'confirmation_sent']);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/admin/users'));
});

test('without the secret key the fallback reports the mail problem instead of failing silently', function () use ($registration) {
    config(['services.supabase.secret_key' => null]);
    fakeSignup(500, ['msg' => 'Error sending confirmation email']);

    $this->post('/auth/supabase/register-without-email', $registration)->assertSessionHasErrors('email');
});

test('an account made without email confirmation cannot take over an existing account or become admin', function () {
    config(['app.admin_emails' => ['budi@example.com']]);
    User::factory()->create(['email' => 'budi@example.com']);
    fakeSupabaseUser(['user_metadata' => ['name' => 'Budi', 'email_unverified' => true]]);

    $this->post('/auth/supabase', ['access_token' => 'valid-token'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('a new account made without email confirmation logs in but is not verified', function () {
    config(['app.admin_emails' => ['budi@example.com']]);
    fakeSupabaseUser(['user_metadata' => ['name' => 'Budi', 'email_unverified' => true]]);

    $this->post('/auth/supabase', ['access_token' => 'valid-token'])->assertRedirect('/dashboard');

    $user = User::firstWhere('supabase_id', SUPABASE_ID);
    expect($user->email_verified_at)->toBeNull()
        ->and($user->isAdmin())->toBeFalse();
});

test('users can logout', function () {
    $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');

    $this->assertGuest();
});
