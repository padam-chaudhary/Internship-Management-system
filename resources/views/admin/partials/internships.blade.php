{{-- resources/views/admin/partials/internships.blade.php --}}
<div x-data="{
        ...sectionData('{{ route('admin.api.internships') }}', 'internships'),
        createOpen: false, submitting: false, formError: null, loadingOptions: false,
        students: [], companies: [], faculty: [], mentors: [],
        form: { student_id: '', company_id: '', academic_mentor_id: '', company_supervisor_id: '', position: '', department: '', start_date: '', end_date: '', total_weeks: 24 },
        async openCreateModal() {
            this.createOpen = true;
            this.formError = null;
            this.loadingOptions = true;
            try {
                const [s, c, f, m] = await Promise.all([
                    window.fetch('{{ route('admin.api.students') }}?per_page=100', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(r => r.json()),
                    window.fetch('{{ route('admin.api.companies') }}?per_page=100', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(r => r.json()),
                    window.fetch('{{ route('admin.api.facultySupervisors') }}', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(r => r.json()),
                    window.fetch('{{ route('admin.api.companyMentors') }}', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(r => r.json()),
                ]);
                this.students = s.data?.items ?? s.data ?? [];
                this.companies = c.data?.items ?? c.data ?? [];
                this.faculty = f.data?.items ?? f.data ?? [];
                this.mentors = m.data?.items ?? m.data ?? [];
            } catch (e) {
                console.error(e);
                this.formError = 'Could not load student or company options.';
            } finally {
                this.loadingOptions = false;
            }
        },
        async updateStatus(internshipId, targetStatus, reason = null) {
            this.submitting = true;
            try {
                const payload = { status: targetStatus };
                if (reason) payload.reason = reason;
                await this.postAction(`/admin/internships/${internshipId}/status`, payload, 'PATCH');
                await this.fetch({ q: this.q, status: this.status });
            } catch (e) {
                alert('Failed to update status: ' + e.message);
            } finally {
                this.submitting = false;
            }
        },

        async terminate(row) {
            const reason = prompt(
                'Terminate the internship for ' + (row.student_name || 'this student') + '?\n\n' +
                'The record and its history are kept permanently but become read-only.\n' +
                'Enter a reason (optional):',
                ''
            );
            if (reason === null) return;
            await this.updateStatus(row.id, 'terminated', reason.trim() || null);
        },

        async assignSupervisor(internshipId, supervisorId) {
            this.submitting = true;
            try {
                await this.postAction(`/admin/internships/${internshipId}/assign-supervisor`, { faculty_supervisor_id: supervisorId }, 'POST');
                await this.fetch({ q: this.q, status: this.status });
            } catch (e) {
                alert('Failed to assign faculty supervisor: ' + e.message);
            } finally {
                this.submitting = false;
            }
        },

        async assignMentor(internshipId, mentorId) {
            this.submitting = true;
            try {
                await this.postAction(`/admin/internships/${internshipId}/assign-mentor`, { company_mentor_id: mentorId }, 'POST');
                await this.fetch({ q: this.q, status: this.status });
            } catch (e) {
                alert('Failed to assign company mentor: ' + e.message);
            } finally {
                this.submitting = false;
            }
        },

        async loadChecklist(internshipId) {
            this.submitting = true;
            try {
                const res = await window.fetch(`/admin/internships/${internshipId}/completion-checklist`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const json = await res.json();
                const items = json.data?.items ?? json.data ?? [];
                const summary = items.map(i => `- ${i.label}: ${i.met ? 'Met' : 'Not met'}`).join('\n') || 'No checklist items.';
                alert('Completion Checklist (internship #' + internshipId + ')\n\n' + summary);
            } catch (e) {
                alert('Failed to load checklist: ' + e.message);
            } finally {
                this.submitting = false;
            }
        },

        async submitCreate() {
            this.submitting = true; this.formError = null;
            try {
                await this.postAction('{{ route('admin.internships.store') }}', this.form);
                this.createOpen = false;
                this.form = { student_id: '', company_id: '', academic_mentor_id: '', company_supervisor_id: '', position: '', department: '', start_date: '', end_date: '', total_weeks: 24 };
                this.fetch({ q: this.q, status: this.status });
            } catch (e) {
                this.formError = 'Could not create internship — check the required fields.';
            } finally {
                this.submitting = false;
            }
        }
     }" x-init="init()">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div>
            <p class="text-xs font-semibold text-blue-600 uppercase tracking-wide">Admin Control Center</p>
            <h2 class="text-lg font-semibold text-slate-800">Internship Directory</h2>
            <p class="text-xs text-slate-400 mt-0.5">Manage student placement records, mentor assignments, and verification statuses.</p>
        </div>
        <div>
            <button @click="openCreateModal()" class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Register New Internship
            </button>
        </div>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <template x-for="card in [
            { label: 'Active', key: 'active', color: 'text-blue-600' },
            { label: 'Pending', key: 'pending', color: 'text-amber-600' },
            { label: 'Completed', key: 'completed', color: 'text-emerald-600' },
            { label: 'Terminated', key: 'terminated', color: 'text-rose-600' },
        ]" :key="card.key">
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <p class="text-xs font-medium text-slate-400 uppercase tracking-wide" x-text="card.label"></p>
                <p class="text-xl font-bold mt-1" :class="card.color" x-text="meta.counts ? meta.counts[card.key] ?? 0 : 0"></p>
            </div>
        </template>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        {{-- Filters --}}
        <div class="flex flex-col md:flex-row md:items-center gap-3 mb-4">
            <input type="text" x-model="q" @input.debounce.400ms="fetch({ q, status })"
                   placeholder="Search by student or company…"
                   class="text-sm px-3 py-2 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 w-full md:w-72">
            <select x-model="status" @change="fetch({ q, status })"
                    class="text-sm px-3 py-2 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">All Statuses</option>
                <option value="pending_assignment">Pending assignment</option>
                <option value="pending_verification">Pending verification</option>
                <option value="in_progress">In progress</option>
                <option value="disputed">Disputed</option>
                <option value="completed">Completed</option>
                <option value="terminated">Terminated</option>
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                        <th class="py-2 font-medium">Student</th>
                        <th class="py-2 font-medium">Company</th>
                        <th class="py-2 font-medium">Mentorship Team</th>
                        <th class="py-2 font-medium">Status</th>
                        <th class="py-2 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading"><tr><td colspan="5" class="py-6 text-center text-slate-400">Loading…</td></tr></template>
                    <template x-if="!loading && items.length === 0"><tr><td colspan="5" class="py-6 text-center text-slate-400">No internships match these filters.</td></tr></template>
                    <template x-for="row in items" :key="row.id">
                        <tr>
                            <td class="py-3">
                                <p class="font-medium text-slate-700" x-text="row.student_name"></p>
                                <p class="text-xs text-slate-400" x-text="row.student_id_number ? 'ID ' + row.student_id_number : ''"></p>
                            </td>
                            <td class="py-3">
                                <p class="font-medium text-slate-700" x-text="row.company_name"></p>
                                <p class="text-xs text-slate-400" x-text="row.position_title"></p>
                            </td>
                            <td class="py-3 text-xs text-slate-500">
                                <p x-text="'Mentor: ' + (row.mentor_name || '—')"></p>
                                <p x-text="'Faculty: ' + (row.faculty_name || '—')"></p>
                            </td>
                            <td class="py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full capitalize"
                                      :class="{
                                          'bg-amber-50 text-amber-600': ['pending_assignment','pending_verification'].includes(row.status),
                                          'bg-blue-50 text-blue-600': row.status === 'in_progress',
                                          'bg-emerald-50 text-emerald-600': row.status === 'completed',
                                          'bg-rose-50 text-rose-600': ['terminated','disputed'].includes(row.status),
                                      }"
                                      x-text="row.status ? row.status.charAt(0) + row.status.slice(1).toLowerCase() : ''"></span>
                            </td>
<td class="py-3 text-right">
                                <button @click="$dispatch('view-internship', row)"
                                        class="text-xs font-semibold text-blue-600 hover:text-blue-700">View</button>
                                <button @click="$dispatch('edit-internship', row)"
                                        class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 ml-2">Edit</button>
                                <button x-show="row.status === 'pending_assignment'" @click="updateStatus(row.id, 'pending_verification')"
                                        class="text-xs font-semibold text-amber-600 hover:text-amber-700 ml-2">Assign Mentor & Verify</button>
                                <button x-show="['pending_assignment','pending_verification','in_progress','disputed'].includes(row.status)"
                                        @click="terminate(row)" :disabled="submitting"
                                        class="text-xs font-semibold text-rose-600 hover:text-rose-700 disabled:opacity-40 ml-2">Terminate</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex items-center justify-between mt-4 text-xs text-slate-400" x-show="meta.last_page > 1">
            <span x-text="'Showing page ' + (meta.current_page || 1) + ' of ' + (meta.last_page || 1)"></span>
            <div class="flex gap-2">
                <button @click="fetch({ q, status, page: (meta.current_page||1) - 1 })" :disabled="(meta.current_page||1) <= 1"
                        class="px-3 py-1 rounded-lg border border-slate-200 disabled:opacity-40">Previous</button>
                <button @click="fetch({ q, status, page: (meta.current_page||1) + 1 })" :disabled="(meta.current_page||1) >= (meta.last_page||1)"
                        class="px-3 py-1 rounded-lg border border-slate-200 disabled:opacity-40">Next</button>
            </div>
        </div>
    </div>

    {{-- Register New Internship Modal (Matches Screenshot Layout) --}}
    <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="createOpen = false">
        <div @click.outside="createOpen = false" class="bg-white rounded-2xl w-full max-w-lg p-6 shadow-xl" x-show="createOpen" x-transition>
            <h3 class="text-lg font-semibold text-slate-800 mb-1">Register New Internship</h3>
            <p class="text-xs text-slate-400 mb-4">Assign a student to a company placement with dynamic mentors and supervisors.</p>

            <p x-show="formError" x-text="formError" class="text-sm text-rose-600 bg-rose-50 border border-rose-200 p-2.5 rounded-lg mb-3"></p>

            <div class="space-y-3 text-sm">
                {{-- Student --}}
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Student <span class="text-rose-500">*</span></label>
                    <select x-model="form.student_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" x-text="loadingOptions ? 'Loading students...' : 'Select Student...'"></option>
                        <template x-for="s in students" :key="s.student_id || s.id">
                            <option :value="s.student_id || s.id" x-text="s.name + (s.student_id_number ? ' (' + s.student_id_number + ')' : '') + (s.program ? ' - ' + s.program : '')"></option>
                        </template>
                    </select>
                </div>

                {{-- Company --}}
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Company <span class="text-rose-500">*</span></label>
                    <select x-model="form.company_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" x-text="loadingOptions ? 'Loading companies...' : 'Select Company...'"></option>
                        <template x-for="c in companies" :key="c.id">
                            <option :value="c.id" x-text="c.name + (c.industry ? ' (' + c.industry + ')' : '')"></option>
                        </template>
                    </select>
                </div>

                {{-- Position & Department --}}
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Position Title <span class="text-rose-500">*</span></label>
                        <input type="text" x-model="form.position" placeholder="e.g. Software Engineer Intern" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Department</label>
                        <input type="text" x-model="form.department" placeholder="e.g. Engineering" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                {{-- Dates --}}
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Start Date <span class="text-rose-500">*</span></label>
                        <input type="date" x-model="form.start_date" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">End Date <span class="text-rose-500">*</span></label>
                        <input type="date" x-model="form.end_date" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                {{-- Company Mentor --}}
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Company Mentor (Supervisor)</label>
                    <select x-model="form.company_supervisor_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" x-text="loadingOptions ? 'Loading mentors...' : 'Select Company Mentor (Optional)...'"></option>
                        <template x-for="m in mentors" :key="m.id">
                            <option :value="m.id" x-text="m.name + (m.company_name ? ' (' + m.company_name + ')' : '') + (m.designation ? ' - ' + m.designation : '')"></option>
                        </template>
                    </select>
                </div>

                {{-- Academic Mentor --}}
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Academic Mentor (Faculty Supervisor)</label>
                    <select x-model="form.academic_mentor_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" x-text="loadingOptions ? 'Loading faculty...' : 'Select Faculty Supervisor (Optional)...'"></option>
                        <template x-for="f in faculty" :key="f.id">
                            <option :value="f.id" x-text="f.name + (f.department ? ' (' + f.department + ')' : '')"></option>
                        </template>
                    </select>
                </div>
            </div>

            <div class="flex gap-2 mt-6">
                <button @click="submitCreate()" :disabled="submitting" class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    <span x-show="!submitting">Register Internship</span>
                    <span x-show="submitting">Registering…</span>
                </button>
                <button @click="createOpen = false" class="px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700">Cancel</button>
            </div>
        </div>
    </div>

    {{-- Detail / verify modal --}}
    <div x-data="{
        open: false, row: null, editing: false, saving: false,
        newCompanyName: '', newPositionTitle: '', newMentorName: '', newFacultyName: '',
        mentorOptions: [], facultyOptions: [], loadingOptions: false,
        resetForm() {
            this.newCompanyName = this.row?.company_name || '';
            this.newPositionTitle = this.row?.position_title || '';
            this.newMentorName = this.row?.mentor_name || '';
            this.newFacultyName = this.row?.faculty_name || '';
        },
        close() {
            this.open = false; this.editing = false;
            this.newCompanyName = ''; this.newPositionTitle = ''; this.newMentorName = ''; this.newFacultyName = '';
        },
        async loadOptions() {
            this.loadingOptions = true;
            try {
                const [m, f] = await Promise.all([
                    window.fetch('{{ route('admin.api.companyMentors') }}', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(r => r.json()),
                    window.fetch('{{ route('admin.api.facultySupervisors') }}', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(r => r.json()),
                ]);
                this.mentorOptions = m.data?.items ?? m.data ?? [];
                this.facultyOptions = f.data?.items ?? f.data ?? [];
            } catch (e) {
                console.error(e);
            } finally {
                this.loadingOptions = false;
            }
        },
        eligibleMentors() {
            const company = (this.newCompanyName || '').trim().toLowerCase();
            return this.mentorOptions.filter(m =>
                m.is_active !== false &&
                (company === '' || (m.company_name || '').trim().toLowerCase() === company)
            );
        },
        mentorNotFound() {
            const typed = (this.newMentorName || '').trim().toLowerCase();
            if (typed === '' || this.loadingOptions) return false;
            return !this.eligibleMentors().some(m => (m.name || '').trim().toLowerCase() === typed);
        },
        facultyNotFound() {
            const typed = (this.newFacultyName || '').trim().toLowerCase();
            if (typed === '' || this.loadingOptions) return false;
            return !this.facultyOptions.some(f => (f.name || '').trim().toLowerCase() === typed);
        },
        async saveEdit(id) {
            this.saving = true;
            try {
                const res = await window.fetch('/admin/internships/' + id, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        company_name: this.newCompanyName || undefined,
                        position_title: this.newPositionTitle || undefined,
                        company_supervisor_name: this.newMentorName.trim(),
                        academic_mentor_name: this.newFacultyName.trim()
                    })
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const firstError = json.errors ? Object.values(json.errors).flat()[0] : null;
                    throw new Error(firstError || json.message || 'Save failed');
                }
                Object.assign(this.row, json.data || {});
                this.editing = false;
                this.saving = false;
                this.resetForm();
            } catch (e) {
                console.error(e);
                this.saving = false;
                alert(e.message ? 'Failed to save changes: ' + e.message : 'Failed to save changes.');
            }
        }
    }"
         x-on:view-internship.window="row = $event.detail; open = true; editing = false; resetForm();"
         x-on:edit-internship.window="row = $event.detail; open = true; editing = true; resetForm(); loadOptions();"
         x-show="open" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <div @click.outside="close()" class="bg-white rounded-2xl w-full max-w-md max-h-[90vh] overflow-y-auto p-6 shadow-xl" x-show="open" x-transition>
            <template x-if="row">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <p class="text-xs font-semibold text-blue-600 uppercase tracking-wide">Internship</p>
                            <h3 class="text-lg font-semibold text-slate-800" x-text="row.student_name"></h3>
                        </div>
                        <button @click="close()" class="text-slate-400 hover:text-slate-600">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <dl class="space-y-2 text-sm mb-6">
                        <div class="flex justify-between"><dt class="text-slate-400">Company</dt><dd class="text-slate-700 font-medium" x-text="row.company_name"></dd></div>
                        <div class="flex justify-between"><dt class="text-slate-400">Position</dt><dd class="text-slate-700 font-medium" x-text="row.position_title"></dd></div>
                        <div class="flex justify-between"><dt class="text-slate-400">Company Mentor</dt><dd class="text-slate-700" x-text="row.mentor_name || '—'"></dd></div>
                        <div class="flex justify-between"><dt class="text-slate-400">Faculty Supervisor</dt><dd class="text-slate-700" x-text="row.faculty_name || '—'"></dd></div>
                        <div class="flex justify-between"><dt class="text-slate-400">Status</dt><dd class="text-slate-700 font-medium capitalize" x-text="(row.status || '').toLowerCase()"></dd></div>
                    </dl>

                    <template x-if="editing">
                        <div class="space-y-3 mt-4 pt-4 border-t border-slate-100">
                            <div>
                                <label class="text-xs font-medium text-slate-500 block mb-1">Company</label>
                                <input type="text" x-model="newCompanyName" :placeholder="row.company_name"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="text-xs font-medium text-slate-500 block mb-1">Position</label>
                                <input type="text" x-model="newPositionTitle" :placeholder="row.position_title"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="text-xs font-medium text-slate-500 block mb-1">Company Mentor</label>
                                <input type="text" x-model="newMentorName" list="edit-mentor-options" :placeholder="row.mentor_name || 'Company Mentor name'"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <datalist id="edit-mentor-options">
                                    <template x-for="m in eligibleMentors()" :key="m.id">
                                        <option :value="m.name" x-text="(m.company_name || '') + (m.designation ? ' — ' + m.designation : '')"></option>
                                    </template>
                                </datalist>
                                <p class="text-xs text-slate-400 mt-1" x-show="loadingOptions">Loading existing mentors…</p>
                                <p class="text-xs text-amber-600 mt-1" x-show="!loadingOptions && eligibleMentors().length === 0">No active Company Mentors for this company yet — add one under Company Mentors.</p>
                                <p class="text-xs text-red-500 mt-1" x-show="!loadingOptions && eligibleMentors().length > 0 && mentorNotFound()">Not found for this company — pick a suggestion or add the mentor under Company Mentors.</p>
                                <button type="button" x-show="!loadingOptions && eligibleMentors().length === 0" @click="window.location.hash = 'mentors'; close();"
                                        class="text-xs font-medium text-indigo-600 hover:text-indigo-700 mt-1">Open Company Mentors</button>
                            </div>
                            <div>
                                <label class="text-xs font-medium text-slate-500 block mb-1">Faculty Supervisor</label>
                                <input type="text" x-model="newFacultyName" list="edit-faculty-options" :placeholder="row.faculty_name || 'Faculty Supervisor name'"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <datalist id="edit-faculty-options">
                                    <template x-for="f in facultyOptions" :key="f.id">
                                        <option :value="f.name" x-text="(f.department || '')"></option>
                                    </template>
                                </datalist>
                                <p class="text-xs text-slate-400 mt-1" x-show="loadingOptions">Loading existing faculty…</p>
                                <p class="text-xs text-amber-600 mt-1" x-show="!loadingOptions && facultyOptions.length === 0">No Faculty Supervisors found — add one under Faculty Supervisors.</p>
                                <p class="text-xs text-red-500 mt-1" x-show="!loadingOptions && facultyOptions.length > 0 && facultyNotFound()">Not found — pick a suggestion or add the supervisor under Faculty Supervisors.</p>
                                <button type="button" x-show="!loadingOptions && facultyOptions.length === 0" @click="window.location.hash = 'faculty'; close();"
                                        class="text-xs font-medium text-indigo-600 hover:text-indigo-700 mt-1">Open Faculty Supervisors</button>
                            </div>
                            <button @click="saveEdit(row.id)" :disabled="saving || (!newCompanyName && !newPositionTitle)"
                                    class="w-full px-3 py-2 bg-indigo-600 text-white text-xs font-semibold rounded-lg hover:bg-indigo-700 disabled:opacity-50 transition">
                                <span x-show="!saving">Save Changes</span>
                                <span x-show="saving">Saving...</span>
                            </button>
                        </div>
                    </template>

                    <div class="flex gap-2 mt-6 pt-4 border-t border-slate-100">
                        <button @click="close()" class="px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700">Close</button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>