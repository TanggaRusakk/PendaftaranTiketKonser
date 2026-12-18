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

test('users can logout', function () {
    $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');

    $this->assertGuest();
});
