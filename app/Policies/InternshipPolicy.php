<?php

namespace App\Policies;

use App\Models\Internship;
use App\Models\User;
use App\Policies\Concerns\ResolvesInternshipAccess;

class InternshipPolicy
{
    use ResolvesInternshipAccess;

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'student', 'faculty_supervisor', 'company_mentor']);
    }

    public function view(User $user, Internship $internship): bool
    {
        return $this->canSeeInternship($user, $internship);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, Internship $internship): bool
    {
        return $this->isAdmin($user) && !$this->isLocked($internship);
    }

    public function changeStatus(User $user, Internship $internship): bool
    {
        return $this->isAdmin($user);
    }

    public function assignSupervisor(User $user, Internship $internship): bool
    {
        return $this->isAdmin($user) && !$this->isLocked($internship);
    }

    public function assignMentor(User $user, Internship $internship): bool
    {
        return $this->isAdmin($user) && !$this->isLocked($internship);
    }

    /** Company Mentor confirms/disputes that the student is really working there. */
    public function verify(User $user, Internship $internship): bool
    {
        return $this->isAssignedMentor($user, $internship);
    }

    /** Faculty Supervisor "ready for completion" recommendation. */
    public function recommendCompletion(User $user, Internship $internship): bool
    {
        return $this->isAssignedSupervisor($user, $internship) && !$this->isLocked($internship);
    }

    public function giveFeedback(User $user, Internship $internship): bool
    {
        return $this->isAssignedSupervisor($user, $internship) && !$this->isLocked($internship);
    }

    /** Completed / terminated records are read-only (docs/architecture.md §13). */
    private function isLocked(Internship $internship): bool
    {
        return in_array($internship->status, ['completed', 'terminated'], true);
    }
}