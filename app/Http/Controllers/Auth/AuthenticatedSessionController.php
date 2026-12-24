<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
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

        $user = Auth::user();
        $mentorProfile = \App\Models\CompanyMentor::where('user_id', $user->id)->first();

        if (!$user->is_active || ($mentorProfile && !$mentorProfile->is_active)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Your account has been deactivated. Please contact an administrator.',
            ]);
        }

        $request->session()->regenerate();

        $default = match (true) {
            \App\Models\FacultySupervisor::where('user_id', $user->id)->exists()
            => route('faculty.dashboard'),

            (bool) $mentorProfile
            => route('mentor.dashboard'),

            \App\Models\Student::where('user_id', $user->id)->exists()
            => route('dashboard'),

            $user->hasRole('admin')
            => route('admin.dashboard'),

            default => route('dashboard'),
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