{{-- resources/views/admin/partials/overview.blade.php --}}
<div x-data="overviewSection()" x-init="init()">

    {{-- Stat cards — seeded from the controller so there's no flash of empty state --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs font-medium text-slate-400 uppercase tracking-wide">Total Students</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_students'] ?? 0) }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs font-medium text-slate-400 uppercase tracking-wide">Active Placements</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['active_placements'] ?? 0) }}</p>
        </div>
        <div class="bg-blue-600 rounded-2xl p-5 text-white">
            <p class="text-xs font-medium text-blue-100 uppercase tracking-wide">Pending Review</p>
            <p class="text-2xl font-bold mt-1">{{ number_format($stats['pending_review'] ?? 0) }}</p>
            <button x-on:click="window.dispatchEvent(new CustomEvent('goto-verification'))"
                class="mt-3 text-xs font-semibold bg-white/15 hover:bg-white/25 px-3 py-1.5 rounded-lg transition">
                Review Now
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Awaiting Verification --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6">
            <div class="flex items-center justify-between mb-1">
                <h2 class="font-semibold text-slate-800">Awaiting Verification</h2>
                <span class="text-xs text-slate-400">Only the company mentor can verify</span>
            </div>
            <p class="text-xs text-slate-400 mb-4">Placements waiting for their company mentor to confirm</p>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 uppercase tracking-wide">
                            <th class="py-2 font-medium">Student</th>
                            <th class="py-2 font-medium">Company</th>
                            <th class="py-2 font-medium">Submitted</th>
                            <th class="py-2 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="loading && items.length === 0">
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-400 text-sm">Loading…</td>
                            </tr>
                        </template>
                        <template x-if="!loading && items.length === 0">
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-400 text-sm">Nothing awaiting
                                    verification 🎉</td>
                            </tr>
                        </template>
                        <template x-for="row in items" :key="row.id">
                            <tr>
                                <td class="py-3">
                                    <p class="font-medium text-slate-700" x-text="row.student_name"></p>
                                    <p class="text-xs text-slate-400" x-text="row.program"></p>
                                </td>
                                <td class="py-3">
                                    <span
                                        class="text-xs font-semibold bg-indigo-50 text-indigo-600 px-2 py-1 rounded-md"
                                        x-text="row.company_name"></span>
                                </td>
                                <td class="py-3 text-slate-500" x-text="row.submitted_human"></td>
                                <td class="py-3 text-right text-xs text-slate-400">Awaiting mentor</td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Disputed by mentor: needs an admin decision --}}
        <div class="lg:col-span-3 bg-white rounded-2xl border border-rose-200 p-6" x-show="disputed.length > 0" x-cloak>
            <h2 class="font-semibold text-rose-700">Disputed Placements (<span x-text="disputed.length"></span>)</h2>
            <p class="text-xs text-slate-400 mb-4">A company mentor says the student is not working there. Re-link a
                mentor or change the status from the Internships page.</p>
            <ul class="divide-y divide-slate-100">
                <template x-for="d in disputed" :key="d.id">
                    <li class="py-3 text-sm">
                        <span class="font-medium text-slate-700" x-text="d.student_name"></span>
                        <span class="text-slate-400"> at </span><span x-text="d.company_name"></span>
                        <span class="text-slate-400"> · flagged by </span><span
                            x-text="d.mentor_name || 'mentor'"></span>
                        <span class="text-slate-400" x-text="'· ' + d.disputed_human"></span>
                        <p class="text-xs text-slate-500 mt-1" x-text="d.reason"></p>
                    </li>
                </template>
            </ul>
        </div>

        {{-- Recent Activity --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <h2 class="font-semibold text-slate-800 mb-4">Recent Activity</h2>
            <ul class="space-y-4">
                <template x-for="log in activity" :key="log.id">
                    <li class="flex gap-3">
                        <span class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0" :class="{
                                  'bg-blue-500': log.type === 'info',
                                  'bg-emerald-500': log.type === 'success',
                                  'bg-rose-500': log.type === 'alert',
                              }"></span>
                        <div class="min-w-0">
                            <p class="text-sm text-slate-700" x-text="log.description"></p>
                            <p class="text-[11px] text-slate-400 mt-0.5" x-text="log.time_human"></p>
                        </div>
                    </li>
                </template>
            </ul>
            <button @click="window.dispatchEvent(new CustomEvent('view-audit-log'))"
                class="mt-5 text-xs font-medium text-blue-600 hover:text-blue-700">
                View Full Audit Log →
            </button>
        </div>
    </div>
</div>

<script>
    // Extend the base sectionData component with page-specific bits (Verify actions,
    // Recent Activity feed). Alpine merges this in via x-data + x-init above being
    // re-declared isn't how Alpine works, so instead we patch the factory result:
    document.addEventListener('alpine:init', () => {
        Alpine.data('overviewSection', () => ({
            ...sectionData("{{ route('admin.api.overview') }}", 'dashboard'),
            activity: [],
            disputed: [],

            async fetch(params = {}) {
                this.loading = true;
                try {
                    const res = await window.fetch(this.endpoint, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    const json = await res.json();
                    this.items = json.data.awaiting_verification ?? [];
                    this.activity = json.data.recent_activity ?? [];
                    this.disputed = json.data.disputed ?? [];
                    this.fetchedOnce = true;
                } finally {
                    this.loading = false;
                }
            },

        }));
    });
</script>