{{-- resources/views/admin/partials/internships.blade.php --}}
<div x-data="sectionData('{{ route('admin.api.internships') }}', 'internships')" x-init="init()">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div>
            <p class="text-xs font-semibold text-blue-600 uppercase tracking-wide">Internship Records</p>
            <h2 class="text-lg font-semibold text-slate-800">Centralized governance for internship placements</h2>
        </div>
        <button class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Add New Internship
        </button>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <template x-for="card in [
            { label: 'In Progress', key: 'in_progress', color: 'text-slate-800' },
            { label: 'Pending Verification', key: 'pending_verification', color: 'text-amber-600' },
            { label: 'Disputed', key: 'disputed', color: 'text-rose-600' },
            { label: 'Completed', key: 'completed', color: 'text-emerald-600' },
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
            <input type="text" x-model="q" @input.debounce.400ms="fetch({ q, status, company_id: companyFilter })"
                   placeholder="Search by student or company…"
                   class="text-sm px-3 py-2 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 w-full md:w-72">
            <select x-model="status" @change="fetch({ q, status, company_id: companyFilter })"
                    class="text-sm px-3 py-2 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">All Statuses</option>
                <option value="pending_assignment">Pending Assignment</option>
                <option value="in_progress">In Progress</option>
                <option value="pending_verification">Pending Verification</option>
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
                                <p class="text-xs text-slate-400" x-text="'ID ' + row.student_id_number"></p>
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
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full"
                                      :class="{
                                          'bg-slate-100 text-slate-500': row.status === 'pending_assignment',
                                          'bg-blue-50 text-blue-600': row.status === 'in_progress',
                                          'bg-amber-50 text-amber-600': row.status === 'pending_verification',
                                          'bg-rose-50 text-rose-600': row.status === 'disputed' || row.status === 'terminated',
                                          'bg-emerald-50 text-emerald-600': row.status === 'completed',
                                      }"
                                      x-text="row.status.replaceAll('_',' ')"></span>
                            </td>
                            <td class="py-3 text-right">
                                <button @click="window.location.hash='internships'; window.dispatchEvent(new CustomEvent('view-internship',{detail:row}))"
                                        class="text-xs font-semibold text-blue-600 hover:text-blue-700">View</button>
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
</div>