<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Throwable;

/**
 * Accounts are never self-registered for mentors/faculty/imported students: an Admin (or the
 * Job Portal import) creates them with an unusable random password, and the person sets their
 * own through a signed, expiring password-reset link (docs/security.md §1).
 */
class AccountInvitationService
{
    public function send(User $user): bool
    {
        try {
            $status = Password::sendResetLink(['email' => $user->email]);

            return $status === Password::RESET_LINK_SENT;
        } catch (Throwable $e) {
            // A mail outage must not undo account creation; Admin can re-send later.
            Log::channel('integrations')->warning('Invitation e-mail failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
