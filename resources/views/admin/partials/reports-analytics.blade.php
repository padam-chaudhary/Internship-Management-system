{{-- resources/views/admin/partials/reports-analytics.blade.php --}}
<div x-data="analyticsSection()" x-init="init()">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <h2 class="font-semibold text-slate-800 mb-4">Internship Status Breakdown</h2>
            <canvas x-ref="statusChart" height="220"></canvas>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <h2 class="font-semibold text-slate-800 mb-4">Weekly Reports: Submitted vs. Due</h2>
            <canvas x-ref="reportsChart" height="220"></canvas>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 mt-6">
        <h2 class="font-semibold text-slate-800 mb-4">Audit Log</h2>
        <ul class="space-y-3 text-sm">
            <template x-for="log in auditLog" :key="log.id">
                <li class="flex justify-between border-b border-slate-50 pb-2">
                    <span class="text-slate-700" x-text="log.description"></span>
                    <span class="text-xs text-slate-400" x-text="log.time_human"></span>
                </li>
            </template>
            <template x-if="auditLog.length === 0"><li class="text-slate-400 text-sm">No audit entries yet.</li></template>
        </ul>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('analyticsSection', () => ({
            ...sectionData("{{ route('admin.api.analytics') }}", 'analytics'),
            auditLog: [],
            statusChart: null,
            reportsChart: null,

            async fetch() {
                this.loading = true;
                try {
                    const res = await window.fetch(this.endpoint, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    const json = await res.json();
                    this.auditLog = json.data.audit_log ?? [];
                    this.renderCharts(json.data.status_breakdown ?? {}, json.data.reports_weekly ?? {});
                    this.fetchedOnce = true;
                } finally {
                    this.loading = false;
                }
            },

            renderCharts(statusBreakdown, reportsWeekly) {
                this.statusChart?.destroy();
                this.statusChart = new Chart(this.$refs.statusChart, {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(statusBreakdown),
                        datasets: [{ data: Object.values(statusBreakdown), backgroundColor: ['#2563eb','#f59e0b','#ef4444','#10b981','#94a3b8','#6366f1'] }],
                    },
                    options: { plugins: { legend: { position: 'bottom' } } },
                });

                this.reportsChart?.destroy();
                this.reportsChart = new Chart(this.$refs.reportsChart, {
                    type: 'bar',
                    data: {
                        labels: reportsWeekly.labels ?? [],
                        datasets: [
                            { label: 'Submitted', data: reportsWeekly.submitted ?? [], backgroundColor: '#2563eb' },
                            { label: 'Due', data: reportsWeekly.due ?? [], backgroundColor: '#e2e8f0' },
                        ],
                    },
                    options: { responsive: true, plugins: { legend: { position: 'bottom' } } },
                });
            }
        }));
    });
</script>