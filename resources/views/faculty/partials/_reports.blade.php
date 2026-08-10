{{-- Save as: resources/views/faculty/partials/_reports.blade.php --}}
<div x-data="{
        reports: [],
        loading: true,
        filter: '',
        async load() {
            this.loading = true;
            const url = new URL('{{ route('faculty.api.reports.index') }}');
            if (this.filter) url.searchParams.set('status', this.filter);
            const res = await fetch(url);
            this.reports = await res.json();
            this.loading = false;
        },
        async review(report, status) {
            const feedback = status !== 'APPROVED'
                ? prompt('Feedback for the student (required for revision/rejection):')
                : null;
            if (status !== 'APPROVED' && !feedback) return;

            const res = await fetch(`/faculty/api/weekly-reports/${report.id}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({ status, supervisor_feedback: feedback }),
            });
            if (res.ok) {
                await this.load();
            } else {
                alert('Could not update report — check console.');
                console.error(await res.text());
            }
        }
     }"
     x-init="load()"
>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold">Weekly Reports</h1>
        <select x-model="filter" @change="load()" class="border rounded px-3 py-1.5 text-sm">
            <option value="">All statuses</option>
            <option value="PENDING">Pending</option>
            <option value="APPROVED">Approved</option>
            <option value="NEEDS_REVISION">Needs Revision</option>
            <option value="REJECTED">Rejected</option>
        </select>
    </div>

    <template x-if="loading"><p class="text-gray-400">Loading…</p></template>

    <div class="space-y-3" x-show="!loading">
        <template x-for="r in reports" :key="r.id">
            <div class="bg-white rounded-lg shadow-sm p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="font-medium">
                            Week <span x-text="r.week_number"></span> —
                            <span x-text="r.internship?.student_profile?.name ?? 'Unknown student'"></span>
                        </div>
                        <div class="text-xs text-gray-400" x-text="r.start_date + ' – ' + r.end_date"></div>
                    </div>
                    <span class="px-2 py-1 rounded text-xs bg-gray-100" x-text="r.status"></span>
                </div>
                <p class="text-sm text-gray-600 mt-2" x-text="r.summary"></p>

                <div class="flex gap-2 mt-3" x-show="r.status === 'PENDING'">
                    <button @click="review(r, 'APPROVED')" class="text-xs bg-green-600 text-white px-3 py-1.5 rounded">Approve</button>
                    <button @click="review(r, 'NEEDS_REVISION')" class="text-xs bg-amber-500 text-white px-3 py-1.5 rounded">Needs Revision</button>
                    <button @click="review(r, 'REJECTED')" class="text-xs bg-red-600 text-white px-3 py-1.5 rounded">Reject</button>
                </div>
            </div>
        </template>
    </div>
</div>