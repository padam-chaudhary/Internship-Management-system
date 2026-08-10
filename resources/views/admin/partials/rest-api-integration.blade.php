{{-- resources/views/admin/partials/rest-api-integration.blade.php --}}
<div x-data="syncSection()" x-init="init()">

    <div class="bg-white rounded-2xl border border-slate-200 p-6 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-slate-800">Job Portal Integration</h2>
                <p class="text-xs text-slate-400 mt-1">
                    Pulls newly-selected students from the College Job Portal via the Sanctum-authenticated
                    <code class="bg-slate-100 px-1.5 py-0.5 rounded">/api/selected-students</code> endpoint.
                </p>
            </div>
            <button @click="syncNow()" :disabled="syncing"
                    class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium px-4 py-2 rounded-lg transition shrink-0">
                <svg class="w-4 h-4" :class="syncing ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span x-text="syncing ? 'Syncing…' : 'Sync Now'"></span>
            </button>
        </div>

        <div class="grid grid-cols-3 gap-4 mt-6">
            <div class="p-4 rounded-xl bg-slate-50">
                <p class="text-xs text-slate-400 uppercase tracking-wide">Last Sync</p>
                <p class="text-sm font-semibold text-slate-700 mt-1" x-text="meta.last_synced_human || 'Never'"></p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50">
                <p class="text-xs text-slate-400 uppercase tracking-wide">Token Status</p>
                <p class="text-sm font-semibold mt-1" :class="meta.token_ok ? 'text-emerald-600' : 'text-rose-600'" x-text="meta.token_ok ? 'Valid' : 'Rejected — check settings'"></p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50">
                <p class="text-xs text-slate-400 uppercase tracking-wide">Imported This Sync</p>
                <p class="text-sm font-semibold text-slate-700 mt-1" x-text="meta.last_import_count ?? 0"></p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="font-semibold text-slate-800 mb-4">Sync History</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                        <th class="py-2 font-medium">Job Portal Student ID</th>
                        <th class="py-2 font-medium">Result</th>
                        <th class="py-2 font-medium">Triggered By</th>
                        <th class="py-2 font-medium">When</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading"><tr><td colspan="4" class="py-6 text-center text-slate-400">Loading…</td></tr></template>
                    <template x-if="!loading && items.length === 0"><tr><td colspan="4" class="py-6 text-center text-slate-400">No sync attempts yet.</td></tr></template>
                    <template x-for="row in items" :key="row.id">
                        <tr>
                            <td class="py-3 text-slate-500" x-text="row.job_portal_student_id || '—'"></td>
                            <td class="py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full"
                                      :class="{
                                          'bg-emerald-50 text-emerald-600': row.sync_status === 'success',
                                          'bg-slate-100 text-slate-500': row.sync_status === 'skipped_duplicate',
                                          'bg-rose-50 text-rose-600': row.sync_status === 'failed',
                                      }" x-text="row.sync_status.replaceAll('_',' ')"></span>
                            </td>
                            <td class="py-3 text-slate-500" x-text="row.synced_by_name || 'System'"></td>
                            <td class="py-3 text-slate-500" x-text="row.synced_human"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('syncSection', () => ({
            ...sectionData("{{ route('admin.api.syncLogs') }}", 'sync'),
            syncing: false,

            async syncNow() {
                this.syncing = true;
                try {
                    await this.postAction("{{ route('admin.jobportal.sync') }}");
                    await this.fetch();
                } catch (e) {
                    this.error = 'Job Portal is currently unavailable, try again later.';
                } finally {
                    this.syncing = false;
                }
            }
        }));
    });
</script>