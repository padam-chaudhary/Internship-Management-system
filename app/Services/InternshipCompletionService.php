<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Evaluation;
use App\Models\Internship;
use App\Models\Report;
use App\Support\DocumentCategory;
use App\Support\ReportStatus;

/**
 * docs/architecture.md §13 — completion preconditions.
 * The system only CHECKS for the mentor-uploaded certificate; it never generates one.
 */
class InternshipCompletionService
{
    /**
     * @return array{items: array<int, array{key:string,label:string,met:bool,required:bool,detail:?string}>, can_complete: bool, can_complete_with_override: bool}
     */
    public function checklist(Internship $internship): array
    {
        $requiredWeeks = $this->requiredWeeks($internship);
        $submittedWeeks = Report::where('internship_id', $internship->id)
            ->where('report_type', 'weekly')
            ->where('status', '!=', ReportStatus::REJECTED)
            ->whereNotNull('week_number')
            ->distinct('week_number')
            ->count('week_number');

        $items = [
            [
                'key' => 'mentor_verified',
                'label' => 'Company mentor verified the student',
                'met' => $internship->mentor_verified_at !== null,
                'required' => true,
                'detail' => $internship->mentor_verified_at?->toDateTimeString(),
            ],
            [
                'key' => 'completion_certificate',
                'label' => 'Completion certificate uploaded by the mentor',
                'met' => $this->hasDocument($internship, DocumentCategory::CERTIFICATE),
                'required' => true,
                'detail' => null,
            ],
            [
                'key' => 'company_evaluation_report',
                'label' => 'Company evaluation report uploaded by the mentor',
                'met' => $this->hasDocument($internship, DocumentCategory::EVALUATION_REPORT),
                'required' => true,
                'detail' => null,
            ],
            [
                'key' => 'evaluation_submitted',
                'label' => 'At least one company evaluation submitted',
                'met' => Evaluation::where('internship_id', $internship->id)->exists(),
                'required' => true,
                'detail' => null,
            ],
            [
                'key' => 'weekly_reports',
                'label' => 'All required weekly reports submitted',
                'met' => $submittedWeeks >= $requiredWeeks,
                'required' => false, // Admin may override with a written reason
                'detail' => "{$submittedWeeks} of {$requiredWeeks} weeks",
            ],
            [
                'key' => 'faculty_recommendation',
                'label' => 'Faculty supervisor recommended completion',
                'met' => $internship->completion_recommended_at !== null,
                'required' => false, // informational
                'detail' => $internship->completion_recommended_at?->toDateTimeString(),
            ],
        ];

        $hardMet = collect($items)->where('key', '!=', 'weekly_reports')
            ->where('required', true)->every(fn ($i) => $i['met']);
        $reportsMet = collect($items)->firstWhere('key', 'weekly_reports')['met'];

        return [
            'items' => $items,
            'can_complete' => $hardMet && $reportsMet,
            'can_complete_with_override' => $hardMet,
        ];
    }

    /** Derived from start/end date (docs/architecture.md Open Question 4), never hard-coded. */
    public function requiredWeeks(Internship $internship): int
    {
        if (! $internship->start_date || ! $internship->end_date) {
            return 1;
        }

        return max(1, (int) ceil($internship->start_date->diffInDays($internship->end_date) / 7));
    }

    /** @param  array<int, string>  $categories */
    private function hasDocument(Internship $internship, array $categories): bool
    {
        return Document::where('internship_id', $internship->id)
            ->whereIn('category', $categories)
            ->exists();
    }
}
