<?php

namespace App\Policies;

use App\Models\Internship;
use App\Models\Report;
use App\Models\User;
use App\Policies\Concerns\ResolvesInternshipAccess;
use App\Support\InternshipStatus;
use App\Support\ReportStatus;

/**
 * Policy for the `reports` model (docs call this table `weekly_reports`).
 */
class WeeklyReportPolicy
{
    use ResolvesInternshipAccess;

    private const EDITABLE_STATUSES = [ReportStatus::SUBMITTED, ReportStatus::NEEDS_REVISION];

    public function view(User $user, Report $report): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        if ($user->hasRole('student') && (int) $report->user_id === (int) $user->id) {
            return true;
        }

        $internship = $report->internship;

        return $internship !== null
            && ($this->isAssignedSupervisor($user, $internship) || $this->isAssignedMentor($user, $internship));
    }

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'student', 'faculty_supervisor', 'company_mentor']);
    }

    /** Student submits a report for their own, in-progress internship. */
    public function submit(User $user, Internship $internship): bool
    {
        return $this->isOwningStudent($user, $internship)
            && in_array($internship->status, [InternshipStatus::IN_PROGRESS, InternshipStatus::PENDING_VERIFICATION], true);
    }

    /** Student edits their own report until it has been reviewed. */
    public function update(User $user, Report $report): bool
    {
        $internship = $report->internship;

        return $user->hasRole('student')
            && (int) $report->user_id === (int) $user->id
            && $internship !== null
            && in_array($internship->status, [InternshipStatus::IN_PROGRESS, InternshipStatus::PENDING_VERIFICATION], true)
            && in_array($report->status, self::EDITABLE_STATUSES, true);
    }

    /** Faculty Supervisor reviews / gives feedback — only for their assigned students. */
    public function review(User $user, Report $report): bool
    {
        return $report->internship !== null
            && !$report->internship->isReadOnly()
            && $this->isAssignedSupervisor($user, $report->internship);
    }
}