<?php

namespace App\Support;

/**
 * Canonical reports.status values.
 * Never write the raw strings elsewhere — use these constants.
 */
final class ReportStatus
{
    public const SUBMITTED    = 'submitted';
    public const APPROVED     = 'APPROVED';
    public const NEEDS_REVISION = 'NEEDS_REVISION';
    public const REJECTED     = 'REJECTED';

    public const ALL = [
        self::SUBMITTED,
        self::APPROVED,
        self::NEEDS_REVISION,
        self::REJECTED,
    ];

    /** Statuses that mean the report has been reviewed (not pending). */
    public const REVIEWED = [
        self::APPROVED,
        self::NEEDS_REVISION,
        self::REJECTED,
    ];
}
