{{-- resources/views/admin/partials/settings.blade.php --}}
<div x-data="settingsSection()" x-init="init()" class="max-w-2xl space-y-6">

    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="font-semibold text-slate-800 mb-1">Job Portal Integration Token</h2>
        <p class="text-xs text-slate-400 mb-4">The Sanctum token used to authenticate outbound calls to the College Job Portal. Shown once at creation/rotation only.</p>
        <button @click="rotateToken()" :disabled="rotating"
                class="text-sm font-semibold bg-slate-800 hover:bg-slate-900 disabled:opacity-50 text-white px-4 py-2 rounded-lg">
            <span x-text="rotating ? 'Rotating…' : 'Rotate Token'"></span>
        </button>
        <div x-show="newToken" class="mt-4 p-3 rounded-lg bg-amber-50 text-amber-700 text-xs font-mono break-all" x-text="newToken"></div>
        <p x-show="newToken" class="text-[11px] text-slate-400 mt-1">Copy this now — it will not be shown again.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="font-semibold text-slate-800 mb-4">System</h2>
        <dl class="text-sm divide-y divide-slate-100">
            <div class="flex justify-between py-2"><dt class="text-slate-500">App Environment</dt><dd class="font-medium text-slate-700" x-text="config.app_env"></dd></div>
            <div class="flex justify-between py-2"><dt class="text-slate-500">Laravel Version</dt><dd class="font-medium text-slate-700" x-text="config.laravel_version"></dd></div>
            <div class="flex justify-between py-2"><dt class="text-slate-500">Storage Disk (Documents)</dt><dd class="font-medium text-slate-700" x-text="config.documents_disk"></dd></div>
        </dl>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('settingsSection', () => ({
            ...sectionData("{{ route('admin.api.settings') }}", 'settings'),
            rotating: false,
            newToken: null,
            config: {},

            async fetch() {
                this.loading = true;
                try {
                    const res = await window.fetch(this.endpoint, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    const json = await res.json();
                    this.config = json.data ?? {};
                    this.fetchedOnce = true;
                } finally {
                    this.loading = false;
                }
            },

            async rotateToken() {
                this.rotating = true;
                try {
                    const json = await this.postAction("{{ route('admin.settings.rotateToken') }}");
                    this.newToken = json.data.token;
                } finally {
                    this.rotating = false;
                }
            }
        }));
    });
</script>