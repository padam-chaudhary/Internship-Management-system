<?php

namespace App\Policies\Concerns;

use App\Models\Internship;
use App\Models\User;

/**
 * Single source of truth for "is this user connected to this internship, and how?".
 * Every policy goes through here so the rules in docs/security.md §2 cannot drift:
 *   - Student  -> only their own internship
 *   - Faculty  -> only internships where they are the assigned supervisor
 *   - Mentor   -> only internships where they are the assigned (and active) mentor
 *   - Admin    -> everything
 */
trait ResolvesInternshipAccess
{
    protected function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }

    protected function isOwningStudent(User $user, Internship $internship): bool
    {
        if (! $user->hasRole('student')) {
            return false;
        }

        $student = $user->student;

        return $student !== null && (int) $internship->student_id === (int) $student->id;
    }

    protected function isAssignedSupervisor(User $user, Internship $internship): bool
    {
        if (! $user->hasRole('faculty_supervisor')) {
            return false;
        }

        $profile = $user->facultySupervisorProfile;

        return $profile !== null
            && $internship->academic_mentor_id !== null
            && (int) $internship->academic_mentor_id === (int) $profile->id;
    }

    protected function isAssignedMentor(User $user, Internship $internship): bool
    {
        if (! $user->hasRole('company_mentor')) {
            return false;
        }

        $profile = $user->companyMentorProfile;

        return $profile !== null
            && $profile->is_active
            && $internship->company_supervisor_id !== null
            && (int) $internship->company_supervisor_id === (int) $profile->id;
    }

    protected function canSeeInternship(User $user, Internship $internship): bool
    {
        return $this->isAdmin($user)
            || $this->isOwningStudent($user, $internship)
            || $this->isAssignedSupervisor($user, $internship)
            || $this->isAssignedMentor($user, $internship);
    }
}
