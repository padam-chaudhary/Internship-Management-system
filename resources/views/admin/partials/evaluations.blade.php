{{-- resources/views/admin/partials/evaluations.blade.php --}}
<div x-data="sectionData('{{ route('admin.api.evaluations') }}', 'evaluations')" x-init="init()">
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="font-semibold text-slate-800 mb-4">Company Evaluations</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                        <th class="py-2 font-medium">Student</th>
                        <th class="py-2 font-medium">Company</th>
                        <th class="py-2 font-medium">Mentor</th>
                        <th class="py-2 font-medium">Overall Score</th>
                        <th class="py-2 font-medium">Submitted</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading"><tr><td colspan="5" class="py-6 text-center text-slate-400">Loading…</td></tr></template>
                    <template x-if="!loading && items.length === 0"><tr><td colspan="5" class="py-6 text-center text-slate-400">No evaluations submitted yet.</td></tr></template>
                    <template x-for="e in items" :key="e.id">
                        <tr>
                            <td class="py-3 font-medium text-slate-700" x-text="e.student_name"></td>
                            <td class="py-3 text-slate-500" x-text="e.company_name"></td>
                            <td class="py-3 text-slate-500" x-text="e.mentor_name"></td>
                            <td class="py-3">
                                <span class="text-xs font-semibold bg-indigo-50 text-indigo-600 px-2.5 py-1 rounded-full" x-text="(e.overall_score ?? '—') + ' / 5'"></span>
                            </td>
                            <td class="py-3 text-slate-500" x-text="e.submitted_human"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>