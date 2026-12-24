<?php

namespace App\Support;

/**
 * Canonical internship.status values (docs/database.md "internships.status").
 * Never write the raw strings elsewhere — use these constants.
 */
final class InternshipStatus
{
    public const PENDING_ASSIGNMENT   = 'pending_assignment';
    public const IN_PROGRESS          = 'in_progress';
    public const PENDING_VERIFICATION = 'pending_verification';
    public const DISPUTED             = 'disputed';
    public const COMPLETED            = 'completed';
    public const TERMINATED           = 'terminated';

    public const ALL = [
        self::PENDING_ASSIGNMENT,
        self::IN_PROGRESS,
        self::PENDING_VERIFICATION,
        self::DISPUTED,
        self::COMPLETED,
        self::TERMINATED,
    ];

    /** Placements that are still "open" (not finished, not terminated, not disputed). */
    public const OPEN = [
        self::PENDING_ASSIGNMENT,
        self::PENDING_VERIFICATION,
        self::IN_PROGRESS,
    ];

    /** Allowed manual transitions performed by Admin via PATCH …/status. */
    public const TRANSITIONS = [
        self::PENDING_ASSIGNMENT   => [self::IN_PROGRESS, self::PENDING_VERIFICATION, self::TERMINATED],
        self::PENDING_VERIFICATION => [self::IN_PROGRESS, self::DISPUTED, self::TERMINATED],
        self::IN_PROGRESS          => [self::COMPLETED, self::DISPUTED, self::TERMINATED],
        self::DISPUTED             => [self::IN_PROGRESS, self::PENDING_VERIFICATION, self::TERMINATED],
        self::COMPLETED            => [],
        self::TERMINATED           => [],
    ];
}
