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
            if (!res.ok) throw new Error(await res.text());
            this.reports = await res.json();
            this.reports.forEach(r => {
                r.documents = Array.isArray(r.documents) ? r.documents : [];
            });
            this.loading = false;
        },
        formatDate(d) {
            if (!d) return '';
            return d.split('T')[0];
        },
        async review(report, status) {
            const feedback = status !== 'APPROVED'
                ? prompt('Feedback for the student (required for revision/rejection):')
                : null;
            if (status !== 'APPROVED' && !feedback) return;

            const res = await fetch(`/faculty/api/reports/${report.id}`, {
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
        <h1 class="text-2xl font-semibold">Reports</h1>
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
    <span x-text="r.internship?.studentProfile?.name ?? 'Unknown student'"></span>
</div>
<div class="text-xs text-gray-400" x-text="formatDate(r.start_date) + ' – ' + formatDate(r.end_date)"></div>
                    </div>
                    <span class="px-2 py-1 rounded text-xs bg-gray-100" x-text="r.status"></span>
                </div>
                <p class="text-sm text-gray-600 mt-2" x-text="r.summary"></p>

                <div class="flex gap-2 mt-3" x-show="r.status === 'submitted'">
                    <button @click="review(r, 'APPROVED')" class="text-xs bg-green-600 text-white px-3 py-1.5 rounded">Approve</button>
                    <button @click="review(r, 'NEEDS_REVISION')" class="text-xs bg-amber-500 text-white px-3 py-1.5 rounded">Needs Revision</button>
                    <button @click="review(r, 'REJECTED')" class="text-xs bg-red-600 text-white px-3 py-1.5 rounded">Reject</button>
                </div>

                <div x-show="r.documents.length" class="mt-3">
                    <p class="text-xs font-semibold text-slate-600 mb-1">Attachments</p>
                    <ul class="space-y-1">
                        <template x-for="doc in r.documents" :key="doc.id">
                            <li class="flex items-center gap-2 text-sm text-slate-700">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <a :href="`/documents/attachments/${doc.id}/download`" class="underline underline-offset-2 hover:text-blue-700" x-text="doc.file_name"></a>
                                <span class="text-xs text-slate-400" x-text="`(${doc.file_size_kb} KB)`"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </template>
    </div>
</div>