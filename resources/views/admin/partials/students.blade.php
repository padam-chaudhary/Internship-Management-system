{{-- resources/views/admin/partials/students.blade.php --}}
<div x-data="sectionData('{{ route('admin.api.students') }}', 'students')" x-init="init()">

    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="font-semibold text-slate-800">Students</h2>
                <p class="text-xs text-slate-400" x-text="meta.total ? meta.total + ' student records' : ''"></p>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" x-model="q" @input.debounce.400ms="fetch({ q })" placeholder="Search by name, ID, or program…"
                       class="text-sm px-3 py-2 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 w-64">
                <button @click="fetch({ q })" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 py-2 rounded-lg">Refresh</button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                        <th class="py-2 font-medium">Student</th>
                        <th class="py-2 font-medium">ID</th>
                        <th class="py-2 font-medium">Program</th>
                        <th class="py-2 font-medium">Current Internship</th>
                        <th class="py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading"><tr><td colspan="5" class="py-6 text-center text-slate-400">Loading…</td></tr></template>
                    <template x-if="!loading && items.length === 0"><tr><td colspan="5" class="py-6 text-center text-slate-400">No students found.</td></tr></template>
                    <template x-for="s in items" :key="s.id">
                        <tr>
                            <td class="py-3 font-medium text-slate-700" x-text="s.name"></td>
                            <td class="py-3 text-slate-500" x-text="s.student_id_number"></td>
                            <td class="py-3 text-slate-500" x-text="s.program"></td>
                            <td class="py-3 text-slate-500" x-text="s.internship_position || '—'"></td>
                            <td class="py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full"
                                      :class="{
                                          'bg-slate-100 text-slate-500': !s.internship_status,
                                          'bg-amber-50 text-amber-600': s.internship_status === 'pending_assignment',
                                          'bg-blue-50 text-blue-600': s.internship_status === 'in_progress',
                                          'bg-emerald-50 text-emerald-600': s.internship_status === 'completed',
                                          'bg-rose-50 text-rose-600': s.internship_status === 'disputed',
                                      }"
                                      x-text="(s.internship_status || 'unassigned').replaceAll('_',' ')"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>