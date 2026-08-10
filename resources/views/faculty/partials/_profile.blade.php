{{-- Save as: resources/views/faculty/partials/_profile.blade.php --}}
<div x-data="{
        profile: null,
        loading: true,
        saving: false,
        pwSaving: false,
        pw: { current_password: '', password: '', password_confirmation: '' },
        pwError: '',
        showCurrent: false,
        showNew: false,
        showConfirm: false,
        avatarPreview: null,
        avatarUploading: false,
        async load() {
            this.loading = true;
            const res = await fetch('{{ route('faculty.api.profile.show') }}');
            this.profile = await res.json();
            this.loading = false;
            if (Alpine.store('userAvatar')) {
                Alpine.store('userAvatar').url = this.profile.user.avatar_url;
            }
        },
        async save() {
            this.saving = true;
            const res = await fetch('{{ route('faculty.api.profile.update') }}', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({
                    department: this.profile.department,
                    designation: this.profile.designation,
                    employee_id: this.profile.employee_id,
                    phone: this.profile.user.phone,
                }),
            });
            this.saving = false;
            if (!res.ok) alert('Could not save profile.');
        },
        async uploadAvatar(e) {
            const file = e.target.files[0];
            if (!file) return;

            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                alert('Please choose a JPG, PNG, or WEBP image.');
                e.target.value = '';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                alert('Image must be 2MB or smaller.');
                e.target.value = '';
                return;
            }

            this.avatarPreview = URL.createObjectURL(file);
            this.avatarUploading = true;

            const formData = new FormData();
            formData.append('photo', file);

            try {
                const res = await fetch('{{ route('faculty.api.profile.photo.update') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: formData,
                });
                if (!res.ok) throw new Error();
                const body = await res.json();
                this.profile.user.avatar_url = body.avatar_url;
                if (Alpine.store('userAvatar')) {
                    Alpine.store('userAvatar').url = body.avatar_url;
                }
            } catch {
                alert('Could not upload photo.');
            } finally {
                this.avatarPreview = null;
                this.avatarUploading = false;
                e.target.value = '';
            }
        },
        async removeAvatar() {
            if (!confirm('Remove your profile photo?')) return;
            const res = await fetch('{{ route('faculty.api.profile.photo.destroy') }}', {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            });
            if (res.ok) {
                this.profile.user.avatar_url = null;
                if (Alpine.store('userAvatar')) {
                    Alpine.store('userAvatar').url = null;
                }
            }
        },
        get pwChecks() {
            const p = this.pw.password || '';
            return {
                length:  p.length >= 8 && p.length <= 16,
                upper:   /[A-Z]/.test(p),
                lower:   /[a-z]/.test(p),
                number:  /[0-9]/.test(p),
                special: /[^A-Za-z0-9]/.test(p),
            };
        },
        async updatePassword() {
            this.pwError = '';
            this.pwSaving = true;
            const res = await fetch('{{ route('faculty.api.profile.password') }}', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify(this.pw),
            });
            this.pwSaving = false;
            if (res.ok) {
                this.pw = { current_password: '', password: '', password_confirmation: '' };
                alert('Password updated.');
            } else {
                const body = await res.json();
                this.pwError = body.message ?? 'Could not update password.';
            }
        },
        async requestDeactivation() {
            if (!confirm('Request temporary deactivation of your account? An admin will review this.')) return;
            const res = await fetch('{{ route('faculty.api.profile.deactivate') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            });
            if (res.ok) alert('Deactivation requested.');
        }
     }"
     x-init="load()"
     class="max-w-3xl"
>
    <template x-if="loading"><p class="text-gray-400">Loading…</p></template>

    <template x-if="!loading && profile">
        <div class="grid md:grid-cols-3 gap-6">

            {{-- Left: identity card --}}
            <div class="bg-white rounded-xl shadow-sm p-6 text-center md:col-span-1">

                <div class="relative w-20 h-20 mx-auto">
                    <template x-if="avatarPreview || profile.user.avatar_url">
                        <img :src="avatarPreview || profile.user.avatar_url"
                             class="w-20 h-20 rounded-full object-cover border">
                    </template>
                    <template x-if="!avatarPreview && !profile.user.avatar_url">
                        <div class="w-20 h-20 rounded-full bg-slate-800 text-white flex items-center justify-center text-2xl font-semibold"
                             x-text="(profile.user.name || '?').split(' ').map(w => w[0]).slice(0,2).join('')">
                        </div>
                    </template>

                    <label class="absolute -bottom-1 -right-1 bg-white border rounded-full w-7 h-7 flex items-center justify-center cursor-pointer shadow-sm hover:bg-gray-50"
                           title="Change photo">
                        <i class="bi bi-camera-fill text-xs text-slate-700"></i>
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="uploadAvatar($event)">
                    </label>
                </div>

                <template x-if="avatarUploading">
                    <p class="text-[11px] text-gray-400 mt-1">Uploading…</p>
                </template>
                <template x-if="profile.user.avatar_url && !avatarUploading">
                    <button @click="removeAvatar()" class="text-[11px] text-red-500 hover:underline mt-1">Remove photo</button>
                </template>

                <div class="mt-3 font-semibold" x-text="profile.user.name"></div>
                <div class="text-xs text-blue-600 uppercase tracking-wide" x-text="profile.designation ?? 'Faculty Supervisor'"></div>

                <div class="mt-4 flex justify-center">
                    <span class="text-xs px-2 py-1 rounded-full"
                          :class="profile.user.deactivation_requested_at
                                    ? 'bg-amber-100 text-amber-700'
                                    : 'bg-green-100 text-green-700'"
                          x-text="profile.user.deactivation_requested_at ? 'Deactivation Requested' : 'Active'">
                    </span>
                </div>

                <div class="text-left mt-6 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-400">Employee ID</span>
                        <span x-text="profile.employee_id ?? '—'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Joined</span>
                        <span x-text="profile.user.created_at?.slice(0,10) ?? '—'"></span>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t text-left">
                    <div class="text-xs font-medium text-red-600">Deactivate Account</div>
                    <p class="text-xs text-gray-400 mt-1">Temporarily disable access — an admin reviews the request.</p>
                    <button @click="requestDeactivation()" class="mt-2 text-xs text-red-600 border border-red-200 rounded px-3 py-1.5 hover:bg-red-50">
                        Request
                    </button>
                </div>
            </div>

            {{-- Right: editable info + password --}}
            <div class="md:col-span-2 space-y-6">

                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="font-medium mb-4 border-l-2 border-blue-600 pl-2">Profile Information</div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs text-gray-500">Full Name</label>
                            <input type="text" :value="profile.user.name" disabled class="w-full bg-gray-50 border rounded px-3 py-2 text-sm mt-1 text-gray-500">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Email Address</label>
                            <input type="text" :value="profile.user.email" disabled class="w-full bg-gray-50 border rounded px-3 py-2 text-sm mt-1 text-gray-500">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Department</label>
                            <input type="text" x-model="profile.department" class="w-full border rounded px-3 py-2 text-sm mt-1">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Designation</label>
                            <input type="text" x-model="profile.designation" class="w-full border rounded px-3 py-2 text-sm mt-1">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs text-gray-500">Phone Number</label>
                            <input type="text" x-model="profile.user.phone" class="w-full border rounded px-3 py-2 text-sm mt-1">
                        </div>
                    </div>
                    <button @click="save()" :disabled="saving" class="mt-4 bg-blue-600 text-white text-sm px-4 py-2 rounded disabled:opacity-50">
                        <span x-show="!saving">Save Changes</span>
                        <span x-show="saving">Saving…</span>
                    </button>
                </div>

                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="font-medium mb-4 border-l-2 border-blue-600 pl-2">Update Password</div>
                    <template x-if="pwError"><p class="text-xs text-red-600 mb-3" x-text="pwError"></p></template>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="text-xs text-gray-500">Current Password</label>
                            <div class="relative mt-1">
                                <input :type="showCurrent ? 'text' : 'password'" x-model="pw.current_password"
                                       class="w-full border rounded px-3 py-2 text-sm pr-9">
                                <button type="button" @click="showCurrent = !showCurrent"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                    <i :class="showCurrent ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">New Password</label>
                            <div class="relative mt-1">
                                <input :type="showNew ? 'text' : 'password'" x-model="pw.password"
                                       class="w-full border rounded px-3 py-2 text-sm pr-9">
                                <button type="button" @click="showNew = !showNew"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                    <i :class="showNew ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Confirm New Password</label>
                            <div class="relative mt-1">
                                <input :type="showConfirm ? 'text' : 'password'" x-model="pw.password_confirmation"
                                       class="w-full border rounded px-3 py-2 text-sm pr-9">
                                <button type="button" @click="showConfirm = !showConfirm"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                    <i :class="showConfirm ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Password criteria checklist --}}
                    <div class="mt-4 bg-slate-50 border rounded-lg p-4">
                        <div class="text-xs font-semibold text-slate-700 mb-2">Password must contain:</div>
                        <ul class="space-y-1 text-xs">
                            <li class="flex items-center gap-2" :class="pwChecks.length ? 'text-green-600' : 'text-gray-400'">
                                <i :class="pwChecks.length ? 'bi bi-check-circle-fill' : 'bi bi-circle'"></i>
                                8–16 characters
                            </li>
                            <li class="flex items-center gap-2" :class="pwChecks.upper ? 'text-green-600' : 'text-gray-400'">
                                <i :class="pwChecks.upper ? 'bi bi-check-circle-fill' : 'bi bi-circle'"></i>
                                At least one uppercase letter (A–Z)
                            </li>
                            <li class="flex items-center gap-2" :class="pwChecks.lower ? 'text-green-600' : 'text-gray-400'">
                                <i :class="pwChecks.lower ? 'bi bi-check-circle-fill' : 'bi bi-circle'"></i>
                                At least one lowercase letter (a–z)
                            </li>
                            <li class="flex items-center gap-2" :class="pwChecks.number ? 'text-green-600' : 'text-gray-400'">
                                <i :class="pwChecks.number ? 'bi bi-check-circle-fill' : 'bi bi-circle'"></i>
                                At least one number (0–9)
                            </li>
                            <li class="flex items-center gap-2" :class="pwChecks.special ? 'text-green-600' : 'text-gray-400'">
                                <i :class="pwChecks.special ? 'bi bi-check-circle-fill' : 'bi bi-circle'"></i>
                                At least one special character (e.g. ! @ # $ %)
                            </li>
                        </ul>
                    </div>

                    <button @click="updatePassword()" :disabled="pwSaving" class="mt-4 bg-indigo-600 text-white text-sm px-4 py-2 rounded disabled:opacity-50">
                        <span x-show="!pwSaving">Update Password</span>
                        <span x-show="pwSaving">Updating…</span>
                    </button>
                </div>

            </div>
        </div>
    </template>
</div>