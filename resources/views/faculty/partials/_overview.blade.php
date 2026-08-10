{{-- Save as: resources/views/faculty/partials/_overview.blade.php --}}
<div x-data="{
        stats: null,
        loading: true,
        async load() {
            this.loading = true;
            const res = await fetch('{{ route('faculty.api.overview') }}');
            this.stats = await res.json();
            this.loading = false;
        }
     }"
     x-init="load()"
>
    <h1 class="text-2xl font-semibold mb-6">Dashboard</h1>

    <template x-if="loading">
        <p class="text-gray-400">Loading…</p>
    </template>

    <template x-if="!loading && stats">
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="bg-white rounded-lg p-4 shadow-sm">
                <div class="text-xs text-gray-500">Total Students</div>
                <div class="text-2xl font-semibold" x-text="stats.total_students"></div>
            </div>
            <div class="bg-white rounded-lg p-4 shadow-sm">
                <div class="text-xs text-gray-500">Active</div>
                <div class="text-2xl font-semibold text-green-600" x-text="stats.active"></div>
            </div>
            <div class="bg-white rounded-lg p-4 shadow-sm">
                <div class="text-xs text-gray-500">Pending</div>
                <div class="text-2xl font-semibold text-amber-600" x-text="stats.pending"></div>
            </div>
            <div class="bg-white rounded-lg p-4 shadow-sm">
                <div class="text-xs text-gray-500">Completed</div>
                <div class="text-2xl font-semibold text-blue-600" x-text="stats.completed"></div>
            </div>
            <div class="bg-white rounded-lg p-4 shadow-sm">
                <div class="text-xs text-gray-500">Reports Pending Review</div>
                <div class="text-2xl font-semibold text-red-600" x-text="stats.reports_pending"></div>
            </div>
        </div>
    </template>
</div>