<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $student = $user->student ?? null;

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        // Program / Student ID are only ever writable for external students —
        // job-portal-sourced students never send these fields (see
        // ProfileUpdateRequest::rules()), so this only fires when relevant.
        if ($student && $student->isExternal() && isset($validated['student_code'])) {
            $student->update([
                'student_code' => $validated['student_code'],
                'program' => $validated['program'] ?? $student->program,
            ]);
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Upload / replace the authenticated user's profile photo.
     */
    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $oldPath = $user->profile_photo_path;

        $path = $request->file('photo')->store('profile-photos', 'public');

        $user->forceFill(['profile_photo_path' => $path])->save();

        // Delete the old file only after the new one is stored and saved.
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return Redirect::route('profile.edit')->with('status', 'photo-updated');
    }

    /**
     * Remove the authenticated user's profile photo (revert to initials avatar).
     */
    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
            $user->forceFill(['profile_photo_path' => null])->save();
        }

        return Redirect::route('profile.edit')->with('status', 'photo-removed');
    }

    /**
     * Deactivate the user's account instead of deleting it.
     * Records are never deleted (docs/architecture.md); the account is flagged
     * for admin review and the user is logged out.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->forceFill(['deactivation_requested_at' => now()])->save();

        ActivityLog::record(
            $user->id,
            'user.deactivation_requested',
            User::class,
            $user->id,
            "Account deactivation requested by {$user->email}"
        );

        foreach (User::role('admin')->get() as $admin) {
            Notification::create([
                'notifiable_id'   => $admin->id,
                'notifiable_type' => User::class,
                'type'            => 'system',
                'title'           => 'Account Deactivation Requested',
                'body'            => "{$user->name} ({$user->email}) requested account deactivation.",
                'related_url'     => route('admin.dashboard'),
            ]);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')->with('status', 'deactivation-requested');
    }
}