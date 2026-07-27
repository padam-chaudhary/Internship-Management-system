<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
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
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Upload / replace the authenticated user's profile photo.
     */
   public function updatePhoto(Request $request): RedirectResponse
{
    \Log::info('=== Photo upload started ===');
    \Log::info('Has file?', ['has_file' => $request->hasFile('photo')]);
 
    if ($request->hasFile('photo')) {
        \Log::info('File details', [
            'original_name' => $request->file('photo')->getClientOriginalName(),
            'mime' => $request->file('photo')->getMimeType(),
            'size_kb' => round($request->file('photo')->getSize() / 1024, 1),
            'is_valid' => $request->file('photo')->isValid(),
        ]);
    }
 
    $validated = $request->validate([
        'photo' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
    ]);
 
    \Log::info('Validation passed');
 
    $user = $request->user();
    \Log::info('User', ['id' => $user->id, 'name' => $user->name]);
 
    if ($user->profile_photo_path) {
        Storage::disk('public')->delete($user->profile_photo_path);
        \Log::info('Old photo deleted', ['old_path' => $user->profile_photo_path]);
    }
 
    $path = $request->file('photo')->store('profile-photos', 'public');
    \Log::info('New file stored', ['path' => $path]);
 
    $saveResult = $user->forceFill(['profile_photo_path' => $path])->save();
    \Log::info('Save result', ['success' => $saveResult]);
 
    $fresh = $user->fresh();
    \Log::info('Fresh value after save', ['profile_photo_path' => $fresh->profile_photo_path]);
 
    \Log::info('=== Photo upload finished ===');
 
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
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}