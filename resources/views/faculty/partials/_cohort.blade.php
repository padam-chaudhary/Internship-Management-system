{{-- Save as: resources/views/faculty/partials/_cohort.blade.php --}}
<div x-data="{
        groups: [],
        loading: true,
        async load() {
            this.loading = true;
            const res = await fetch('{{ route('faculty.api.cohort.index') }}');
            this.groups = await res.json();
            this.loading = false;
        }
     }"
     x-init="load()"
>
    <h1 class="text-2xl font-semibold mb-6">Cohort Overview</h1>

    <template x-if="loading"><p class="text-gray-400">Loading…</p></template>
    <template x-if="!loading && groups.length === 0"><p class="text-gray-400">No assigned students yet.</p></template>

    <div class="grid md:grid-cols-2 gap-4" x-show="!loading">
        <template x-for="g in groups" :key="g.cohort">
            <div class="bg-white rounded-lg shadow-sm p-4">
                <div class="flex justify-between items-baseline">
                    <div class="font-medium" x-text="g.cohort"></div>
                    <div class="text-xs text-gray-400" x-text="g.count + ' students'"></div>
                </div>
                <ul class="text-sm text-gray-600 mt-2 list-disc list-inside">
                    <template x-for="name in g.students" :key="name">
                        <li x-text="name"></li>
                    </template>
                </ul>
            </div>
        </template>
    </div>
</div>