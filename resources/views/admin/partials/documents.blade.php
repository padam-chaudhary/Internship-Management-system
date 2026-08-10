{{-- resources/views/admin/partials/documents.blade.php --}}
<div x-data="sectionData('{{ route('admin.api.documents') }}', 'documents')" x-init="init()">
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="font-semibold text-slate-800 mb-4">Documents</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                        <th class="py-2 font-medium">File</th>
                        <th class="py-2 font-medium">Type</th>
                        <th class="py-2 font-medium">Uploaded By</th>
                        <th class="py-2 font-medium">Internship</th>
                        <th class="py-2 font-medium">Verified</th>
                        <th class="py-2 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading"><tr><td colspan="6" class="py-6 text-center text-slate-400">Loading…</td></tr></template>
                    <template x-if="!loading && items.length === 0"><tr><td colspan="6" class="py-6 text-center text-slate-400">No documents found.</td></tr></template>
                    <template x-for="d in items" :key="d.id">
                        <tr>
                            <td class="py-3 font-medium text-slate-700 truncate max-w-[200px]" x-text="d.file_name"></td>
                            <td class="py-3 text-slate-500" x-text="d.document_type.replaceAll('_',' ')"></td>
                            <td class="py-3 text-slate-500" x-text="d.uploaded_by_name + ' (' + d.uploaded_by_role + ')'"></td>
                            <td class="py-3 text-slate-500" x-text="d.internship_label"></td>
                            <td class="py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full" :class="d.is_verified ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400'" x-text="d.is_verified ? 'Verified' : 'Unverified'"></span>
                            </td>
                            <td class="py-3 text-right space-x-2">
                                <a :href="`/documents/${d.id}/download`" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Download</a>
                                <button x-show="!d.is_verified" @click="postAction(`/api/documents/${d.id}/verify`).then(() => d.is_verified = true)"
                                        class="text-xs font-semibold text-emerald-600 hover:text-emerald-700">Verify</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>