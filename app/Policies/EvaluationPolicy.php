<?php

namespace App\Policies;

use App\Models\Evaluation;
use App\Models\Internship;
use App\Models\User;
use App\Policies\Concerns\ResolvesInternshipAccess;
use App\Support\InternshipStatus;

class EvaluationPolicy
{
    use ResolvesInternshipAccess;

    public function view(User $user, Evaluation $evaluation): bool
    {
        return $evaluation->internship !== null && $this->canSeeInternship($user, $evaluation->internship);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'student', 'faculty_supervisor', 'company_mentor']);
    }

    /** Only the assigned, active Company Mentor, and not on a closed placement. */
    public function create(User $user, Internship $internship): bool
    {
        // Evaluations come after the company has verified the placement, and a closed
        // (completed / terminated) or disputed internship is read-only.
        return $this->isAssignedMentor($user, $internship)
            && $internship->mentor_verified_at !== null
            && !in_array($internship->status, [
                InternshipStatus::COMPLETED,
                InternshipStatus::TERMINATED,
                InternshipStatus::DISPUTED,
            ], true);
    }

    public function update(User $user, Evaluation $evaluation): bool
    {
        $mentor = $user->companyMentorProfile;

        return $mentor !== null
            && (int) $evaluation->company_mentor_id === (int) $mentor->id
            && $evaluation->internship?->status !== InternshipStatus::COMPLETED;
    }
}