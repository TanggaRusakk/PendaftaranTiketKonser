<?php

use App\Models\ConcertTicket;
use App\Models\User;
use Illuminate\Support\Str;

function makeTicket(array $overrides = []): ConcertTicket
{
    return ConcertTicket::create(array_merge([
        'booking_code' => 'NEON-2027-'.strtoupper(Str::random(5)),
        'full_name' => 'Citra Lestari',
        'email' => 'citra@example.com',
        'phone' => '081298765432',
        'identity_number' => '3171012345670002',
        'ticket_tier' => 'vip',
        'ticket_price' => 1750000,
        'quantity' => 2,
        'subtotal' => 3500000,
        'tax_amount' => 350000,
        'admin_fee' => 5000,
        'total_price' => 3855000,
        'payment_method' => 'qris',
        'status' => 'CONFIRMED',
    ], $overrides));
}

test('guests are redirected to the login page', function () {
    $response = $this->get('/dashboard');
    $response->assertRedirect('/login');
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get('/dashboard');
    $response->assertStatus(200);
});

test('non-admin users do not see ticket data', function () {
    makeTicket();
    $this->actingAs(User::factory()->create());

    $this->get('/dashboard')->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->where('isAdmin', false)
        ->missing('tickets'));
});

test('admin sees tickets, stats and can filter', function () {
    config(['app.admin_emails' => ['admin@example.com']]);
    makeTicket(['full_name' => 'Citra Lestari']);
    makeTicket(['full_name' => 'Budi Santoso', 'ticket_tier' => 'cat2', 'quantity' => 1, 'total_price' => 445000, 'status' => 'CANCELLED']);
    $this->actingAs(User::factory()->create(['email' => 'Admin@Example.com']));

    $this->get('/dashboard')->assertInertia(fn ($page) => $page
        ->where('isAdmin', true)
        ->has('tickets', 2)
        ->where('stats.orders', 2)
        ->where('stats.tickets', 2)
        ->where('stats.revenue', 3855000));

    $this->get('/dashboard?search=budi')->assertInertia(fn ($page) => $page
        ->has('tickets', 1)
        ->where('tickets.0.full_name', 'Budi Santoso'));
});

test('admin can update status and delete a ticket', function () {
    config(['app.admin_emails' => ['admin@example.com']]);
    $ticket = makeTicket();
    $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));

    $this->put(route('dashboard.tickets.update', $ticket), ['status' => 'CANCELLED'])->assertRedirect();
    expect($ticket->fresh()->status)->toBe('CANCELLED');

    $this->delete(route('dashboard.tickets.destroy', $ticket))->assertRedirect();
    expect(ConcertTicket::find($ticket->id))->toBeNull();
});

test('non-admin cannot update or delete tickets', function () {
    $ticket = makeTicket();
    $this->actingAs(User::factory()->create());

    $this->put(route('dashboard.tickets.update', $ticket), ['status' => 'CANCELLED'])->assertForbidden();
    $this->delete(route('dashboard.tickets.destroy', $ticket))->assertForbidden();
    expect($ticket->fresh()->status)->toBe('CONFIRMED');
});
