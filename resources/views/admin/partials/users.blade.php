{-- resources/views/admin/partials/users.blade.php --}
{-- Route: GET /api/users  →  UserManagementController@index --}
<div x-data="{
        ...sectionData('{{ route('admin.api.users') }}', 'users'),
        createOpen: false, submitting: false, formError: null, editingId: null, loadingCompanies: false,
        companies: [],
        form: { name: '', email: '', phone: '', role: 'student', student_code: '', program: '', department: '', designation: '', company_id: '', work_phone: '' },
        edit: { id: null, name: '', email: '', phone: '' },
        async openCreateModal() {
            this.createOpen = true; this.formError = null;
            this.form = { name: '', email: '', phone: '', role: 'student', student_code: '', program: '', department: '', designation: '', company_id: '', work_phone: '' };
            this.loadingCompanies = true;
            try {
                const res = await window.fetch('{{ route('admin.api.companies') }}?per_page=100', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const json = await res.json();
                this.companies = json.data?.items ?? json.data ?? [];
            } catch (e) {
                console.error(e);
                this.formError = 'Could not load companies.';
            } finally {
                this.loadingCompanies = false;
            }
        },
        roleFields(role) {
            const show = (field) => this.form.role === field;
            return { show };
        },
        async submitCreate() {
            this.submitting = true; this.formError = null;
            try {
                await this.postAction('{{ route('admin.users.store') }}', this.form);
                this.createOpen = false;
                this.fetch({ q: this.q });
            } catch (e) {
                this.formError = 'Could not create account — check the required fields.';
            } finally {
                this.submitting = false;
            }
        },
        async openEdit(user) {
            this.editingId = user.id;
            this.edit = { id: user.id, name: user.name, email: user.email, phone: user.phone ?? '' };
        },
        async submitEdit() {
            this.submitting = true; this.formError = null;
            try {
                await this.postAction(`/admin/users/${this.edit.id}`, {
                    name: this.edit.name,
                    email: this.edit.email,
                    phone: this.edit.phone,
                });
                this.editingId = null;
                this.fetch({ q: this.q });
            } catch (e) {
                this.formError = 'Could not update account.';
            } finally {
                this.submitting = false;
            }
        },
        async deactivate(user) {
            if (!confirm(`Deactivate ${user.name} (${user.email})? This blocks their login and ends open sessions.`)) return;
            this.submitting = true;
            try {
                await this.postAction(`/admin/users/${user.id}/deactivate`, {}, 'POST');
                this.fetch({ q: this.q });
            } catch (e) {
                alert('Failed to deactivate account: ' + e.message);
            } finally {
                this.submitting = false;
            }
        },
        async updateRoles(user) {
            const roles = prompt(`Set roles for ${user.name} (comma-separated, e.g. student,faculty_supervisor):`, user.roles?.map(r => r.name).join(','));
            if (roles === null) return;
            const roleList = roles.split(',').map(r => r.trim()).filter(Boolean);
            this.submitting = true;
            try {
                await this.postAction(`/admin/users/${user.id}/roles`, { roles: roleList });
                this.fetch({ q: this.q });
            } catch (e) {
                alert('Failed to update roles: ' + e.message);
            } finally {
                this.submitting = false;
            }
        },
    }" x-init="init()">

    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="font-semibold text-slate-800">User Accounts</h2>
                <p class="text-xs text-slate-400" x-text="meta.total ? meta.total + ' provisioned accounts' : ''"></p>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" x-model="q" @input.debounce.400ms="fetch({ q })" placeholder="Search by name or email…"
                       class="text-sm px-3 py-2 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 w-64">
                <button @click="openCreateModal()" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-3 py-2 rounded-lg transition">+ Add User</button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                        <th class="py-2 font-medium">Name</th>
                        <th class="py-2 font-medium">Email</th>
                        <th class="py-2 font-medium">Role(s)</th>
                        <th class="py-2 font-medium">Status</th>
                        <th class="py-2 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading"><tr><td colspan="5" class="py-6 text-center text-slate-400">Loading…</td></tr></template>
                    <template x-if="!loading && items.length === 0"><tr><td colspan="5" class="py-6 text-center text-slate-400">No users found.</td></tr></template>
                    <template x-for="u in items" :key="u.id">
                        <tr>
                            <td class="py-3 font-medium text-slate-700" x-text="u.name"></td>
                            <td class="py-3 text-slate-500" x-text="u.email"></td>
                            <td class="py-3 text-slate-500">
                                <template x-for="r in (u.roles || [])" :key="r.name">
                                    <span class="inline-block text-xs font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 mr-1 mb-1" x-text="r.name"></span>
                                </template>
                                <span x-show="!(u.roles || []).length" class="text-xs text-slate-400 italic">—</span>
                            </td>
                            <td class="py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full capitalize"
                                      :class="{
                                          'bg-emerald-50 text-emerald-600': u.is_active,
                                          'bg-rose-50 text-rose-600': !u.is_active,
                                      }"
                                      x-text="u.is_active ? 'active' : 'inactive'"></span>
                            </td>
                            <td class="py-3 text-right">
                                <button @click="openEdit(u)" :disabled="editingId !== null && editingId !== u.id"
                                        class="text-xs font-semibold text-blue-600 hover:text-blue-700 mr-2 disabled:opacity-50">Edit</button>
                                <button @click="updateRoles(u)" :disabled="submitting"
                                        class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 mr-2 disabled:opacity-50">Roles</button>
                                <button @click="deactivate(u)" :disabled="submitting || u.is_active === false"
                                        class="text-xs font-semibold text-rose-600 hover:text-rose-700 disabled:opacity-50"
                                        :class="u.is_active === false ? 'opacity-40' : ''">{ u.is_active ? 'Deactivate' : 'Inactive' }</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between mt-4 text-xs text-slate-400" x-show="meta.last_page > 1">
            <span x-text="'Showing page ' + (meta.current_page || 1) + ' of ' + (meta.last_page || 1)"></span>
            <div class="flex gap-2">
                <button @click="fetch({ q, page: (meta.current_page||1) - 1 })" :disabled="(meta.current_page||1) <= 1"
                        class="px-3 py-1 rounded-lg border border-slate-200 disabled:opacity-40">Previous</button>
                <button @click="fetch({ q, page: (meta.current_page||1) + 1 })" :disabled="(meta.current_page||1) >= (meta.last_page||1)"
                        class="px-3 py-1 rounded-lg border border-slate-200 disabled:opacity-40">Next</button>
            </div>
        </div>
    </div>

    {{-- Edit account modal --}}
    <div x-show="editingId" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="editingId = null">
        <div @click.outside="editingId = null" class="bg-white rounded-2xl w-full max-w-md p-6 shadow-xl" x-show="editingId" x-transition>
            <h3 class="text-lg font-semibold text-slate-800 mb-1">Edit Account</h3>
            <p class="text-xs text-slate-400 mb-4" x-text="edit.name"></p>
            <p x-show="formError" x-text="formError" class="text-sm text-rose-600 bg-rose-50 border border-rose-200 p-2.5 rounded-lg mb-3"></p>

            <div class="space-y-3 text-sm">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Name</label>
                    <input type="text" x-model="edit.name" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Email</label>
                    <input type="email" x-model="edit.email" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Phone</label>
                    <input type="tel" x-model="edit.phone" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div class="flex gap-2 mt-6">
                <button @click="submitEdit()" :disabled="submitting" class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    <span x-show="!submitting">Save Changes</span>
                    <span x-show="submitting">Saving…</span>
                </button>
                <button @click="editingId = null" class="px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700">Cancel</button>
            </div>
        </div>
    </div>

    {{-- Create account modal --}}
    <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="createOpen = false">
        <div @click.outside="createOpen = false" class="bg-white rounded-2xl w-full max-w-md p-6 shadow-xl" x-show="createOpen" x-transition>
            <h3 class="text-lg font-semibold text-slate-800 mb-1">Create User Account</h3>
            <p class="text-xs text-slate-400 mb-4">New accounts receive a password-set link by email.</p>
            <p x-show="formError" x-text="formError" class="text-sm text-rose-600 bg-rose-50 border border-rose-200 p-2.5 rounded-lg mb-3"></p>

            <div class="space-y-3 text-sm">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Full Name <span class="text-rose-500">*</span></label>
                    <input type="text" x-model="form.name" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Email <span class="text-rose-500">*</span></label>
                    <input type="email" x-model="form.email" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Phone</label>
                    <input type="tel" x-model="form.phone" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Role <span class="text-rose-500">*</span></label>
                    <select x-model="form.role" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="student">Student</option>
                        <option value="faculty_supervisor">Faculty Supervisor</option>
                        <option value="company_mentor">Company Mentor</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div x-show="form.role === 'student'" class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Student Code</label>
                        <input type="text" x-model="form.student_code" placeholder="e.g. STU-2026-001" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Program</label>
                        <input type="text" x-model="form.program" placeholder="e.g. Computer Science" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div x-show="form.role === 'faculty_supervisor'" class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Department</label>
                        <input type="text" x-model="form.department" placeholder="e.g. Engineering" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Designation</label>
                        <input type="text" x-model="form.designation" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div x-show="form.role === 'company_mentor'" class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Company <span class="text-rose-500">*</span></label>
                        <select x-model="form.company_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="" x-text="loadingCompanies ? 'Loading companies...' : 'Select Company...'"></option>
                            <template x-for="c in companies" :key="c.id">
                                <option :value="c.id" x-text="c.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Designation</label>
                        <input type="text" x-model="form.designation" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Work Phone</label>
                        <input type="tel" x-model="form.work_phone" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <div class="flex gap-2 mt-6">
                <button @click="submitCreate()" :disabled="submitting" class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    <span x-show="!submitting">Create Account</span>
                    <span x-show="submitting">Creating…</span>
                </button>
                <button @click="createOpen = false" class="px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700">Cancel</button>
            </div>
        </div>
    </div>
</div>
