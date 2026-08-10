{{-- resources/views/admin/partials/companies.blade.php --}}
<div x-data="sectionData('{{ route('admin.api.companies') }}', 'companies')" x-init="init()">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div>
            <p class="text-xs font-semibold text-blue-600 uppercase tracking-wide">Admin Control Center</p>
            <h2 class="text-lg font-semibold text-slate-800">Company Directory</h2>
            <p class="text-xs text-slate-400 mt-0.5">Oversee partner companies and mentor assignments.</p>
        </div>
        <div class="flex gap-2">
            <button @click="postAction('{{ route('admin.jobportal.sync') }}').then(()=>fetch({q}))"
                    class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 py-2 rounded-lg">Sync Data</button>
            <button class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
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
            <input type="text" x-model="q" @input.debounce.400ms="fetch({ q })" placeholder="Search by name, industry, or city…"
                   class="text-sm px-3 py-2 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 flex-1">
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
                            <p class="text-xs text-slate-400" x-text="[c.industry, c.address].filter(Boolean).join(' · ')"></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4 shrink-0">
                        <span class="text-xs font-semibold bg-slate-50 text-slate-600 px-3 py-1.5 rounded-lg" x-text="c.active_interns_count + ' interns'"></span>
                        <span class="text-xs font-semibold px-2 py-1 rounded-full" :class="c.is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400'" x-text="c.is_active ? 'Active' : 'Inactive'"></span>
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
</div>