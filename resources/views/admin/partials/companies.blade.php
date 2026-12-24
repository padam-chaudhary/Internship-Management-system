{{-- resources/views/admin/partials/companies.blade.php --}}
<div x-data="{
        ...sectionData('{{ route('admin.api.companies') }}', 'companies'),
        createOpen: false, submitting: false, formError: null,
        deactivatingId: null, actionError: null, actionSuccess: null,
        form: { name: '', industry: '', email: '', phone: '', address: '' },
        async submitCreate() {
            this.submitting = true; this.formError = null;
            try {
                await this.postAction('{{ route('admin.companies.store') }}', this.form);
                this.createOpen = false;
                this.form = { name: '', industry: '', email: '', phone: '', address: '' };
                this.fetch({ q: this.q });
            } catch (e) {
                this.formError = e.message || 'Could not register company — check the required fields.';
            } finally {
                this.submitting = false;
            }
        },
        async deactivate(c) {
            if (c.is_active === false) return;
            const warning = c.active_interns_count > 0 ? ' It still has ' + c.active_interns_count + ' active intern(s); their records will be kept.' : '';
            if (!confirm('Deactivate ' + (c.name || 'this company') + '? It can no longer be selected for new internships.' + warning)) return;
            this.deactivatingId = c.id; this.actionError = null; this.actionSuccess = null;
            try {
                await this.postAction('/admin/companies/' + c.id + '/deactivate', {}, 'POST');
                this.actionSuccess = (c.name || 'Company') + ' deactivated. Past internships are preserved.';
                await this.fetch({ q: this.q });
            } catch (e) {
                this.actionError = e.message || 'Could not deactivate company.';
            } finally {
                this.deactivatingId = null;
            }
        }
     }" x-init="init()">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div>
            <p class="text-xs font-semibold text-blue-600 uppercase tracking-wide">Admin Control Center</p>
            <h2 class="text-lg font-semibold text-slate-800">Company Directory</h2>
            <p class="text-xs text-slate-400 mt-0.5">Oversee partner companies and mentor assignments.</p>
        </div>
        <div class="flex gap-2">
            <button @click="postAction('{{ route('admin.jobportal.sync') }}').then(()=>fetch({q}))"
                    class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 py-2 rounded-lg">Sync Data</button>
            <button @click="createOpen = true" class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Register New Company
            </button>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs font-medium text-slate-400 uppercase tracking-wide">Total Partners</p>
            <p class="text-xl font-bold text-slate-800 mt-1" x-text="meta.total_partners ?? 0"></p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs font-medium text-slate-400 uppercase tracking-wide">Active Interns</p>
            <p class="text-xl font-bold text-slate-800 mt-1" x-text="meta.active_interns ?? 0"></p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs font-medium text-slate-400 uppercase tracking-wide">Mentor Ratio</p>
            <p class="text-xl font-bold text-slate-800 mt-1" x-text="meta.mentor_ratio ?? '—'"></p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-4">
            <input type="text" x-model="q" @input.debounce.400ms="fetch({ q })" placeholder="Search by name, industry, or address…"
                   class="text-sm px-3 py-2 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 flex-1">
        </div>

        <div x-show="actionSuccess" x-cloak class="mb-4 flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            <span x-text="actionSuccess"></span>
            <button type="button" @click="actionSuccess = null" class="text-emerald-500 hover:text-emerald-700" aria-label="Dismiss">&times;</button>
        </div>
        <div x-show="actionError" x-cloak class="mb-4 flex items-start justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <span x-text="actionError"></span>
            <button type="button" @click="actionError = null" class="text-rose-500 hover:text-rose-700" aria-label="Dismiss">&times;</button>
        </div>

        <div class="space-y-3">
            <template x-if="loading"><p class="text-center text-slate-400 py-6 text-sm">Loading…</p></template>
            <template x-if="!loading && items.length === 0"><p class="text-center text-slate-400 py-6 text-sm">No companies found.</p></template>
            <template x-for="c in items" :key="c.id">
                <div class="flex items-center justify-between p-4 rounded-xl border border-slate-100 hover:border-slate-200 transition">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold shrink-0" x-text="c.name.slice(0,2).toUpperCase()"></div>
                        <div class="min-w-0">
                            <p class="font-medium text-slate-800 truncate" x-text="c.name"></p>
                            <p class="text-xs text-slate-400 truncate" x-text="[c.industry, c.email, c.phone].filter(Boolean).join(' · ')"></p>
                            <p class="text-xs text-slate-400 truncate" x-text="c.address"></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4 shrink-0">
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full"
                              :class="c.is_active === false ? 'bg-slate-100 text-slate-400' : 'bg-emerald-50 text-emerald-600'"
                              x-text="c.is_active === false ? 'Inactive' : 'Active'"></span>
                        <span class="text-xs font-semibold bg-slate-50 text-slate-600 px-3 py-1.5 rounded-lg" x-text="c.active_interns_count + ' interns'"></span>
                        <button type="button" x-show="c.is_active !== false" @click="deactivate(c)" :disabled="deactivatingId === c.id"
                                class="text-xs font-semibold text-rose-600 hover:text-rose-700 disabled:opacity-40"
                                x-text="deactivatingId === c.id ? 'Deactivating…' : 'Deactivate'"></button>
                    </div>
                </div>
            </template>
        </div>

        <div class="flex items-center justify-between mt-4 text-xs text-slate-400" x-show="meta.last_page > 1">
            <span x-text="'Showing ' + ((meta.current_page-1)*meta.per_page + 1) + '-' + Math.min(meta.current_page*meta.per_page, meta.total) + ' of ' + meta.total"></span>
            <div class="flex gap-2">
                <button @click="fetch({ q, page: (meta.current_page||1) - 1 })" :disabled="(meta.current_page||1) <= 1" class="px-3 py-1 rounded-lg border border-slate-200 disabled:opacity-40">Previous</button>
                <button @click="fetch({ q, page: (meta.current_page||1) + 1 })" :disabled="(meta.current_page||1) >= (meta.last_page||1)" class="px-3 py-1 rounded-lg border border-slate-200 disabled:opacity-40">Next</button>
            </div>
        </div>
    </div>

    <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <div @click.outside="createOpen = false" class="bg-white rounded-2xl w-full max-w-md p-6" x-show="createOpen" x-transition>
            <h3 class="text-lg font-semibold text-slate-800 mb-4">Register New Company</h3>
            <p x-show="formError" x-text="formError" class="text-sm text-rose-600 mb-3"></p>

            <div class="space-y-3 text-sm">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Company name</label>
                    <input type="text" x-model="form.name" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Industry</label>
                    <input type="text" x-model="form.industry" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Email</label>
                        <input type="email" x-model="form.email" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Phone</label>
                        <input type="text" x-model="form.phone" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Address</label>
                    <input type="text" x-model="form.address" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>

            <div class="flex gap-2 mt-6">
                <button @click="submitCreate()" :disabled="submitting" class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium py-2 rounded-lg transition">
                    <span x-show="!submitting">Register Company</span>
                    <span x-show="submitting">Registering…</span>
                </button>
                <button @click="createOpen = false" class="px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700">Cancel</button>
            </div>
        </div>
    </div>
</div>