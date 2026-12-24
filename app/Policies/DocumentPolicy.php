<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\Internship;
use App\Models\StudentDocument;
use App\Models\User;
use App\Policies\Concerns\ResolvesInternshipAccess;
use App\Support\DocumentCategory;

class DocumentPolicy
{
    use ResolvesInternshipAccess;

    public function view(User $user, Document $document): bool
    {
        return $this->download($user, $document);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'student', 'faculty_supervisor', 'company_mentor']);
    }

    /**
     * Admin: all. Faculty: assigned students. Mentor: own assigned internships.
     * Student: documents on their own internship (mentor-provided) — never other students'.
     */
    public function download(User $user, Document $document): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        $internship = $document->internship;

        if ($internship === null) {
            // Orphan document: only the uploader may touch it.
            return (int) $document->user_id === (int) $user->id;
        }

        return $this->canSeeInternship($user, $internship);
    }

    /**
     * Upload rules (docs/security.md §2): official company documents come ONLY from the
     * mentor assigned to that internship; students can never upload them, whatever the
     * request says. Students may upload their own allowed types, standalone or on an
     * internship they own.
     */
    public function upload(User $user, ?Internship $internship, string $category): bool
    {
        if ($user->hasRole('company_mentor')) {
            return $internship !== null
                && DocumentCategory::isCompanyOfficial($category)
                && $this->isAssignedMentor($user, $internship);
        }

        if ($user->hasRole('student')) {
            if (!in_array($category, DocumentCategory::STUDENT_ALLOWED, true)) {
                return false;
            }

            // Standalone student uploads (not tied to an internship) are permitted.
            if ($internship === null) {
                return true;
            }

            return $this->isOwningStudent($user, $internship);
        }

        return false;
    }

    /** Admin/Faculty mark a document as reviewed. Faculty only for assigned students. */
    public function verify(User $user, Document $document): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $document->internship !== null
            && $this->isAssignedSupervisor($user, $document->internship);
    }

    /** Admin always; uploader only until the document has been verified. */
    public function delete(User $user, Document $document): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return (int) $document->user_id === (int) $user->id
            && !$document->is_verified
            && !($document->internship?->isReadOnly() ?? false);
    }

    /** Student-side attachments (StudentDocument rows). */
    public function downloadAttachment(User $user, StudentDocument $doc): bool
    {
        if ($this->isAdmin($user) || (int) $doc->uploaded_by === (int) $user->id) {
            return true;
        }

        if ($user->hasRole('student') && $user->student && (int) $doc->student_id === (int) $user->student->id) {
            return true;
        }

        $doc->loadMissing('report.internship', 'student.internships');

        $internships = $doc->report?->internship
            ? collect([$doc->report->internship])
            : ($doc->student?->internships ?? collect());

        return $internships->contains(
            fn(Internship $i) => $this->isAssignedSupervisor($user, $i) || $this->isAssignedMentor($user, $i)
        );
    }
}