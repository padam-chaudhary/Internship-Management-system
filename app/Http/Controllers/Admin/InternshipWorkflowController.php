<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\CompletionPreconditionsNotMetException;
use App\Exceptions\InvalidStatusTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignMentorRequest;
use App\Http\Requests\Admin\AssignSupervisorRequest;
use App\Http\Requests\Admin\ChangeInternshipStatusRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ActivityLog;
use App\Models\CompanyMentor;
use App\Models\FacultySupervisor;
use App\Models\FacultySupervisorAssignment;
use App\Models\Internship;
use App\Models\Notification;
use App\Notifications\AssignmentMade;
use App\Notifications\InternshipStatusChanged;
use App\Models\User;
use App\Services\InternshipCompletionService;
use App\Support\InternshipStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin-only lifecycle actions on one internship (docs/architecture.md §8, §11, §13):
 * assign supervisor -> link mentor -> final status change.
 */
class InternshipWorkflowController extends Controller
{
    public function __construct(private readonly InternshipCompletionService $completion)
    {
    }

    /** POST /admin/internships/{internship}/assign-supervisor */
    public function assignSupervisor(AssignSupervisorRequest $request, Internship $internship): JsonResponse
    {
        $this->authorize('assignSupervisor', $internship);

        $supervisor = FacultySupervisor::with('user')->findOrFail($request->validated('faculty_supervisor_id'));

        DB::transaction(function () use ($internship, $supervisor, $request) {
            // Close the previous assignment so history is preserved (docs/database.md).
            FacultySupervisorAssignment::where('internship_id', $internship->id)
                ->whereNull('unassigned_at')
                ->update(['unassigned_at' => now()]);

            FacultySupervisorAssignment::create([
                'internship_id' => $internship->id,
                'faculty_supervisor_id' => $supervisor->id,
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
            ]);

            $internship->academic_mentor_id = $supervisor->id;

            // Docs step 5: assigning a supervisor moves pending_assignment -> in_progress.
            // If a mentor is already linked but has not verified yet, verification comes first.
            if ($internship->status === InternshipStatus::PENDING_ASSIGNMENT) {
                $internship->status = ($internship->company_supervisor_id && !$internship->mentor_verified_at)
                    ? InternshipStatus::PENDING_VERIFICATION
                    : InternshipStatus::IN_PROGRESS;
            }

            $internship->save();
        });

        $internship->loadMissing('student', 'company');

        if ($supervisor->user) {
            Notification::create([
                'notifiable_id' => $supervisor->user->id,
                'notifiable_type' => User::class,
                'type' => 'placement',
                'title' => 'New Student Assigned',
                'body' => "You were assigned as faculty supervisor for {$internship->student?->name}.",
                'related_url' => route('faculty.dashboard') . '#students',
            ]);

        }

        ActivityLog::record(
            $request->user()->id,
            'internship.supervisor_assigned',
            Internship::class,
            $internship->id,
            "Assigned {$supervisor->user?->name} as faculty supervisor for {$internship->student?->name}"
        );

        return ApiResponse::success($this->summary($internship->fresh()), 'Faculty supervisor assigned.');
    }

    /** POST /admin/internships/{internship}/assign-mentor */
    public function assignMentor(AssignMentorRequest $request, Internship $internship): JsonResponse
    {
        $this->authorize('assignMentor', $internship);

        $mentor = CompanyMentor::with('user')->findOrFail($request->validated('company_mentor_id'));

        if (!$mentor->is_active) {
            throw ValidationException::withMessages(['company_mentor_id' => 'This mentor account is deactivated.']);
        }

        // A mentor belongs to one company and can only supervise placements at that company.
        if ($internship->company_id && (int) $mentor->company_id !== (int) $internship->company_id) {
            throw ValidationException::withMessages(['company_mentor_id' => 'This mentor works for a different company than the internship.']);
        }

        $internship->company_supervisor_id = $mentor->id;

        // Docs step 8: a newly linked mentor must verify before the placement is trusted.
        // Re-linking after a dispute reopens verification and clears the dispute flag.
        if ($internship->status === InternshipStatus::DISPUTED) {
            $internship->disputed_at = null;
            $internship->dispute_reason = null;
            $internship->mentor_verified_at = null;
            $internship->status = InternshipStatus::PENDING_VERIFICATION;
        } elseif (
            !$internship->mentor_verified_at
            && in_array($internship->status, [InternshipStatus::PENDING_ASSIGNMENT, InternshipStatus::IN_PROGRESS], true)
        ) {
            $internship->status = InternshipStatus::PENDING_VERIFICATION;
        }

        $internship->save();
        $internship->loadMissing('student', 'company');

        if ($mentor->user) {
            Notification::create([
                'notifiable_id' => $mentor->user->id,
                'notifiable_type' => User::class,
                'type' => 'placement',
                'title' => 'Verification Requested',
                'body' => "Please verify that {$internship->student?->name} is working at {$internship->company?->name}.",
                'related_url' => route('mentor.verify.index'),
            ]);
        }

        ActivityLog::record(
            $request->user()->id,
            'internship.mentor_assigned',
            Internship::class,
            $internship->id,
            "Linked {$mentor->user?->name} as company mentor for {$internship->student?->name}"
        );

        return ApiResponse::success($this->summary($internship->fresh()), 'Company mentor linked.');
    }

    /** GET /admin/internships/{internship}/completion-checklist */
    public function checklist(Internship $internship): JsonResponse
    {
        $this->authorize('changeStatus', $internship);

        return ApiResponse::success($this->completion->checklist($internship));
    }

    /** PATCH /admin/internships/{internship}/status */
    public function updateStatus(ChangeInternshipStatusRequest $request, Internship $internship): JsonResponse
    {
        $this->authorize('changeStatus', $internship);

        $target = $request->validated('status');
        $from = $internship->status;

        if (!in_array($target, InternshipStatus::TRANSITIONS[$from] ?? [], true)) {
            throw new InvalidStatusTransitionException("Cannot change an internship from '{$from}' to '{$target}'.");
        }

        // Only the company mentor can verify a placement. An admin may force the
        // transition, but must give a reason, and mentor_verified_at stays empty so
        // the record never claims a verification the company did not make.
        if (
            $target === InternshipStatus::IN_PROGRESS
            && in_array($from, [InternshipStatus::PENDING_VERIFICATION, InternshipStatus::DISPUTED], true)
            && !$internship->mentor_verified_at
            && !filled($request->input('override_reason'))
        ) {
            throw new InvalidStatusTransitionException(
                'This placement has not been verified by its company mentor. Provide an override reason to activate it anyway.'
            );
        }

        if ($target === InternshipStatus::COMPLETED) {
            $this->assertCanComplete($internship, $request);
        }

        DB::transaction(function () use ($internship, $target) {
            $internship->status = $target;

            if ($target === InternshipStatus::COMPLETED) {
                $internship->completed_at = now();
            }

            if ($target === InternshipStatus::DISPUTED) {
                $internship->disputed_at = $internship->disputed_at ?? now();
            }

            // Reinstating a disputed placement clears the dispute flag.
            if ($internship->getOriginal('status') === InternshipStatus::DISPUTED && $target !== InternshipStatus::DISPUTED) {
                $internship->disputed_at = null;
                $internship->dispute_reason = null;
            }

            $internship->save();
        });

        $internship->loadMissing('student.user', 'academicMentor.user', 'companySupervisor.user', 'company');

        ActivityLog::record(
            $request->user()->id,
            'internship.status_changed',
            Internship::class,
            $internship->id,
            "Status {$from} -> {$target} for {$internship->student?->name}"
            . ($request->filled('override_reason') ? " (admin override: {$request->input('override_reason')})" : '')
            . ($request->filled('reason') ? " — {$request->input('reason')}" : '')
        );

        $this->notifyStatusChange($internship, $target);

        return ApiResponse::success($this->summary($internship), 'Internship status updated.');
    }

    // ------------------------------------------------------------------

    private function assertCanComplete(Internship $internship, ChangeInternshipStatusRequest $request): void
    {
        $check = $this->completion->checklist($internship);

        $overrideReports = $request->boolean('override_reports') && filled($request->input('override_reason'));
        $ok = $overrideReports ? $check['can_complete_with_override'] : $check['can_complete'];

        if ($ok) {
            return;
        }

        $missing = collect($check['items'])
            ->filter(fn($i) => !$i['met'] && ($i['required'] || ($i['key'] === 'weekly_reports' && !$overrideReports)))
            ->pluck('label')
            ->all();

        throw new CompletionPreconditionsNotMetException(
            'This internship does not meet the completion requirements yet.',
            ['status' => $missing]
        );
    }

    private function notifyStatusChange(Internship $internship, string $target): void
    {
        $label = str_replace('_', ' ', $target);
        $recipients = array_filter([
            $internship->student?->user,
            $internship->academicMentor?->user,
            $internship->companySupervisor?->user,
        ]);

        foreach ($recipients as $user) {
            Notification::create([
                'notifiable_id' => $user->id,
                'notifiable_type' => User::class,
                'type' => 'placement',
                'title' => 'Internship Status Changed',
                'body' => "The internship of {$internship->student?->name} is now {$label}.",
                'related_url' => url('/dashboard'),
            ]);
        }

    }

    private function summary(Internship $internship): array
    {
        return [
            'id' => $internship->id,
            'status' => $internship->status,
            'academic_mentor_id' => $internship->academic_mentor_id,
            'company_supervisor_id' => $internship->company_supervisor_id,
            'mentor_verified_at' => $internship->mentor_verified_at?->toIso8601String(),
            'completed_at' => $internship->completed_at?->toIso8601String(),
        ];
    }
}