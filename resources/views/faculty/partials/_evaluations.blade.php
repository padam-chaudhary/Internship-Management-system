{{-- Save as: resources/views/faculty/partials/_evaluations.blade.php --}}
<div x-data="{
        evals: [],
        loading: true,
        async load() {
            this.loading = true;
            const res = await fetch('{{ route('faculty.api.evaluations.index') }}');
            this.evals = await res.json();
            this.loading = false;
        }
     }"
     x-init="load()"
>
    <h1 class="text-2xl font-semibold mb-2">Academic Evaluations</h1>
    <p class="text-sm text-gray-400 mb-6">
        View-only. Evaluations are submitted directly by Company Mentors — there is
        no faculty "finalize" step in this schema.
    </p>

    <template x-if="loading"><p class="text-gray-400">Loading…</p></template>
    <template x-if="!loading && evals.length === 0"><p class="text-gray-400">No evaluations submitted yet.</p></template>

    <div class="space-y-3" x-show="!loading">
        <template x-for="e in evals" :key="e.id">
            <div class="bg-white rounded-lg shadow-sm p-4">
                <div class="flex justify-between">
                    <div class="font-medium" x-text="'Score: ' + (e.overall_score ?? '—')"></div>
                    <div class="text-xs text-gray-400" x-text="e.submitted_at"></div>
                </div>
                <div class="text-xs text-gray-500 mt-1" x-text="'By ' + (e.company_mentor?.user?.name ?? 'Unknown mentor')"></div>
                <p class="text-sm text-gray-600 mt-2" x-text="e.comments"></p>
                <template x-if="e.criteria">
                    <ul class="text-xs text-gray-500 mt-2 grid grid-cols-2 gap-1">
                        <template x-for="[k, v] in Object.entries(e.criteria)" :key="k">
                            <li x-text="k + ': ' + v"></li>
                        </template>
                    </ul>
                </template>
            </div>
        </template>
    </div>
</div>