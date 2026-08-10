{{-- resources/views/admin/partials/notifications.blade.php --}}
<div x-data="sectionData('{{ route('admin.api.notifications') }}', 'notifications')" x-init="init()">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 max-w-2xl">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-slate-800">Notifications</h2>
            <button @click="postAction('{{ route('admin.notifications.readAll') }}').then(() => fetch())"
                    class="text-xs font-semibold text-blue-600 hover:text-blue-700">Mark all as read</button>
        </div>
        <ul class="divide-y divide-slate-100">
            <template x-if="loading"><li class="py-6 text-center text-slate-400 text-sm">Loading…</li></template>
            <template x-if="!loading && items.length === 0"><li class="py-6 text-center text-slate-400 text-sm">You're all caught up.</li></template>
            <template x-for="n in items" :key="n.id">
                <li class="py-3 flex items-start gap-3">
                    <span class="w-2 h-2 rounded-full mt-2 shrink-0" :class="n.read_at ? 'bg-slate-200' : 'bg-blue-500'"></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm" :class="n.read_at ? 'text-slate-500' : 'text-slate-800 font-medium'" x-text="n.message"></p>
                        <p class="text-[11px] text-slate-400 mt-0.5" x-text="n.time_human"></p>
                    </div>
                    <button x-show="!n.read_at" @click="postAction(`/api/notifications/${n.id}/read`).then(() => n.read_at = new Date().toISOString())"
                            class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 shrink-0">Mark read</button>
                </li>
            </template>
        </ul>
    </div>
</div>