<?php

namespace App\Http\Controllers;

use App\Models\ConcertTicket;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Dashboard = halaman kelola tiket admin; pengunjung biasa diarahkan ke tiket miliknya.
        if (! $request->user()->isAdmin()) {
            return redirect()->route('tickets.mine');
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tier' => ['nullable', 'in:vip,festival,cat1,cat2'],
            'status' => ['nullable', 'in:CONFIRMED,PENDING,CANCELLED'],
        ]);

        $tickets = ConcertTicket::query()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $like = '%'.strtolower($search).'%';
                $query->where(fn ($q) => $q
                    ->whereRaw('lower(booking_code) like ?', [$like])
                    ->orWhereRaw('lower(full_name) like ?', [$like])
                    ->orWhereRaw('lower(email) like ?', [$like]));
            })
            ->when($filters['tier'] ?? null, fn ($q, $tier) => $q->where('ticket_tier', $tier))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->limit(200) // shortcut: tanpa pagination, ganti ke paginate() kalau data > 200
            ->get();

        $active = ConcertTicket::where('status', '!=', 'CANCELLED');

        return Inertia::render('Dashboard', [
            'isAdmin' => true,
            'tickets' => $tickets,
            'filters' => (object) $filters,
            'stats' => [
                'orders' => ConcertTicket::count(),
                'tickets' => (int) (clone $active)->sum('quantity'),
                'revenue' => (int) (clone $active)->sum('total_price'),
            ],
        ]);
    }

    public function update(Request $request, ConcertTicket $ticket)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $ticket->update($request->validate([
            'status' => ['required', 'in:CONFIRMED,PENDING,CANCELLED'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]));

        return back();
    }

    public function destroy(Request $request, ConcertTicket $ticket)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $ticket->delete();

        return back();
    }
}
