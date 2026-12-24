<?php

namespace App\Support;

/**
 * Document categories (docs/architecture.md §12). The existing UI stores the short
 * legacy slugs (certificate, evaluation_letter, ...); the doc slugs are accepted as
 * aliases so both resolve to the same logical type.
 */
final class DocumentCategory
{
    public const CERTIFICATE = ['certificate', 'completion_certificate'];
    public const EVALUATION_REPORT = ['evaluation_letter', 'company_evaluation_report'];

    /** Types ONLY a Company Mentor may upload. Students are never allowed these. */
    public const COMPANY_OFFICIAL = [
        'certificate', 'completion_certificate',
        'evaluation_letter', 'company_evaluation_report',
        'offer_letter',
        'other', 'other_company_document',
    ];

    /** Types a Student may upload. */
    public const STUDENT_ALLOWED = ['weekly_report_attachment', 'other_student_document'];

    public static function isCompanyOfficial(?string $category): bool
    {
        return in_array($category, self::COMPANY_OFFICIAL, true);
    }
}
