{{-- resources/views/admin/partials/faculty-supervisors.blade.php --}}
<div x-data="sectionData('{{ route('admin.api.facultySupervisors') }}', 'faculty')" x-init="init()">
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-slate-800">Faculty Supervisors</h2>
            <button class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                Add Faculty Supervisor
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                        <th class="py-2 font-medium">Name</th>
                        <th class="py-2 font-medium">Department</th>
                        <th class="py-2 font-medium">Assigned Students</th>
                        <th class="py-2 font-medium">Reports Pending Review</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading"><tr><td colspan="4" class="py-6 text-center text-slate-400">Loading…</td></tr></template>
                    <template x-if="!loading && items.length === 0"><tr><td colspan="4" class="py-6 text-center text-slate-400">No faculty supervisors yet.</td></tr></template>
                    <template x-for="f in items" :key="f.id">
                        <tr>
                            <td class="py-3 font-medium text-slate-700" x-text="f.name"></td>
                            <td class="py-3 text-slate-500" x-text="f.department || '—'"></td>
                            <td class="py-3 text-slate-500" x-text="f.assigned_students_count"></td>
                            <td class="py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full"
                                      :class="f.pending_reports_count > 0 ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600'"
                                      x-text="f.pending_reports_count"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>