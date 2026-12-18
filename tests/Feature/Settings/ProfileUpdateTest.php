<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.supabase.url' => 'https://demo.supabase.co',
        'services.supabase.publishable_key' => 'sb_publishable_test',
        'services.supabase.secret_key' => null,
    ]);
});

function supabaseUserFor(User $user): User
{
    $user->forceFill(['supabase_id' => '11111111-2222-3333-4444-555555555555'])->save();
    Http::fake([
        'demo.supabase.co/auth/v1/user' => Http::response(['id' => $user->supabase_id, 'email' => $user->email]),
        'demo.supabase.co/auth/v1/admin/users/*' => Http::response([], 200),
    ]);

    return $user;
}

test('profile page is displayed', function () {
    $this->actingAs(User::factory()->create())->get('/settings/profile')->assertOk();
});

test('password page is displayed', function () {
    $this->actingAs(User::factory()->create())->get('/settings/password')->assertOk();
});

test('name can be updated, email stays with Supabase Auth', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/settings/profile', ['name' => 'Test User', 'email' => 'other@example.com'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/settings/profile');

    $user->refresh();
    expect($user->name)->toBe('Test User')
        ->and($user->email)->not->toBe('other@example.com');
});

test('user can delete their account with a fresh Supabase token', function () {
    $user = supabaseUserFor(User::factory()->create());

    $this->actingAs($user)
        ->delete('/settings/profile', ['access_token' => 'fresh-token'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/admin/users/')); // tanpa secret key
});

test('the Supabase account is deleted too when the secret key is configured', function () {
    config(['services.supabase.secret_key' => 'sb_secret_test']);
    $user = supabaseUserFor(User::factory()->create());

    $this->actingAs($user)->delete('/settings/profile', ['access_token' => 'fresh-token'])->assertRedirect('/');

    Http::assertSent(fn ($request) => $request->method() === 'DELETE'
        && $request->url() === 'https://demo.supabase.co/auth/v1/admin/users/'.$user->supabase_id);
});

test('a token belonging to another Supabase user cannot delete the account', function () {
    $user = User::factory()->create(['supabase_id' => '99999999-2222-3333-4444-555555555555']);
    Http::fake(['demo.supabase.co/auth/v1/user' => Http::response(['id' => '11111111-2222-3333-4444-555555555555'])]);

    $this->actingAs($user)
        ->from('/settings/profile')
        ->delete('/settings/profile', ['access_token' => 'someone-elses-token'])
        ->assertSessionHasErrors('password')
        ->assertRedirect('/settings/profile');

    expect($user->fresh())->not->toBeNull();
});
