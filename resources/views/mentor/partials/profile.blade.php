<x-mentor-dashboard-layout :mentor="$mentor">
    <div class="p-6 space-y-6 max-w-xl" x-data="{
            f: { designation: '', work_phone: '', phone: '' }, user: {}, company: null, msg: '',
            h: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            async load() {
                const d = await (await fetch('{{ route('mentor.api.profile.show') }}', { headers: { Accept: 'application/json' } })).json();
                this.user = d.user; this.company = d.company;
                this.f = { designation: d.designation ?? '', work_phone: d.work_phone ?? '', phone: d.user.phone ?? '' };
            },
            async save() {
                const r = await fetch('{{ route('mentor.api.profile.update') }}', { method: 'PUT', headers: this.h, body: JSON.stringify(this.f) });
                this.msg = r.ok ? 'Profile updated.' : 'Could not save profile.';
            }
        }" x-init="load()">
        <h1 class="text-xl font-semibold">Profile</h1>

        <div class="bg-white rounded shadow p-4 space-y-3">
            <div><span class="text-gray-500">Name:</span> <span x-text="user.name"></span></div>
            <div><span class="text-gray-500">Email:</span> <span x-text="user.email"></span></div>
            <div><span class="text-gray-500">Company:</span> <span x-text="company ? company.name : '—'"></span></div>

            <input type="text" x-model="f.designation" placeholder="Designation"
                class="border rounded px-3 py-2 w-full">
            <input type="text" x-model="f.work_phone" placeholder="Work phone" class="border rounded px-3 py-2 w-full">
            <input type="text" x-model="f.phone" placeholder="Phone" class="border rounded px-3 py-2 w-full">
            <button @click="save()" class="px-4 py-2 bg-blue-600 text-white rounded">Save</button>
            <p x-text="msg" class="text-sm text-gray-600"></p>
        </div>
    </div>
</x-mentor-dashboard-layout>