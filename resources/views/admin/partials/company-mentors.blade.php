{{-- resources/views/admin/partials/company-mentors.blade.php --}}
<div x-data="{
        ...sectionData('{{ route('admin.api.companyMentors') }}', 'mentors'),
        inviteOpen: false, inviting: false, inviteError: null, inviteSuccess: null,
        actionError: null, deactivatingId: null,
        loadingCompanies: false, companies: [],
        form: { name: '', email: '', phone: '', company_id: '', designation: '', work_phone: '' },
        openInvite() {
            this.inviteOpen = true;
            this.inviteError = null;
            this.inviteSuccess = null;
            this.form = { name: '', email: '', phone: '', company_id: '', designation: '', work_phone: '' };
            this.loadCompanies();
        },
        async loadCompanies() {
            this.loadingCompanies = true;
            try {
                const res = await window.fetch('{{ route('admin.api.companies') }}?per_page=100', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const json = await res.json();
                this.companies = (json.data?.items ?? json.data ?? []).filter(c => c.is_active !== false);
            } catch (e) {
                console.error(e);
                this.inviteError = 'Could not load companies.';
            } finally {
                this.loadingCompanies = false;
            }
        },
        async submitInvite() {
            this.inviting = true;
            this.inviteError = null;
            this.inviteSuccess = null;
            try {
                const res = await window.fetch('{{ route('admin.companyMentors.invite') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(this.form)
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const firstError = json.errors ? Object.values(json.errors).flat()[0] : null;
                    throw new Error(firstError || json.message || 'Could not invite mentor.');
                }
                this.inviteOpen = false;
                this.inviteSuccess = (json.message || 'Mentor invited.') + ' Select the mentor by name in the internship edit form.';
                await this.fetch();
            } catch (e) {
                console.error(e);
                this.inviteError = e.message || 'Could not invite mentor.';
            } finally {
                this.inviting = false;
            }
        },
        async deactivate(m) {
            if (m.is_active === false) return;
            if (!confirm('Deactivate ' + (m.name || 'this mentor') + '? Their mentor login will be blocked; internship history is kept.')) return;
            this.deactivatingId = m.id;
            this.actionError = null;
            this.inviteSuccess = null;
            try {
                await this.postAction('/admin/company-mentors/' + m.id + '/deactivate', {}, 'POST');
                this.inviteSuccess = (m.name || 'Mentor') + ' deactivated. Past internship records are preserved.';
                await this.fetch();
            } catch (e) {
                this.actionError = e.message || 'Could not deactivate mentor.';
            } finally {
                this.deactivatingId = null;
            }
        }
     }" x-init="init()">
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-slate-800">Company Mentors</h2>
            <button @click="openInvite()" class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                Invite Mentor
            </button>
        </div>

        <div x-show="inviteSuccess" x-cloak class="mb-4 flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            <span x-text="inviteSuccess"></span>
            <button type="button" @click="inviteSuccess = null" class="text-emerald-500 hover:text-emerald-700" aria-label="Dismiss">&times;</button>
        </div>
        <div x-show="actionError" x-cloak class="mb-4 flex items-start justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <span x-text="actionError"></span>
            <button type="button" @click="actionError = null" class="text-rose-500 hover:text-rose-700" aria-label="Dismiss">&times;</button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                        <th class="py-2 font-medium">Mentor</th>
                        <th class="py-2 font-medium">Company</th>
                        <th class="py-2 font-medium">Designation</th>
                        <th class="py-2 font-medium">Assigned Interns</th>
                        <th class="py-2 font-medium">Status</th>
                        <th class="py-2 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading"><tr><td colspan="6" class="py-6 text-center text-slate-400">Loading…</td></tr></template>
                    <template x-if="!loading && items.length === 0"><tr><td colspan="6" class="py-6 text-center text-slate-400">No mentors yet.</td></tr></template>
                    <template x-for="m in items" :key="m.id">
                        <tr>
                            <td class="py-3 font-medium text-slate-700" x-text="m.name"></td>
                            <td class="py-3 text-slate-500" x-text="m.company_name"></td>
                            <td class="py-3 text-slate-500" x-text="m.designation || '—'"></td>
                            <td class="py-3 text-slate-500" x-text="m.assigned_interns_count"></td>
                            <td class="py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full"
                                      :class="m.is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400'"
                                      x-text="m.is_active ? 'Active' : 'Deactivated'"></span>
                            </td>
                            <td class="py-3 text-right">
                                <button type="button" x-show="m.is_active !== false" @click="deactivate(m)" :disabled="deactivatingId === m.id"
                                        class="text-xs font-semibold text-rose-600 hover:text-rose-700 disabled:opacity-40"
                                        x-text="deactivatingId === m.id ? 'Deactivating…' : 'Deactivate'"></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Invite mentor modal --}}
    <div x-show="inviteOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <div @click.outside="inviteOpen = false" class="bg-white rounded-2xl w-full max-w-md max-h-[90vh] overflow-y-auto p-6 shadow-xl" x-transition>
            <div class="flex items-start justify-between mb-4">
                <div>
                    <p class="text-xs font-semibold text-blue-600 uppercase tracking-wide">Company Mentors</p>
                    <h3 class="text-lg font-semibold text-slate-800">Invite New Mentor</h3>
                </div>
                <button type="button" @click="inviteOpen = false" class="text-slate-400 hover:text-slate-600" aria-label="Close">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Name <span class="text-rose-500">*</span></label>
                    <input type="text" x-model="form.name" placeholder="e.g. Jemmy Carter"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Email <span class="text-rose-500">*</span></label>
                    <input type="email" x-model="form.email" placeholder="mentor@company.com"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Phone</label>
                    <input type="tel" x-model="form.phone" placeholder="Optional"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Company <span class="text-rose-500">*</span></label>
                    <select x-model="form.company_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" x-text="loadingCompanies ? 'Loading companies…' : 'Select Company…'"></option>
                        <template x-for="c in companies" :key="c.id">
                            <option :value="c.id" x-text="c.name"></option>
                        </template>
                    </select>
                    <p class="text-xs text-amber-600 mt-1" x-show="!loadingCompanies && companies.length === 0">No active companies found — register a company first.</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Designation</label>
                        <input type="text" x-model="form.designation" placeholder="e.g. Team Lead"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Work Phone</label>
                        <input type="tel" x-model="form.work_phone" placeholder="Optional"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <p class="text-xs text-slate-400">The mentor is created under the selected company. After inviting, select this exact name in the internship edit form.</p>
                <p class="text-xs text-red-500" x-show="inviteError" x-text="inviteError"></p>
            </div>

            <div class="flex gap-2 mt-6">
                <button type="button" @click="submitInvite()" :disabled="inviting || !form.name.trim() || !form.email.trim() || !form.company_id"
                        class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    <span x-show="!inviting">Invite Mentor</span>
                    <span x-show="inviting">Inviting…</span>
                </button>
                <button type="button" @click="inviteOpen = false" class="px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700">Cancel</button>
            </div>
        </div>
    </div>
</div>
