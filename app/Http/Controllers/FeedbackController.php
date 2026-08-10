<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\Feedback;
use App\Models\FeedbackRequest;
use App\Models\Internship;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $studentId = $user->student->id ?? null;

        $internship = Internship::with(['academicMentor', 'companySupervisor'])
            ->where('student_id', $studentId)
            ->latest('start_date')
            ->first();

        $remarks = collect();
        $competencies = [];
        $pendingRequests = collect();
        $reviewers = [];

        if ($internship) {
            $remarks = Feedback::where('internship_id', $internship->id)
                ->with('reviewer')
                ->latest()
                ->get()
                ->map(function ($f) {
                    $isFaculty = $f->reviewer_type === 'faculty_supervisor';

                    return [
                        'name'   => $f->reviewer->name ?? 'Unknown Reviewer',
                        'role'   => $isFaculty ? 'Faculty Supervisor' : 'Company Mentor',
                        'tag'    => $isFaculty ? 'FACULTY' : 'MENTOR',
                        'avatar' => str_replace(' ', '+', $f->reviewer->name ?? 'User'),
                        'quote'  => $f->comment,
                        'rating' => $f->rating ?? 0,
                        'date'   => $f->created_at->format('M d, Y'),
                    ];
                });

            $latestEvaluation = Evaluation::where('internship_id', $internship->id)
                ->latest('submitted_at')
                ->first();

            if ($latestEvaluation && is_array($latestEvaluation->criteria)) {
                foreach ($latestEvaluation->criteria as $label => $score) {
                    $value = (int) round((min(5, max(0, (float) $score)) / 5) * 100);
                    $competencies[] = [
                        'label' => ucwords(str_replace('_', ' ', $label)),
                        'level' => $value >= 80 ? 'Advanced' : ($value >= 50 ? 'Intermediate' : 'Developing'),
                        'value' => $value,
                    ];
                }
            }

            $pendingRequests = FeedbackRequest::where('internship_id', $internship->id)
                ->where('status', 'pending')
                ->pluck('reviewer_type'); // e.g. ['faculty_supervisor']

            if ($internship->companySupervisor) {
                $reviewers[] = [
                    'type'    => 'company_mentor',
                    'label'   => 'Company Mentor',
                    'name'    => $internship->companySupervisor->name,
                    'pending' => $pendingRequests->contains('company_mentor'),
                ];
            }

            if ($internship->academicMentor) {
                $reviewers[] = [
                    'type'    => 'faculty_supervisor',
                    'label'   => 'Faculty Supervisor',
                    'name'    => $internship->academicMentor->name,
                    'pending' => $pendingRequests->contains('faculty_supervisor'),
                ];
            }
        }

        return view('feedback.index', compact('remarks', 'competencies', 'internship', 'reviewers'));
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reviewer_type' => 'required|in:faculty_supervisor,company_mentor',
            'message'       => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();
        $studentId = $user->student->id ?? null;

        $internship = Internship::with(['academicMentor', 'companySupervisor'])
            ->where('student_id', $studentId)
            ->latest('start_date')
            ->first();

        abort_unless($internship, 404, 'No internship found.');

        $reviewer = $validated['reviewer_type'] === 'faculty_supervisor'
            ? $internship->academicMentor
            : $internship->companySupervisor;

        abort_unless($reviewer, 422, 'No '.str_replace('_', ' ', $validated['reviewer_type']).' assigned to this internship yet.');

        $alreadyPending = FeedbackRequest::where('internship_id', $internship->id)
            ->where('reviewer_id', $reviewer->id)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            return back()->with('error', 'You already have a pending feedback request with this reviewer.');
        }

        $feedbackRequest = FeedbackRequest::create([
            'internship_id' => $internship->id,
            'requested_by'  => $user->id,
            'reviewer_id'   => $reviewer->id,
            'reviewer_type' => $validated['reviewer_type'],
            'message'       => $validated['message'] ?? null,
        ]);

        Notification::create([
            'notifiable_id'   => $reviewer->id,
            'notifiable_type' => \App\Models\User::class,
            'type'            => 'message',
            'title'           => 'Feedback Requested',
            'body'            => $user->name.' requested feedback on their internship at '.$internship->company_name.
                ($feedbackRequest->message ? ': "'.$feedbackRequest->message.'"' : '.'),
            'related_url'     => route('feedback.index'), // swap for a reviewer-facing route once that exists
        ]);

        return back()->with('success', 'Feedback request sent to your '.str_replace('_', ' ', $validated['reviewer_type']).'.');
    }
}