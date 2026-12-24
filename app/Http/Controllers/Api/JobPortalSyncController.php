<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ActivityLog;
use App\Models\JobPortalSyncLog;
use App\Services\JobPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * /api/job-portal/*  (docs/architecture.md §15-B "Job Portal <-> IMS sync").
 */
class JobPortalSyncController extends Controller
{
    public function __construct(private readonly JobPortalService $service)
    {
    }

    /** POST /api/job-portal/sync */
    public function sync(Request $request): JsonResponse
    {
        $result = $this->service->pullSelectedStudents($request->user()->id);

        ActivityLog::record($request->user()->id, 'jobportal.sync_triggered', JobPortalSyncLog::class, 0,
            "Job Portal sync — {$result['imported']} imported, {$result['skipped']} skipped, {$result['failed']} failed");

        return ApiResponse::success($result, 'Sync completed.');
    }

    /** GET /api/job-portal/sync-logs */
    public function logs(): JsonResponse
    {
        $logs = JobPortalSyncLog::latest('synced_at')->limit(100)->get([
            'id', 'job_portal_student_id', 'sync_status', 'error_message', 'synced_by', 'synced_at',
        ]);

        return ApiResponse::success(['items' => $logs]);
    }

    /** POST /api/job-portal/students/{jobPortalStudentId}/import */
    public function import(Request $request, string $jobPortalStudentId): JsonResponse
    {
        $outcome = $this->service->pullAndImportStudent($jobPortalStudentId, $request->user()->id);

        $status = $outcome === 'failed' ? 422 : 200;

        return $outcome === 'failed'
            ? ApiResponse::error('Student could not be imported. See the sync log for details.', $status)
            : ApiResponse::success(['result' => $outcome], $outcome === 'skipped' ? 'Student already imported.' : 'Student imported.');
    }
}
