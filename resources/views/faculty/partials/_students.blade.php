{{-- Save as: resources/views/faculty/partials/_students.blade.php --}}
<div x-data="{
        students: [],
        loading: true,
        async load() {
            this.loading = true;
            const res = await fetch('{{ route('faculty.api.students') }}');
            this.students = await res.json();
            this.loading = false;
        }
     }"
     x-init="load()"
>
    <h1 class="text-2xl font-semibold mb-6">Assigned Students</h1>

    <template x-if="loading"><p class="text-gray-400">Loading…</p></template>

    <template x-if="!loading && students.length === 0">
        <p class="text-gray-400">No students currently assigned to you.</p>
    </template>

    <div class="bg-white rounded-lg shadow-sm overflow-hidden" x-show="!loading && students.length">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-left">
                <tr>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">Company</th>
                    <th class="px-4 py-3">Position</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Duration</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="s in students" :key="s.internship_id">
                    <tr class="border-t">
                        <td class="px-4 py-3">
                            <div x-text="s.student_name ?? '— (no linked user account)'"></div>
                            <div class="text-xs text-gray-400" x-text="s.student_code"></div>
                        </td>
                        <td class="px-4 py-3" x-text="s.company"></td>
                        <td class="px-4 py-3" x-text="s.position"></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 rounded text-xs"
                                  :class="{
                                      'bg-green-100 text-green-700': s.status === 'ACTIVE',
                                      'bg-amber-100 text-amber-700': s.status === 'PENDING',
                                      'bg-blue-100 text-blue-700': s.status === 'COMPLETED',
                                      'bg-red-100 text-red-700': s.status === 'TERMINATED',
                                  }"
                                  x-text="s.status"
                            ></span>
                        </td>
                        <td class="px-4 py-3 text-gray-500" x-text="s.start_date + ' – ' + s.end_date"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- Note: student_name renders blank for any student whose students.user_id
         is null, per the FK gap flagged earlier — this isn't a display bug. --}}
</div>