{{-- Save as: resources/views/faculty/partials/_notifications.blade.php --}}
<div x-data="{
        items: [],
        loading: true,
        async load() {
            this.loading = true;
            const res = await fetch('{{ route('faculty.api.notifications.index') }}');
            this.items = await res.json();
            this.loading = false;
        }
     }"
     x-init="load()"
>
    <h1 class="text-2xl font-semibold mb-2">Notifications</h1>
    <p class="text-sm text-gray-400 mb-6">
        No notifications table/model has been confirmed against your real schema —
        this panel is a working shell wired to an endpoint that currently returns
        an empty list. Give me the real model when it exists and I'll wire it up properly.
    </p>

    <template x-if="loading"><p class="text-gray-400">Loading…</p></template>
    <template x-if="!loading && items.length === 0"><p class="text-gray-400">Nothing to show.</p></template>
</div>