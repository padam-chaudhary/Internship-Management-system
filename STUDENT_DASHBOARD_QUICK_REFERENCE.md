# QUICK REFERENCE: Student Dashboard Enhancements

## 🎯 Top 10 Things to Change/Add

### ✨ CRITICAL - Do First (Phase 2)

1. **Bind Dashboard to Real Data**
   - Location: `resources/views/dashboard.blade.php`
   - Change: Mock data → Real `internships` table query
   - Impact: Dashboard shows actual company, position, dates, status

2. **Add Role-Based Middleware**
   - Location: `routes/web.php`
   - Change: Add `role:student` to all student routes
   - Impact: Only students can access student dashboard

3. **Create Student Model**
   - Location: `app/Models/Student.php`
   - New file with relationships to `User` and `Internship`
   - Impact: Enable data queries through eloquent

4. **Create Internship Model**
   - Location: `app/Models/Internship.php`
   - Relationships to: Student, Company, Mentor, Supervisor
   - Impact: Core data access object

5. **Add Key Contacts Card**
   - Location: `resources/views/internship/index.blade.php`
   - Add card showing Faculty Supervisor + Company Mentor
   - Impact: Students know who to contact

### 🔧 IMPORTANT - Phase 3

6. **Implement Weekly Reports**
   - Features: Submit, edit drafts, view all with feedback
   - Files: Controller, Form Request, Policy, Views
   - Impact: Core monitoring loop

7. **Implement Feedback Viewing**
   - Features: List feedback, view per report, show ratings
   - Impact: Students see supervisor progress comments

8. **Implement Document Management**
   - Features: Upload, download, categorize by type
   - Restrictions: Students can't upload company docs
   - Impact: Secure document storage and access

9. **Implement Notifications**
   - Features: Notification bell, center, mark as read
   - Impact: Real-time event awareness

10. **Add API Endpoints**
    - Endpoints: For reports, documents, feedback, notifications
    - Impact: Support async interactions without page reloads

---

## 📋 Implementation Checklist by Phase

### Phase 1 (Foundation) - NOW

```
MODELS:
☐ Student.php (with relationships)
☐ Internship.php
☐ Company.php

MIGRATIONS:
☐ Create students table
☐ Create internships table
☐ Create companies table

ROUTES:
☐ Add role:student middleware to routes

VIEWS:
☐ Update dashboard.blade.php with real data
☐ Update internship/index.blade.php with real data

TESTS:
☐ Student dashboard loads with data
☐ Role middleware blocks non-students
```

### Phase 2 (Core Management) - NEXT

```
MODELS:
☐ WeeklyReport.php
☐ Feedback.php
☐ InternshipDocument.php
☐ FacultySupervisor.php
☐ CompanyMentor.php

MIGRATIONS:
☐ weekly_reports table
☐ feedback table
☐ internship_documents table
☐ faculty_supervisors table
☐ company_mentors table
☐ faculty_supervisor_assignments table

CONTROLLERS:
☐ WeeklyReportController
☐ FeedbackController
☐ DocumentController

POLICIES:
☐ InternshipPolicy
☐ WeeklyReportPolicy
☐ FeedbackPolicy
☐ DocumentPolicy

VIEWS:
☐ reports/index.blade.php (list + create)
☐ reports/show.blade.php
☐ reports/edit.blade.php
☐ feedback/index.blade.php
☐ documents/index.blade.php

API ROUTES:
☐ Weekly reports endpoints
☐ Feedback endpoints
☐ Document endpoints

TESTS:
☐ Report submission with validation
☐ Document upload type restrictions
☐ Authorization policies
```

### Phase 3 (Polish) - LATER

```
☐ Notifications system
☐ DataTables integration
☐ Charts.js visualizations
☐ Export to PDF
☐ Mobile optimization
☐ Performance optimization
```

---

## 📁 Files to Create/Modify

### NEW Files to Create

**Models:**
```
app/Models/Student.php
app/Models/Internship.php
app/Models/WeeklyReport.php
app/Models/Feedback.php
app/Models/InternshipDocument.php
app/Models/FacultySupervisor.php
app/Models/CompanyMentor.php
app/Models/Company.php
```

**Controllers:**
```
app/Http/Controllers/StudentDashboardController.php
app/Http/Controllers/WeeklyReportController.php
app/Http/Controllers/FeedbackController.php
app/Http/Controllers/DocumentController.php
app/Http/Controllers/NotificationController.php
```

**Policies:**
```
app/Policies/InternshipPolicy.php
app/Policies/WeeklyReportPolicy.php
app/Policies/FeedbackPolicy.php
app/Policies/DocumentPolicy.php
```

**Form Requests:**
```
app/Http/Requests/StoreWeeklyReportRequest.php
app/Http/Requests/UpdateWeeklyReportRequest.php
app/Http/Requests/UploadDocumentRequest.php
```

**Views:**
```
resources/views/reports/create.blade.php
resources/views/reports/edit.blade.php
resources/views/reports/show.blade.php
resources/views/feedback/index.blade.php
resources/views/documents/upload-form.blade.php
resources/views/notifications/index.blade.php
```

**Migrations:**
```
database/migrations/2024_XX_XX_create_students_table.php
database/migrations/2024_XX_XX_create_internships_table.php
database/migrations/2024_XX_XX_create_companies_table.php
database/migrations/2024_XX_XX_create_weekly_reports_table.php
database/migrations/2024_XX_XX_create_feedback_table.php
database/migrations/2024_XX_XX_create_internship_documents_table.php
database/migrations/2024_XX_XX_create_faculty_supervisors_table.php
database/migrations/2024_XX_XX_create_company_mentors_table.php
database/migrations/2024_XX_XX_create_faculty_supervisor_assignments_table.php
```

### MODIFY Files

```
routes/web.php - Add role middleware + new routes
routes/api.php - Add API endpoints
resources/views/dashboard.blade.php - Bind real data
resources/views/internship/index.blade.php - Add contacts card + real data
app/Models/User.php - Add relationships
```

---

## 🔐 Security Essentials for Student Dashboard

1. **Always use Policies**
   ```php
   $this->authorize('view', $internship);  // ✓ Correct
   ```

2. **Scope queries to current user**
   ```php
   $reports = auth()->user()->student->internship->weeklyReports;  // ✓
   $reports = WeeklyReport::all();  // ✗ WRONG
   ```

3. **Validate file uploads**
   - No executable extensions
   - MIME type check
   - Size limits

4. **Use Form Requests**
   ```php
   public function store(StoreWeeklyReportRequest $request)  // Auto-validates
   ```

5. **Hide sensitive fields**
   - Don't show mentor's internal notes
   - Don't show admin fields
   - Don't show other students' data

---

## 🧪 Key Tests to Write

```php
// Student can see own dashboard
test('student_can_view_own_dashboard')

// Student cannot see other students' data
test('student_cannot_view_other_student_internship')

// Weekly report submission with validation
test('student_can_submit_weekly_report_with_validation')

// Document upload with type restrictions
test('student_cannot_upload_company_only_documents')

// Feedback display
test('student_can_view_feedback_on_reports')

// Authorization failures return 403
test('unauthorized_student_gets_403_on_internship_access')
```

---

## 📊 Data Flow Diagram

```
Student Login
    ↓
Dashboard Route (role:student middleware)
    ↓
StudentDashboardController
    ↓
Query: Student → Internship → Company/Mentor/Supervisor
    ↓
Render: dashboard.blade.php with $internship data
    ↓
Display: Company, Position, Status, Days Left, Contacts
    ↓
Student navigates to:
    ├─ /reports → List weekly reports
    ├─ /documents → Upload/view documents
    ├─ /feedback → View supervisor feedback
    └─ /notifications → View all events

Each action:
    ↓
API endpoint or form submission
    ↓
Form Request validates data
    ↓
Policy checks authorization
    ↓
Controller processes request
    ↓
Database transaction
    ↓
Notification fired (if applicable)
    ↓
Response returned to student
```

---

## 🚀 Quick Start: First Task

**"Get the dashboard showing real data"**

1. Create `app/Models/Student.php`:
```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $fillable = ['user_id', 'job_portal_student_id', 'student_id_number', 'program', 'batch_year'];
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    public function internship()
    {
        return $this->hasOne(Internship::class);
    }
}
```

2. Create `app/Models/Internship.php`:
```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Internship extends Model
{
    protected $fillable = ['student_id', 'company_id', 'position_title', 'start_date', 'end_date', 'status'];
    
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
    
    public function company()
    {
        return $this->belongsTo(Company::class);
    }
    
    public function companyMentor()
    {
        return $this->belongsTo(CompanyMentor::class);
    }
    
    public function facultySupervisor()
    {
        return $this->belongsTo(FacultySupervisor::class);
    }
}
```

3. Update `routes/web.php`:
```php
Route::get('/dashboard', function () {
    $student = auth()->user()->student;
    $internship = $student?->internship()->with('company')->first();
    return view('dashboard', compact('internship', 'student'));
})->middleware(['auth', 'verified', 'role:student'])->name('dashboard');
```

4. Update `resources/views/dashboard.blade.php`:
```blade
@forelse($student->internship as $internship)
    <p>{{ $internship->position_title }} @ {{ $internship->company->name }}</p>
@empty
    <p>No internship assigned yet</p>
@endforelse
```

**That's it! Start here.**

---

## 📞 Reference Links

- Architecture Docs: `docs/architecture.md`
- Database Docs: `docs/database.md`
- Phase Docs: `docs/phases.md`
- Security Docs: `docs/security.md`
- Detailed Analysis: `STUDENT_DASHBOARD_ANALYSIS.md` (this folder)

