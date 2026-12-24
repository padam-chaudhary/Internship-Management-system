<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadDocumentRequest;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Internship;
use App\Models\StudentDocument;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    /**
     * Types a student may choose for a standalone upload. Matches
     * DocumentCategory::STUDENT_ALLOWED (docs/architecture.md §12,
     * docs/database.md): weekly_report_attachment | other_student_document.
     */
    public const UPLOAD_TYPES = ['weekly_report_attachment', 'other_student_document'];

    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg'];

    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/x-ole-storage',
        'image/png',
        'image/jpeg',
    ];

    public function index(Request $request): View
    {
        $user = Auth::user();
        $student = $user->student;

        $internship = $student?->internships()
            ->with('company')
            ->latest('start_date')
            ->first();

        // Official documents issued against the internship (Document) +
        // the student's own standalone uploads, which now live in the documents
        // table with uploaded_by_role = 'student' (docs/database.md).
        $official = $internship
            ? Document::where('internship_id', $internship->id)->get()
            : collect();

        $uploads = $student
            ? Document::where('user_id', $user->id)
                ->where('uploaded_by_role', 'student')
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $all = $official->map(fn(Document $d) => $this->presentOfficial($d))
            ->concat($uploads->map(fn(Document $d) => $this->presentStudentUpload($d, $user->id)))
            ->sortByDesc('sort_at')
            ->values();

        $totalFiles = $all->count();
        $newThisWeek = $all->where('sort_at', '>=', now()->subWeek()->timestamp)->count();

        $filters = collect(['All Files'])
            ->merge($all->pluck('category_label')->unique()->values())
            ->all();

        $activeFilter = $request->query('filter', 'All Files');

        $documents = $activeFilter === 'All Files'
            ? $all
            : $all->where('category_label', $activeFilter)->values();

        $companyName = $internship?->company?->name ?? $internship?->company_name;

        $canUpload = (bool) $student;
        $uploadTypes = collect(self::UPLOAD_TYPES)
            ->mapWithKeys(fn($t) => [$t => $this->categoryLabel($t)])
            ->all();
        $allowedExtensions = self::ALLOWED_EXTENSIONS;

        return view('documents.index', compact(
            'documents',
            'totalFiles',
            'newThisWeek',
            'filters',
            'activeFilter',
            'companyName',
            'internship',
            'canUpload',
            'uploadTypes',
            'allowedExtensions'
        ));
    }

    public function store(UploadDocumentRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;

        if (!$student) {
            return redirect()
                ->route('documents.index')
                ->with('error', 'Student profile not found. Please contact your administrator.');
        }

        $validated = $request->validated();

        $file = $validated['file'];

        // Read these BEFORE storeAs() moves the temp file.
        $originalName = $file->getClientOriginalName();
        $sizeBytes = max(1, $file->getSize());
        $extension = strtolower($file->getClientOriginalExtension());

        // Attach only to an internship that is still open; a completed/terminated
        // internship is a closed record and must not receive new files.
        $internship = $student->internships()
            ->whereIn('status', \App\Support\InternshipStatus::OPEN)
            ->latest('start_date')
            ->first();

        // Enforced by DocumentPolicy::upload (students may only upload their own
        // allowed types, standalone or on an internship they own).
        $this->authorize('upload', [Document::class, $internship, $validated['type']]);

        // Authorized first, stored second: a rejected upload never leaves an orphan file.
        $path = $file->storeAs('students/' . $student->id, Str::uuid() . '.' . $extension, 'documents');

        $document = Document::create([
            'user_id' => $user->id,
            'uploaded_by_role' => 'student',
            'internship_id' => $internship?->id,
            'name' => $originalName,
            'file_path' => $path,
            'file_type' => $this->humanFileType($extension),
            'extension' => $extension,
            'file_size' => $sizeBytes,
            'category' => $validated['type'],
            'is_verified' => false,
        ]);

        ActivityLog::record(
            $user->id,
            'document.uploaded',
            Document::class,
            $document->id,
            "Uploaded {$originalName}"
        );

        Notification::create([
            'notifiable_id' => $user->id,
            'notifiable_type' => User::class,
            'type' => 'submission',
            'title' => 'Document Uploaded',
            'body' => "A new document has been uploaded.",
            'related_url' => route('documents.index'),
        ]);

        return redirect()
            ->route('documents.index')
            ->with('success', 'Document uploaded successfully.');
    }

    public function destroy(Document $studentDocument): RedirectResponse
    {
        $user = Auth::user();

        abort_unless((int) $studentDocument->user_id === (int) $user->id, 403, 'You can only delete documents you uploaded.');
        abort_unless($studentDocument->uploaded_by_role === 'student', 403, 'Official documents cannot be deleted from here.');

        // Verified documents and documents on closed internships are retained records.
        $this->authorize('delete', $studentDocument);

        Storage::disk('documents')->delete($studentDocument->file_path);

        ActivityLog::record(
            $user->id,
            'document.deleted',
            Document::class,
            $studentDocument->id,
            "Deleted {$studentDocument->name}"
        );

        $studentDocument->delete();

        return redirect()
            ->route('documents.index')
            ->with('success', 'Document deleted.');
    }

    // ------------------------------------------------------------------
    // Presentation helpers
    // ------------------------------------------------------------------

    private function presentOfficial(Document $doc): array
    {
        return [
            'name' => $doc->name,
            'type' => $this->humanFileType($doc->extension),
            'ext' => $doc->extension,
            'category' => strtoupper($this->categoryLabel($doc->category)),
            'category_label' => $this->categoryLabel($doc->category),
            'category_color' => $this->categoryColor($doc->category),
            'size' => $this->formatBytes($doc->file_size),
            'date' => $doc->created_at->format('M d, Y'),
            'sort_at' => $doc->created_at->timestamp,
            'download_url' => route('documents.download', $doc),
            'delete_url' => null,
        ];
    }

    private function presentUpload(StudentDocument $doc, int $viewerId): array
    {
        $ext = strtolower(pathinfo($doc->file_name, PATHINFO_EXTENSION));
        $at = $doc->uploaded_at ?? $doc->created_at;
        $deletable = $doc->report_id === null && $doc->uploaded_by === $viewerId;

        return [
            'name' => $doc->file_name,
            'type' => $this->humanFileType($ext),
            'ext' => $ext,
            'category' => strtoupper($this->categoryLabel($doc->type)),
            'category_label' => $this->categoryLabel($doc->type),
            'category_color' => $this->categoryColor($doc->type),
            'size' => $this->formatBytes($doc->file_size_kb * 1024),
            'date' => $at->format('M d, Y'),
            'sort_at' => $at->timestamp,
            'download_url' => route('documents.attachments.download', $doc),
            'delete_url' => $deletable ? route('documents.destroy', $doc) : null,
        ];
    }

    private function presentStudentUpload(Document $doc, int $viewerId): array
    {
        $ext = strtolower($doc->extension ?? pathinfo($doc->name, PATHINFO_EXTENSION));
        $at = $doc->created_at;
        $deletable = (int) $doc->user_id === (int) $viewerId && !$doc->is_verified;

        return [
            'name' => $doc->name,
            'type' => $this->humanFileType($ext),
            'ext' => $ext,
            'category' => strtoupper($this->categoryLabel($doc->category)),
            'category_label' => $this->categoryLabel($doc->category),
            'category_color' => $this->categoryColor($doc->category),
            'size' => $this->formatBytes((int) ($doc->file_size ?? 0)),
            'date' => $at->format('M d, Y'),
            'sort_at' => $at->timestamp,
            'download_url' => route('documents.download', $doc),
            'delete_url' => $deletable ? route('documents.destroy', $doc) : null,
        ];
    }

    private function categoryLabel(?string $category): string
    {
        return $category
            ? str($category)->replace('_', ' ')->title()->toString()
            : 'Other';
    }

    private function categoryColor(?string $category): string
    {
        return match ($category) {
            'certificate' => 'text-blue-600',
            'evaluation_letter' => 'text-emerald-600',
            'offer_letter' => 'text-purple-600',
            'academic_form' => 'text-amber-600',
            'logs' => 'text-cyan-600',
            'report' => 'text-indigo-600',
            default => 'text-slate-500',
        };
    }

    private function humanFileType(?string $extension): string
    {
        return match ($extension) {
            'pdf' => 'PDF Document',
            'doc', 'docx' => 'Word Document',
            'xls', 'xlsx' => 'Excel Spreadsheet',
            'png', 'jpg', 'jpeg' => 'Image',
            default => strtoupper($extension ?: 'FILE') . ' File',
        };
    }

    private function formatBytes(?int $bytes): string
    {
        if (!$bytes) {
            return '—';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, $bytes < 10 ? 2 : 1) . ' ' . $units[$i];
    }

    // ------------------------------------------------------------------
    // Downloads (shared by every role — authorization is decided here)
    // ------------------------------------------------------------------

    public function download(Document $document): StreamedResponse
    {
        $document->loadMissing('internship');

        // Role + assignment/ownership check (docs/security.md §7). Mentors are limited to
        // internships they are assigned to — no company-wide access.
        $this->authorize('download', $document);

        abort_unless(Storage::disk('documents')->exists($document->file_path), 404, 'File not found on disk.');

        return Storage::disk('documents')->download($document->file_path, $document->name);
    }

    public function downloadStudentDocument(StudentDocument $studentDocument): StreamedResponse
    {
        $this->authorize('downloadAttachment', $studentDocument);

        abort_unless(Storage::disk('documents')->exists($studentDocument->file_path), 404, 'File not found on disk.');

        return Storage::disk('documents')->download($studentDocument->file_path, $studentDocument->file_name);
    }
}