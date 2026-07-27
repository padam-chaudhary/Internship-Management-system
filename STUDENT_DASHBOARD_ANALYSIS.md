# Student Dashboard Analysis & Enhancement Roadmap

**Date:** 2026-07-27  
**Project:** Internship Management System (IMS)  
**Scope:** Student-related dashboards only

---

## Executive Summary

The Internship Management System is currently in **Phase 1 (Foundation & MVP)** with basic authentication and role setup. The student dashboard infrastructure exists but **lacks critical functionality** to serve Phase 2, 3, and 4 requirements. This document identifies:

1. **What's Missing** (Features to add)
2. **What Needs Enhancement** (Existing features to improve)
3. **What Needs to Change** (Architectural/behavioral changes)

All recommendations align with the documented architecture, database schema, and phase timeline.

---

## Current State Assessment

### ✅ What Exists
- Basic dashboard route (`/dashboard`)
- Internship view route (`/internship`)
- Documents, Reports, Feedback, Notifications routes (shell views only)
- Profile management (create/update photo)
- Basic Bootstrap 5 + Tailwind styling

### ❌ What's Missing
- **No data binding** to actual database records (using mock data)
- **No role-based access control** (all routes check `auth` only, not `role:student`)
- **No student profile** model/migration integration
- **No internship record fetching** from database
- **No weekly report submission forms**
- **No document upload/download**
- **No feedback viewing**
- **No notification center**
- **No progress tracking** with real dates
- **No API endpoints** for student actions
- **No form validation** (Form Requests)
- **No policies** for object-level authorization
- **No pagination/filtering** in list views

---

## Phase-by-Phase Gaps

### Phase 1 (Foundation) - Currently In Progress
**Status:** Partially complete  
**Completion Target:** Current

#### Changes Needed:
```
✓ Auth system (done)
✓ Basic roles setup (done)
- [MISSING] Student profile table integration
- [MISSING] Role-based middleware on student routes (role:student)
- [MISSING] Connect dashboard to actual student user data
```

**Action Items:**
1. Add `role:student` middleware to all student routes
2. Create `Student` model with relationship to `User`
3. Update `StudentFactory` for testing
4. Update dashboard blade to fetch actual student data from auth user
5. Add smoke tests for student login flow

---

### Phase 2 (Core Internship Management) - Foundation for Phase 2
**Status:** Not started  
**Impact:** HIGH - blocks everything else

#### Critical Student Dashboard Features:

##### 2.1 **Internship Summary Card** ✅ Layout exists, ❌ No data binding
```
CURRENT STATE (Mock):
- Company: "TechCore Systems"
- Position: "Software Engineering Intern"
- Status: "ACTIVE"
- Completion: 65%
- Days Remaining: 42

NEEDS:
- Fetch from `internships` table where student_id = current student
- Display actual start_date, end_date
- Calculate real completion % based on date range
- Show real status (pending_assignment, in_progress, pending_verification, etc.)
- Dynamic days calculation from end_date
- Status badge styling per status enum
```

**Implementation:**
- Create `InternshipController@studentDashboard` 
- Add relationship: `Student -> hasOne(Internship)`
- Blade template: `@if($student->internship) ... @endif`
- Handle states: no internship assigned yet

##### 2.2 **Key Contacts Card** (NEW)
**Purpose:** Display assigned Faculty Supervisor + Company Mentor

```
LAYOUT (to be added):
┌─────────────────────────────────────────┐
│ Your Supervisors & Mentor               │
├─────────────────────────────────────────┤
│ Company Mentor: Sarah Jenkins           │
│   Designation: Senior Developer         │
│   Email: s.jenkins@techcore.com         │
│   Phone: +1-555-0100                    │
│   [Email] [Call]                        │
├─────────────────────────────────────────┤
│ Faculty Supervisor: Dr. Robert Chen     │
│   Department: Computer Science          │
│   Email: r.chen@college.edu             │
│   [Email] [Office Hours]                │
└─────────────────────────────────────────┘
```

**Data Requirements:**
- Fetch `internships.company_mentor_id` → `CompanyMentor` → `User` (name, email, phone)
- Fetch `internships.faculty_supervisor_id` → `FacultySupervisor` → `User` (name, email, department)
- Show contact info (email, phone) with action buttons (mailto, tel links)

**Database Queries Needed:**
```php
$internship = $student->internship()->with([
    'company',
    'companyMentor.user',
    'facultySupervisor.user'
])->first();
```

##### 2.3 **Internship Lifecycle Timeline** (Partial update)
**Current State:** Mock hardcoded steps

**NEEDED:**
- Replace hardcoded lifecycle with dynamic phases based on `internships.status`
- Map database status → human-readable phase:
  - `pending_assignment` → "Awaiting Assignment" (incomplete)
  - `in_progress` → "In Progress" (current)
  - `pending_verification` → "Pending Mentor Verification" (current if not verified)
  - `disputed` → "Under Review" (alert state)
  - `completed` → "Completed" (done)
  - `terminated` → "Terminated" (done with alert)
- Add actual dates for each phase:
  - Application: `internships.created_at`
  - Start: `internships.start_date`
  - Mentor Verification: `internships.mentor_verified_at` (if completed)
  - End: `internships.end_date`

**Implementation:**
```php
// In Student model or DashboardController
$phases = [
    ['title' => 'Application & Approval', 'date' => $internship->created_at, 'state' => 'done'],
    ['title' => 'Onboarding & Setup', 'date' => $internship->start_date, 'state' => $internship->status === 'pending_assignment' ? 'current' : 'done'],
    ['title' => 'In Progress', 'date' => null, 'state' => $internship->status === 'in_progress' ? 'current' : ($internship->status !== 'pending_assignment' ? 'done' : 'upcoming')],
    ['title' => 'Mentor Verification', 'date' => $internship->mentor_verified_at, 'state' => $internship->mentor_verified_at ? 'done' : 'upcoming'],
    ['title' => 'Completion', 'date' => $internship->end_date, 'state' => $internship->status === 'completed' ? 'done' : 'upcoming'],
];
```

---

### Phase 3 (Monitoring, Verification & Documents) - **Primary Phase for Student**
**Status:** Not started  
**Impact:** CRITICAL - core student workflows

#### 3.1 **Weekly Reports Dashboard** (NEW - Major Feature)
**File:** `resources/views/reports/index.blade.php`

**Current State:** Empty shell view

**REQUIRED FUNCTIONALITY:**

**List View:**
```
┌──────────────────────────────────────────────────────────────┐
│ Weekly Reports                                        [+ New] │
├──────────────────────────────────────────────────────────────┤
│ Week | Period              | Submitted | Status   | Actions  │
├──────────────────────────────────────────────────────────────┤
│ 10   | Dec 11-17, 2023     | Dec 16    | PENDING  | [Edit]   │
│ 9    | Dec 04-10, 2023     | Dec 09    | APPROVED | [View]   │
│ 8    | Nov 27-Dec 03, 2023 | Dec 02    | APPROVED | [View]   │
│ ...  | ...                 | ...       | ...      | ...      │
└──────────────────────────────────────────────────────────────┘
```

**Data Binding Needed:**
- Query: `weekly_reports` where `internship_id = $internship->id` ordered by `week_number` DESC
- Fetch with relations: `weekly_reports.feedback` (for faculty feedback)
- Calculate status: `pending` (submitted but not reviewed) → `approved`/`rejected` (based on feedback)

**Columns to Display:**
- `week_number` - calculated as ceil((date_diff(now, start_date)) / 7)
- `period` - start/end dates of that week
- `submitted_at` - timestamp
- `status` - based on presence/content of feedback
- `feedback_count` - number of feedback entries from faculty

**Actions:**
- **Draft/Pending:** [Edit] [Submit] [Delete]
- **Submitted/Reviewed:** [View] [View Feedback] [Print/Download]

**Create/Edit Form:**
```
Title: New Weekly Report (Week 10)
Period: Dec 11 - Dec 17, 2023

Fields:
- Tasks Completed (textarea) - required, min 50 chars
- Challenges Faced (textarea) - optional
- Next Week's Plan (textarea) - optional
- Documents (file upload) - optional, multiple, max 10MB per file
  Allowed types: .pdf, .doc, .docx, .jpg, .png

Buttons: [Save Draft] [Submit for Review] [Cancel]

Validation:
- tasks_completed: required, string, min:50, max:5000
- challenges_faced: nullable, string, max:5000
- next_weeks_plan: nullable, string, max:5000
- attachments: nullable, array, max:5
- attachments.*.file: file, mimes:pdf,doc,docx,jpg,png, max:10240
```

**Database Requirements:**
```sql
Table: weekly_reports
- id
- internship_id (FK)
- week_number (int)
- submitted_at (timestamp, nullable) -- NULL = draft
- tasks_completed (text)
- challenges_faced (text, nullable)
- next_weeks_plan (text, nullable)
- created_at / updated_at
- (soft deleted? NO - per docs, reports are retained)
```

**API Endpoints Needed:**
```
GET    /api/internships/{internship}/reports              # List
POST   /api/internships/{internship}/reports              # Create
GET    /api/reports/{report}                              # View
PUT    /api/reports/{report}                              # Update draft
POST   /api/reports/{report}/submit                       # Submit for review
DELETE /api/reports/{report}                              # Delete (draft only)
GET    /api/reports/{report}/download                     # Download as PDF
```

**Policy Requirements:**
- `view`: Student can only view own reports + reports from assigned internship
- `create/update`: Only on draft status or not submitted yet
- `submit`: Only if all required fields filled
- `delete`: Only if draft (not submitted)

#### 3.2 **Feedback View** (NEW - Major Feature)
**File:** `resources/views/feedback/index.blade.php`

**Current State:** Empty shell

**REQUIRED FUNCTIONALITY:**

```
┌──────────────────────────────────────────────────────────────┐
│ Feedback from Your Faculty Supervisor                        │
├──────────────────────────────────────────────────────────────┤
│ Week 10 (Dec 11-17, 2023)                                    │
│ Feedback Date: Dec 18, 2023 at 2:30 PM                       │
│ From: Dr. Robert Chen                                        │
│                                                               │
│ "Great effort on the database optimization task. The query   │
│  performance improved significantly. Consider exploring      │
│  horizontal scaling for future projects."                    │
│                                                               │
│ Rating: ⭐⭐⭐⭐⭐ (5/5)                                      │
│ [View Report] [Reply]                                        │
├──────────────────────────────────────────────────────────────┤
│ Week 09 (Dec 04-10, 2023)                                    │
│ ...                                                           │
└──────────────────────────────────────────────────────────────┘
```

**Data Binding:**
- Query: `feedback` where `weekly_report.internship_id = $internship->id`
- Include: `feedback.weeklyReport`, `feedback.facultySupervisor.user`
- Order: DESC by `created_at`

**Database Requirements:**
```sql
Table: feedback
- id
- weekly_report_id (FK)
- faculty_supervisor_id (FK)
- rating (int, 1-5, nullable)
- comments (text)
- created_at / updated_at
- deleted_at (nullable) -- for soft delete if feedback needs removal
```

**Display:**
- Report week number and period
- Faculty supervisor name + avatar
- Feedback submission date
- Comment text (render as markdown if needed)
- Star rating (if provided)
- Link back to report

**Actions:**
- [View Full Report] - link to report detail
- [Print/Export] - generate PDF with report + feedback

#### 3.3 **Documents Dashboard** (NEW - Major Feature)
**File:** `resources/views/documents/index.blade.php`

**Current State:** Empty shell

**PURPOSE:**
- Display documents uploaded/shared with the student
- Categorize by type (Company Docs, Mentor Verification, Certificates, etc.)
- Download authorized documents
- Track completion certificate status

**REQUIRED LAYOUT:**

```
┌──────────────────────────────────────────────────────────────┐
│ Internship Documents                               [+ Upload] │
├──────────────────────────────────────────────────────────────┤
│ COMPLETION CERTIFICATE (uploaded by Mentor)                  │
│ ✓ internship_completion_cert_2023.pdf     Dec 20, 2023       │
│   [Download] [Preview] [Print]                               │
│                                                               │
│ COMPANY EVALUATION REPORT (uploaded by Mentor)               │
│ ✓ Company_Evaluation_Report.pdf           Dec 20, 2023       │
│   [Download] [Preview] [Print]                               │
│                                                               │
│ MY DOCUMENTS (uploaded by me)                                │
│ ✓ Resume.pdf                              Dec 11, 2023       │
│ ✓ Project_Portfolio.zip                   Dec 15, 2023       │
│ ✗ Portfolio_v2.pdf                        Dec 16, 2023 (Pending Approval)
│   [Download] [Delete] [View Status]                          │
│                                                               │
│ STUDENT-PERMITTED UPLOADS:                                   │
│ [Portfolio] [Work Samples] [Certifications] [Other]          │
└──────────────────────────────────────────────────────────────┘
```

**Categorization Logic:**
1. **Completion Certificate** (upload by mentor, read-only for student)
2. **Company Evaluation Report** (uploaded by mentor, read-only for student)
3. **Company Documents** (uploaded by mentor, read-only for student)
4. **My Documents** (uploaded by student)
5. **Feedback/Report Attachments** (references to weekly report attachments)

**Database Requirements:**
```sql
Table: internship_documents
- id
- internship_id (FK)
- uploaded_by_id (FK -> users.id) -- who uploaded
- document_type (enum: completion_certificate, company_evaluation_report, other_company_document, student_portfolio, student_work_sample, student_certification, student_other)
- original_filename (varchar)
- stored_filename (varchar, UUID-based)
- file_size (int)
- mime_type (varchar)
- is_verified (boolean) -- for mentor verification docs
- verified_by_id (FK, nullable) -- who verified
- verified_at (timestamp, nullable)
- created_at / updated_at
- deleted_at (nullable, soft delete)
```

**Upload Restrictions:**
- **Students CAN upload:** portfolio, work_samples, certifications, other_student_docs
- **Students CANNOT upload:** completion_certificate, company_evaluation_report, other_company_docs
- Max file size: 10MB per file, 50MB total per internship
- Allowed MIME types: pdf, jpg, jpeg, png, doc, docx, xls, xlsx, zip

**API Endpoints:**
```
GET    /api/internships/{internship}/documents                 # List
POST   /api/internships/{internship}/documents                 # Upload (student/mentor)
GET    /documents/{document}/download                          # Download (authorized)
DELETE /api/documents/{document}                               # Delete (own docs only)
GET    /api/documents/{document}/verify                        # Verify status
```

**Policies:**
- `view`: Student can only view documents for their assigned internship
- `download`: Student can download all docs in their internship
- `upload`: Student can only upload non-official document types
- `delete`: Student can only delete their own documents (created_by_id = current user)

#### 3.4 **Notifications Center** (NEW - Major Feature)
**File:** `resources/views/notifications/index.blade.php`

**Current State:** Route exists but no implementation

**PURPOSE:**
Display in-app notifications for all internship events (assignments, feedback, document uploads, status changes, etc.)

**REQUIRED LAYOUT:**
```
┌──────────────────────────────────────────────────────────────┐
│ Notifications                              [Mark All as Read] │
├──────────────────────────────────────────────────────────────┤
│ NEW                                                           │
│ ⭐ You have been assigned a Company Mentor                   │
│    Sarah Jenkins from TechCore Systems                        │
│    Dec 21, 2023 at 10:30 AM                    [Mark Read]    │
│                                                               │
│ ⭐ Faculty feedback on Weekly Report - Week 09               │
│    Dr. Robert Chen left feedback                             │
│    Dec 18, 2023 at 2:30 PM                     [Mark Read]    │
│                                                               │
│ READ                                                          │
│ Internship status changed to "In Progress"                   │
│   Dec 15, 2023                                               │
│                                                               │
│ Your Faculty Supervisor has been assigned                    │
│   Dr. Sarah Wilson (Computer Science)                        │
│   Dec 15, 2023                                               │
│                                                               │
│ Completion Certificate uploaded by your Mentor              │
│   Dec 20, 2023                                               │
│                                                               │
│ [Load More]                                                  │
└──────────────────────────────────────────────────────────────┘
```

**Event Types to Notify:**
1. Faculty Supervisor assigned
2. Company Mentor assigned/changed
3. Student internship status changes
4. New feedback received on report
5. Document uploaded by mentor
6. Mentor verification completed/disputed
7. Internship completion milestone

**Database (Laravel Notifications):**
```php
// Uses Laravel's built-in notifications table
// Notifications stored in database channel
- id
- notifiable_type / notifiable_id (points to user)
- type (e.g. "App\Notifications\FeedbackSubmittedNotification")
- data (JSON, contains context like report_id, mentor_name, etc.)
- read_at (timestamp, nullable)
- created_at
```

**UI Features:**
- List all notifications (paginated, 20 per page)
- Unread badge count
- Filter by read/unread
- Mark individual as read
- Mark all as read
- Delete notification
- Link from notification to related resource (report, feedback, etc.)

---

### Phase 4 (Testing, Polish & Scale) - Refinement
**Status:** Not started  
**Impact:** Medium

#### 4.1 **Dashboard Performance Optimization**
- Add DataTables to reports list (sorting, searching, pagination)
- Add Charts.js progress visualization
  - Chart 1: Completion percentage over time
  - Chart 2: Reports submitted vs due
  - Chart 3: Feedback ratings trend

#### 4.2 **Mobile Responsiveness**
- Ensure all cards stack properly on mobile
- Mobile-friendly file upload
- Touch-friendly action buttons

#### 4.3 **Export Functionality**
- Download complete internship summary as PDF
- Export reports and feedback
- Export all documents as ZIP

#### 4.4 **Testing**
```
Feature Tests Needed:
- Student can view own internship data
- Student cannot view other students' internships
- Student can submit weekly report with validation
- Student can upload documents with type restrictions
- Student cannot upload company-only document types
- Student can view feedback from faculty
- Student receives notifications
- Access control policies work (403 on unauthorized access)
```

---

## Specific Changes & Additions Checklist

### Models & Database

#### NEW Models:
- [ ] `App\Models\Student` - extends `User`, has profile data
- [ ] `App\Models\Internship` - core internship record
- [ ] `App\Models\WeeklyReport` - student progress tracking
- [ ] `App\Models\Feedback` - faculty supervisor feedback
- [ ] `App\Models\InternshipDocument` - uploaded documents
- [ ] `App\Models\FacultySupervisor` - faculty profile
- [ ] `App\Models\CompanyMentor` - mentor profile
- [ ] `App\Models\Company` - company info

#### Migrations:
- [ ] Create `students` table with FK to `users`
- [ ] Create `internships` table with all required columns
- [ ] Create `weekly_reports` table
- [ ] Create `feedback` table
- [ ] Create `internship_documents` table
- [ ] Create `faculty_supervisors` table
- [ ] Create `company_mentors` table
- [ ] Create `companies` table
- [ ] Create `faculty_supervisor_assignments` table

### Controllers

#### NEW Controllers:
- [ ] `StudentDashboardController` - main dashboard logic
- [ ] `InternshipController` - internship views
- [ ] `WeeklyReportController` - CRUD + submission
- [ ] `FeedbackController` - view feedback
- [ ] `DocumentController` - upload/download
- [ ] `NotificationController` - notification listing

### Views

#### NEW/UPDATE Views:
- [ ] `dashboard.blade.php` - bind to real data (company, position, status, dates)
- [ ] `internship/index.blade.php` - update with real data, add key contacts card
- [ ] `reports/index.blade.php` - list view + create form
- [ ] `reports/show.blade.php` - view single report
- [ ] `reports/edit.blade.php` - edit draft
- [ ] `feedback/index.blade.php` - list feedback
- [ ] `documents/index.blade.php` - list docs, upload form
- [ ] `notifications/index.blade.php` - notification bell + center
- [ ] `components/internship-summary.blade.php` - reusable card
- [ ] `components/document-upload.blade.php` - reusable upload
- [ ] `components/notification-bell.blade.php` - header notification icon

### API Routes & Endpoints

#### NEW Routes (in `routes/api.php`):
```php
Route::middleware('auth:sanctum')->group(function () {
    // Internships
    Route::get('/internships/{internship}', 'InternshipController@show');
    
    // Weekly Reports
    Route::get('/internships/{internship}/reports', 'WeeklyReportController@index');
    Route::post('/internships/{internship}/reports', 'WeeklyReportController@store');
    Route::get('/reports/{report}', 'WeeklyReportController@show');
    Route::put('/reports/{report}', 'WeeklyReportController@update');
    Route::post('/reports/{report}/submit', 'WeeklyReportController@submit');
    Route::delete('/reports/{report}', 'WeeklyReportController@destroy');
    
    // Feedback
    Route::get('/internships/{internship}/feedback', 'FeedbackController@index');
    Route::get('/feedback/{feedback}', 'FeedbackController@show');
    
    // Documents
    Route::get('/internships/{internship}/documents', 'DocumentController@index');
    Route::post('/internships/{internship}/documents', 'DocumentController@store');
    Route::get('/documents/{document}/download', 'DocumentController@download');
    Route::delete('/documents/{document}', 'DocumentController@destroy');
    
    // Notifications
    Route::get('/notifications', 'NotificationController@index');
    Route::patch('/notifications/{notification}/read', 'NotificationController@markRead');
    Route::patch('/notifications/read-all', 'NotificationController@markAllRead');
});
```

### Form Requests (Validation)

#### NEW Form Requests:
- [ ] `StoreWeeklyReportRequest` - validate report submission
- [ ] `UpdateWeeklyReportRequest` - validate report update
- [ ] `UploadDocumentRequest` - validate file upload

### Policies

#### NEW Policies:
- [ ] `InternshipPolicy` - student can only view own internship
- [ ] `WeeklyReportPolicy` - student can only manage own reports
- [ ] `FeedbackPolicy` - student can only view feedback for own reports
- [ ] `DocumentPolicy` - student can only upload/download own internship docs
- [ ] `NotificationPolicy` - user can only see own notifications

### Authorization Middleware

#### Route Protection:
- [ ] Add `role:student` middleware to all student routes
- [ ] Add `can:view,internship` middleware to internship views
- [ ] Add `can:view,report` middleware to report views

### Events & Notifications

#### NEW Event Classes:
- [ ] `InternshipAssignedToStudent`
- [ ] `FeedbackSubmittedToStudent`
- [ ] `DocumentUploadedForStudent`
- [ ] `MentorVerificationCompleted`
- [ ] `InternshipStatusChanged`

#### Notification Classes:
- [ ] `FeedbackNotification` - send when feedback created
- [ ] `AssignmentNotification` - send when assigned
- [ ] `DocumentUploadNotification` - send when doc uploaded
- [ ] `StatusChangeNotification` - send when status changes

### CSS/JS Components

#### NEW Components:
- [ ] Notification bell icon (header)
- [ ] Notification dropdown menu
- [ ] Document upload modal
- [ ] Report submission modal
- [ ] Confirmation dialogs (SweetAlert2)
- [ ] Progress chart (Chart.js)

### Testing

#### Feature Tests:
- [ ] Student dashboard loads with real data
- [ ] Student can submit weekly report
- [ ] Student cannot submit incomplete report
- [ ] Student receives validation errors
- [ ] Student can upload documents with type check
- [ ] Student cannot upload company-only documents
- [ ] Student can view feedback
- [ ] Student cannot view other students' data
- [ ] Student sees notifications
- [ ] Access control returns 403 for unauthorized access

---

## Implementation Priority

### Priority 1 (CRITICAL - Phase 2):
1. Create `Student`, `Internship`, `Company` models + migrations
2. Update dashboard to show real internship data
3. Add role-based middleware to routes
4. Create basic student policy for authorization
5. Add key contacts card to internship view

### Priority 2 (CORE - Phase 3):
6. Implement weekly report submission (form, validation, storage)
7. Implement feedback viewing
8. Implement document upload/download with access control
9. Implement notifications system
10. Add API endpoints for all student actions

### Priority 3 (ENHANCEMENT - Phase 4):
11. Add DataTables sorting/filtering
12. Add Charts.js visualizations
13. Add export functionality
14. Mobile optimization
15. Performance optimization

---

## Code Examples

### Example: Update Dashboard to Show Real Data

**BEFORE (Current):**
```blade
<p class="text-slate-800 font-semibold mt-1">
    {{ $internship->position ?? 'Software Engineering Intern' }}
    <span class="text-slate-400 font-normal">@</span>
    {{ $internship->company ?? 'TechCore Systems' }}
</p>
```

**AFTER (Recommended):**
```blade
@forelse($student->internship as $internship)
    <p class="text-slate-800 font-semibold mt-1">
        {{ $internship->position_title }}
        <span class="text-slate-400 font-normal">@</span>
        {{ $internship->company->name }}
    </p>
@empty
    <div class="bg-amber-50 border border-amber-200 text-amber-700 p-4 rounded">
        <p class="font-medium">No internship assigned yet</p>
        <p class="text-sm mt-1">Contact your administrator for assignment</p>
    </div>
@endforelse
```

### Example: StudentDashboardController

```php
<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Support\Facades\Auth;

class StudentDashboardController extends Controller
{
    public function index()
    {
        $student = Auth::user()->student;
        
        if (!$student) {
            return redirect()->route('login');
        }

        $internship = $student->internship()
            ->with([
                'company',
                'companyMentor.user',
                'facultySupervisor.user',
            ])
            ->first();

        $weeklyReports = $internship
            ? $internship->weeklyReports()
                ->latest('week_number')
                ->with('feedback')
                ->paginate(10)
            : collect();

        $notifications = Auth::user()
            ->notifications()
            ->latest()
            ->paginate(10);

        return view('dashboard', compact('student', 'internship', 'weeklyReports', 'notifications'));
    }
}
```

### Example: WeeklyReportPolicy

```php
<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WeeklyReport;

class WeeklyReportPolicy
{
    public function view(User $user, WeeklyReport $report)
    {
        // Student can view own reports
        return $report->internship->student->user_id === $user->id ||
               $report->internship->faculty_supervisor->user_id === $user->id;
    }

    public function update(User $user, WeeklyReport $report)
    {
        // Student can only edit draft reports
        return $report->internship->student->user_id === $user->id &&
               $report->submitted_at === null;
    }

    public function submit(User $user, WeeklyReport $report)
    {
        // Student can submit if not already submitted
        return $report->internship->student->user_id === $user->id &&
               $report->submitted_at === null;
    }

    public function delete(User $user, WeeklyReport $report)
    {
        // Student can delete draft reports
        return $report->internship->student->user_id === $user->id &&
               $report->submitted_at === null;
    }
}
```

---

## Database Diagram Reference

```
users
├── id (PK)
├── name
├── email
├── password
├── roles (via Spatie)
│
└── students (1:1)
    ├── id (PK)
    ├── user_id (FK) ← JOIN here for auth user
    ├── job_portal_student_id
    ├── student_id_number
    ├── program
    │
    └── internships (1:N)
        ├── id (PK)
        ├── student_id (FK)
        ├── company_id (FK) ──→ companies
        ├── company_mentor_id (FK) ──→ company_mentors ──→ users
        ├── faculty_supervisor_id (FK) ──→ faculty_supervisors ──→ users
        ├── position_title
        ├── start_date
        ├── end_date
        ├── status (enum)
        ├── mentor_verified_at
        │
        ├── weekly_reports (1:N)
        │   ├── id (PK)
        │   ├── internship_id (FK)
        │   ├── week_number
        │   ├── tasks_completed
        │   ├── submitted_at (NULL = draft)
        │   │
        │   └── feedback (1:N)
        │       ├── id (PK)
        │       ├── weekly_report_id (FK)
        │       ├── faculty_supervisor_id (FK)
        │       ├── comments
        │       ├── rating
        │       ├── created_at
        │
        └── internship_documents (1:N)
            ├── id (PK)
            ├── internship_id (FK)
            ├── uploaded_by_id (FK) ──→ users
            ├── document_type (enum)
            ├── original_filename
            ├── stored_filename (UUID)
            ├── file_size
            ├── created_at
```

---

## Security Considerations for Student Dashboard

1. **Object-Level Authorization:** Always use Policies to check `student_id` match
   ```php
   $this->authorize('view', $internship); // Checks student owns it
   ```

2. **File Access Control:** Never serve files directly by ID
   ```php
   // WRONG: GET /storage/documents/{id}
   // RIGHT: GET /documents/{id}/download (checks auth + policy)
   ```

3. **Input Validation:** Validate all file uploads
   - Type whitelist (no .php, .exe)
   - Size limits
   - MIME type check

4. **Query Optimization:** Always scope to current user
   ```php
   $reports = $student->internship->weeklyReports;  // ✓ Scoped
   $reports = WeeklyReport::all();                  // ✗ Security risk!
   ```

5. **Sensitive Data:** Hide/mask information not relevant to student
   - Don't show admin notes
   - Don't show mentor's internal evaluation
   - Don't show other students' data

---

## Testing Checklist

- [ ] Student dashboard loads with real internship data
- [ ] Days remaining calculated correctly
- [ ] Status badge shows correct color per status enum
- [ ] Key contacts card displays mentor and supervisor info
- [ ] Weekly reports list shows all reports with correct status
- [ ] Report submission form validates all required fields
- [ ] Student cannot submit empty report
- [ ] Feedback view displays all feedback for student's internship
- [ ] Student can download documents
- [ ] Student cannot download documents from other internships
- [ ] Student cannot upload company-only document types
- [ ] Notification center shows all events
- [ ] Unread notification count is accurate
- [ ] Mark-as-read functionality works
- [ ] All student routes require `auth:sanctum` + `role:student`
- [ ] Policy denials return 403
- [ ] No SQL injection vulnerabilities in list views
- [ ] Performance: Dashboard loads in < 500ms
- [ ] Mobile responsive: All cards stack on small screens
- [ ] File uploads: Large files rejected with clear error
- [ ] File uploads: Spoofed extensions rejected

---

## Conclusion

The student dashboard requires substantial implementation work to meet the system requirements. The current skeleton exists but lacks:

1. **Data binding** to real database records
2. **Form submissions** for weekly reports and documents
3. **Access control** policies and authorization checks
4. **Notification system** for real-time updates
5. **API endpoints** for asynchronous student actions
6. **Comprehensive validation** and error handling

Prioritize **Priority 1** items (data binding + auth) first to establish a secure foundation, then move to **Priority 2** (core workflows) for Phase 3 implementation.

---

**Document Prepared:** 2026-07-27  
**Next Review Date:** After Phase 2 completion  
**Owner:** Engineering Team
