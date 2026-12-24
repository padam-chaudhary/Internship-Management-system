<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InviteMentorRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ActivityLog;
use App\Models\CompanyMentor;
use App\Models\FacultySupervisor;
use App\Models\Internship;
use App\Models\Student;
use App\Models\User;
use App\Services\AccountInvitationService;
use App\Support\InternshipStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;

/**
 * Admin-provisioned accounts (docs/phases.md Phase 1 + Phase 2, docs/security.md §1).
 * Nobody here picks a password: the person receives a password-set link instead.
 */
class UserManagementController extends Controller
{
    public function __construct(private readonly AccountInvitationService $invitations)
    {
    }

    /** GET /api/users — list all users (admin only). */
    public function index(): JsonResponse
    {
        $users = User::with(['roles' => function ($q) {
            $q->select('name', 'guard_name');
        }])->get();

        return ApiResponse::success($users, 'Users retrieved.');
    }

    /** POST /admin/users — create a user of any role, with the matching profile row. */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make(Str::random(40)),
            ]);
            $user->assignRole($data['role']);

            match ($data['role']) {
                'student' => Student::create([
                    'user_id' => $user->id,
                    'source' => 'manual',
                    'student_code' => $data['student_code'],
                    'name' => $user->name,
                    'email' => $user->email,
                    'program' => $data['program'] ?? null,
                ]),
                'faculty_supervisor' => FacultySupervisor::create([
                    'user_id' => $user->id,
                    'department' => $data['department'] ?? null,
                    'designation' => $data['designation'] ?? null,
                ]),
                'company_mentor' => CompanyMentor::create([
                    'user_id' => $user->id,
                    'company_id' => $data['company_id'],
                    'designation' => $data['designation'] ?? null,
                    'work_phone' => $data['work_phone'] ?? null,
                    'is_active' => true,
                ]),
                default => null, // admin: no profile table
            };

            return $user;
        });

        $emailed = $this->invitations->send($user);

        ActivityLog::record(
            $request->user()->id,
            'user.created',
            User::class,
            $user->id,
            "Created {$data['role']} account for {$user->email}"
        );

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $data['role'],
            'invitation_sent' => $emailed,
        ], 'User created. A password-set link was ' . ($emailed ? 'sent.' : 'NOT sent — check mail settings.'), 201);
    }

    /** POST /admin/company-mentors — create/invite a Company Mentor, optionally link to an internship. */
    public function inviteMentor(InviteMentorRequest $request): JsonResponse
    {
        $data = $request->validated();

        [$user, $mentor] = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make(Str::random(40)),
            ]);
            $user->assignRole('company_mentor');

            $mentor = CompanyMentor::create([
                'user_id' => $user->id,
                'company_id' => $data['company_id'],
                'designation' => $data['designation'] ?? null,
                'work_phone' => $data['work_phone'] ?? null,
                'is_active' => true,
            ]);

            return [$user, $mentor];
        });

        if (!empty($data['internship_id'])) {
            $internship = Internship::findOrFail($data['internship_id']);
            $this->authorize('assignMentor', $internship);

            $internship->company_supervisor_id = $mentor->id;
            if (
                !$internship->mentor_verified_at
                && in_array($internship->status, [InternshipStatus::PENDING_ASSIGNMENT, InternshipStatus::IN_PROGRESS], true)
            ) {
                $internship->status = InternshipStatus::PENDING_VERIFICATION;
            }
            $internship->save();
        }

        $emailed = $this->invitations->send($user);

        ActivityLog::record(
            $request->user()->id,
            'mentor.invited',
            CompanyMentor::class,
            $mentor->id,
            "Invited company mentor {$user->email}"
        );

        return ApiResponse::success([
            'id' => $mentor->id,
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'company_id' => $mentor->company_id,
            'invitation_sent' => $emailed,
        ], 'Mentor invited. A password-set link was ' . ($emailed ? 'sent.' : 'NOT sent — check mail settings.'), 201);
    }

    /** PATCH /admin/users/{user} — name / email / phone; keeps the student row's copy in sync. */
    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        DB::transaction(function () use ($user, $data) {
            $user->update($data);
            $user->student?->update(['name' => $user->name, 'email' => $user->email]);
        });

        ActivityLog::record($request->user()->id, 'user.updated', User::class, $user->id, "Updated account {$user->email}");

        return ApiResponse::success(['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone], 'User updated.');
    }

    /** POST /admin/users/{user}/deactivate — blocks login and ends the user's open sessions. */
    public function deactivate(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'You cannot deactivate your own account.']);
        }

        $user->is_active = false;
        $user->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        ActivityLog::record($request->user()->id, 'user.deactivated', User::class, $user->id, "Deactivated account {$user->email}");

        return ApiResponse::success(['id' => $user->id, 'is_active' => false], 'User deactivated.');
    }

    /** PATCH /admin/users/{user}/roles — replace the user's roles (must match an existing profile). */
    public function updateRoles(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
        ]);
        $roles = array_values(array_unique($data['roles']));

        // Only `admin` needs no profile row; every other role requires its matching one.
        $profiles = [
            'student' => $user->student,
            'faculty_supervisor' => $user->facultySupervisorProfile,
            'company_mentor' => $user->companyMentorProfile,
        ];
        foreach ($roles as $role) {
            if (array_key_exists($role, $profiles) && !$profiles[$role]) {
                throw ValidationException::withMessages(['roles' => "This user has no {$role} profile."]);
            }
        }

        if ($user->is($request->user()) && !in_array('admin', $roles, true)) {
            throw ValidationException::withMessages(['roles' => 'You cannot remove your own admin access.']);
        }

        $user->syncRoles($roles);

        ActivityLog::record(
            $request->user()->id,
            'user.roles_changed',
            User::class,
            $user->id,
            "Roles for {$user->email} set to: " . implode(', ', $roles)
        );

        return ApiResponse::success(['id' => $user->id, 'roles' => $roles], 'Roles updated.');
    }

    /** PATCH /admin/company-mentors/{mentor} */
    public function updateMentor(Request $request, CompanyMentor $mentor): JsonResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'designation' => ['nullable', 'string', 'max:255'],
            'work_phone' => ['nullable', 'string', 'max:255'],
        ]);

        if ((int) $data['company_id'] !== (int) $mentor->company_id && $mentor->internships()->exists()) {
            throw ValidationException::withMessages([
                'company_id' => 'This mentor supervises internships at the current company; reassign those first.',
            ]);
        }

        $mentor->update($data);

        ActivityLog::record($request->user()->id, 'mentor.updated', CompanyMentor::class, $mentor->id, "Updated company mentor #{$mentor->id}");

        return ApiResponse::success($mentor->only(['id', 'company_id', 'designation', 'work_phone', 'is_active']), 'Mentor updated.');
    }

    /** POST /admin/company-mentors/{mentor}/deactivate — mentor loses access; internships stay as they are. */
    public function deactivateMentor(Request $request, CompanyMentor $mentor): JsonResponse
    {
        $mentor->update(['is_active' => false]);

        ActivityLog::record($request->user()->id, 'mentor.deactivated', CompanyMentor::class, $mentor->id, "Deactivated company mentor #{$mentor->id}");

        return ApiResponse::success(['id' => $mentor->id, 'is_active' => false], 'Mentor deactivated.');
    }
}