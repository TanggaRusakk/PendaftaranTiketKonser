<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Support\SupabaseAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile');
    }

    /**
     * Update the user's name. Email diubah lewat Supabase Auth dan disalin ke Laravel saat login berikutnya.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     * Browser memverifikasi password lewat Supabase Auth, lalu mengirim access token baru sebagai bukti.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['access_token' => ['required', 'string', 'max:8192']]);

        $user = $request->user();
        $supabaseUser = SupabaseAuth::user($request->input('access_token'));
        if (! $supabaseUser || $supabaseUser['id'] !== $user->supabase_id) {
            throw ValidationException::withMessages(['password' => 'Password salah atau sesi sudah kedaluwarsa.']);
        }

        SupabaseAuth::deleteUser($user->supabase_id);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
