{{-- Save as: resources/views/faculty/partials/_documents.blade.php --}}
<div x-data="{
        docs: [],
        loading: true,
        async load() {
            this.loading = true;
            const res = await fetch('{{ route('faculty.api.documents.index') }}');
            this.docs = await res.json();
            this.loading = false;
        }
     }"
     x-init="load()"
>
    <h1 class="text-2xl font-semibold mb-6">Document Hub</h1>

    <template x-if="loading"><p class="text-gray-400">Loading…</p></template>
    <template x-if="!loading && docs.length === 0"><p class="text-gray-400">No documents uploaded yet.</p></template>

    <div class="bg-white rounded-lg shadow-sm overflow-hidden" x-show="!loading && docs.length">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-left">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Uploaded By</th>
                    <th class="px-4 py-3">Date</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="d in docs" :key="d.id">
                    <tr class="border-t">
                        <td class="px-4 py-3" x-text="d.name"></td>
                        <td class="px-4 py-3" x-text="d.category"></td>
                        <td class="px-4 py-3" x-text="d.user?.name ?? '—'"></td>
                        <td class="px-4 py-3 text-gray-400" x-text="d.created_at"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- No download route was ever provided/confirmed in this thread (unlike the
         signed-download route the project docs describe) — this panel lists
         documents but doesn't attempt to link to a download URL, since I don't
         know if one exists on your actual routes/web.php. --}}
</div>