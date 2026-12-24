{{-- resources/views/admin/partials/faculty-supervisors.blade.php --}}
<div
    x-data="{
        ...sectionData('{{ route('admin.api.facultySupervisors') }}', 'faculty'),
        showModal: false,
        submitting: false,
        deactivatingId: null,
        formError: null,
        actionError: null,
        actionSuccess: null,
        eligibleUsers: [],
        loadingUsers: false,
        form: { user_id: '', department: '', designation: '' },

        async openModal() {
            this.showModal = true;
            this.formError = null;
            this.form = { user_id: '', department: '', designation: '' };
            this.loadingUsers = true;
            try {
                const res = await window.fetch('{{ route('admin.api.eligibleFacultySupervisorUsers') }}', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const json = await res.json();
                this.eligibleUsers = json.data.items ?? [];
            } catch (e) {
                this.formError = 'Could not load users.';
            } finally {
                this.loadingUsers = false;
            }
        },

        async submitFacultySupervisor() {
            this.formError = null;
            if (!this.form.user_id || !this.form.department) {
                this.formError = 'User and department are required.';
                return;
            }
            this.submitting = true;
            try {
                const json = await this.postAction('{{ route('admin.facultySupervisors.store') }}', this.form);
                this.items.unshift(json.data);
                this.showModal = false;
            } catch (e) {
                this.formError = e.message || 'Could not create faculty supervisor. Check the fields and try again.';
            } finally {
                this.submitting = false;
            }
        },

        async deactivate(f) {
            if (!f.user_id || f.is_active === false) return;
            if (!confirm('Deactivate ' + (f.name || 'this faculty supervisor') + '? Their login will be blocked and open sessions ended; internship history is kept.')) return;
            this.deactivatingId = f.id;
            this.actionError = null;
            this.actionSuccess = null;
            try {
                await this.postAction('/admin/users/' + f.user_id + '/deactivate', {}, 'POST');
                this.actionSuccess = (f.name || 'Faculty supervisor') + ' deactivated. Past internship records are preserved.';
                await this.fetch();
            } catch (e) {
                this.actionError = e.message || 'Could not deactivate faculty supervisor.';
            } finally {
                this.deactivatingId = null;
            }
        }
    }"
    x-init="init()"
>
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-slate-800">Faculty Supervisors</h2>
            <button
                type="button"
                @click="openModal()"
                class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                Add Faculty Supervisor
            </button>
        </div>
        <div x-show="actionSuccess" x-cloak class="mb-4 flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            <span x-text="actionSuccess"></span>
            <button type="button" @click="actionSuccess = null" class="text-emerald-500 hover:text-emerald-700" aria-label="Dismiss">&times;</button>
        </div>
        <div x-show="actionError" x-cloak class="mb-4 flex items-start justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <span x-text="actionError"></span>
            <button type="button" @click="actionError = null" class="text-rose-500 hover:text-rose-700" aria-label="Dismiss">&times;</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                        <th class="py-2 font-medium">Name</th>
                        <th class="py-2 font-medium">Department</th>
                        <th class="py-2 font-medium">Assigned Students</th>
                        <th class="py-2 font-medium">Reports Pending Review</th>
                        <th class="py-2 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading"><tr><td colspan="5" class="py-6 text-center text-slate-400">Loading…</td></tr></template>
                    <template x-if="!loading && items.length === 0"><tr><td colspan="5" class="py-6 text-center text-slate-400">No faculty supervisors yet.</td></tr></template>
                    <template x-for="f in items" :key="f.id">
                        <tr>
                            <td class="py-3 font-medium text-slate-700">
                                <span x-text="f.name"></span>
                                <span x-show="f.is_active === false" class="ml-2 text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-400">Inactive</span>
                            </td>
                            <td class="py-3 text-slate-500" x-text="f.department || '—'"></td>
                            <td class="py-3 text-slate-500" x-text="f.assigned_students_count"></td>
                            <td class="py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full"
                                      :class="f.pending_reports_count > 0 ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600'"
                                      x-text="f.pending_reports_count"></span>
                            </td>
                            <td class="py-3 text-right">
                                <button type="button" x-show="f.is_active !== false && f.user_id" @click="deactivate(f)" :disabled="deactivatingId === f.id"
                                        class="text-xs font-semibold text-rose-600 hover:text-rose-700 disabled:opacity-40"
                                        x-text="deactivatingId === f.id ? 'Deactivating…' : 'Deactivate'"></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===================== Add Faculty Supervisor modal — mirrors Register Company ===================== --}}
    <div
        x-show="showModal"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4"
        @keydown.escape.window="showModal = false"
    >
        <div @click.outside="showModal = false" class="bg-white rounded-2xl w-full max-w-md p-6 shadow-xl">
            <h3 class="text-lg font-semibold text-slate-800 mb-5">Add Faculty Supervisor</h3>

            <template x-if="formError">
                <p class="text-sm text-rose-600 bg-rose-50 rounded-lg px-3 py-2 mb-4" x-text="formError"></p>
            </template>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1">User</label>
                    <select
                        x-model="form.user_id"
                        :disabled="loadingUsers"
                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="" x-text="loadingUsers ? 'Loading users…' : 'Select a user'"></option>
                        <template x-for="u in eligibleUsers" :key="u.id">
                            <option :value="u.id" x-text="u.name + ' (' + u.email + ')'"></option>
                        </template>
                    </select>
                    <p class="text-xs text-slate-400 mt-1" x-show="!loadingUsers && eligibleUsers.length === 0">
                        No eligible users — everyone is already a faculty supervisor.
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1">Department</label>
                    <input type="text" x-model="form.department"
                           class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1">Designation</label>
                    <input type="text" x-model="form.designation"
                           class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button
                    type="button"
                    @click="submitFacultySupervisor()"
                    :disabled="submitting"
                    class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm font-medium py-2.5 rounded-lg transition"
                >
                    <span x-show="!submitting">Add Faculty Supervisor</span>
                    <span x-show="submitting">Saving…</span>
                </button>
                <button type="button" @click="showModal = false" class="text-sm font-medium text-slate-500 hover:text-slate-700 px-3">
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>