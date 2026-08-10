<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();

        $default = match (true) {
            \App\Models\FacultySupervisor::where('user_id', $user->id)->exists()
                => route('faculty.dashboard'),

            \App\Models\CompanyMentor::where('user_id', $user->id)->exists()
                // TODO: routes/mentor.php doesn't exist yet (Phase 3).
                // Falls back to the student dashboard view for now so mentor
                // logins don't crash. Remove the Route::has() guard and hardcode
                // route('mentor.dashboard') once that route is built — otherwise
                // this will keep silently falling through even after it exists.
                => Route::has('mentor.dashboard') ? route('mentor.dashboard') : route('dashboard'),

            \App\Models\Student::where('user_id', $user->id)->exists()
                => route('dashboard'),

            default => route('admin.dashboard'),
        };

        return redirect()->intended($default);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}