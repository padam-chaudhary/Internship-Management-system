{{-- resources/views/admin/partials/weekly-reports.blade.php --}}
<div x-data="sectionData('{{ route('admin.api.weeklyReports') }}', 'reports')" x-init="init()">
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-slate-800">Weekly Reports</h2>
            <select x-model="status" @change="fetch({ status })" class="text-sm px-3 py-2 rounded-lg border border-slate-200">
                <option value="">All</option>
                <option value="submitted">Submitted (unreviewed)</option>
                <option value="reviewed">Reviewed</option>
            </select>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                        <th class="py-2 font-medium">Student</th>
                        <th class="py-2 font-medium">Week</th>
                        <th class="py-2 font-medium">Submitted</th>
                        <th class="py-2 font-medium">Hours</th>
                        <th class="py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading"><tr><td colspan="5" class="py-6 text-center text-slate-400">Loading…</td></tr></template>
                    <template x-if="!loading && items.length === 0"><tr><td colspan="5" class="py-6 text-center text-slate-400">No weekly reports found.</td></tr></template>
                    <template x-for="r in items" :key="r.id">
                        <tr>
                            <td class="py-3 font-medium text-slate-700" x-text="r.student_name"></td>
                            <td class="py-3 text-slate-500" x-text="'Week ' + r.week_number"></td>
                            <td class="py-3 text-slate-500" x-text="r.submitted_human"></td>
                            <td class="py-3 text-slate-500" x-text="r.hours_worked ?? '—'"></td>
                            <td class="py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full"
                                      :class="r.status === 'reviewed' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600'"
                                      x-text="r.status"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>