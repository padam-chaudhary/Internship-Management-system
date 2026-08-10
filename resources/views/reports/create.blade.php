<x-student-dashboard-layout title="New Report">

    <x-slot:headerActions>
        <a href="{{ route('reports.index') }}"
           class="flex items-center gap-2 text-slate-500 hover:text-slate-700 text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Back to Reports
        </a>
    </x-slot:headerActions>

    <div x-data="reportForm()" class="max-w-4xl mx-auto space-y-6">

        {{-- Validation summary --}}
        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-xl px-4 py-3">
                <p class="font-semibold mb-1">Please fix the following:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data" @submit="submitting = true" class="space-y-6">
            @csrf

            {{-- Report type --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-1">Report Type</h2>
                <p class="text-xs text-slate-400 mb-4">Choose whether this is a routine weekly update or the final internship report.</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="relative flex items-start gap-3 border rounded-xl p-4 cursor-pointer transition"
                           :class="reportType === 'weekly' ? 'border-blue-500 bg-blue-50/50 ring-1 ring-blue-500' : 'border-slate-200 hover:border-slate-300'">
                        <input type="radio" name="report_type" value="weekly" x-model="reportType" class="mt-1 accent-blue-600">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">Weekly Progress Report</p>
                            <p class="text-xs text-slate-400 mt-0.5">Routine update covering one week of work, reviewed by your Faculty Supervisor.</p>
                        </div>
                    </label>

                    <label class="relative flex items-start gap-3 border rounded-xl p-4 cursor-pointer transition"
                           :class="reportType === 'final' ? 'border-blue-500 bg-blue-50/50 ring-1 ring-blue-500' : 'border-slate-200 hover:border-slate-300'">
                        <input type="radio" name="report_type" value="final" x-model="reportType" class="mt-1 accent-blue-600">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">Final Report</p>
                            <p class="text-xs text-slate-400 mt-0.5">Summary of the full internship, submitted once at completion.</p>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Period details --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-4">Reporting Period</h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div x-show="reportType === 'weekly'" x-cloak>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Week Number</label>
                        <input type="number" name="week_number" min="1" value="{{ old('week_number') }}"
                               class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Start Date</label>
                        <input type="date" name="start_date" value="{{ old('start_date') }}"
                               class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">End Date</label>
                        <input type="date" name="end_date" value="{{ old('end_date') }}"
                               class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            {{-- Content --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                <h2 class="font-semibold text-slate-800">Report Content</h2>

                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">
                        <span x-text="reportType === 'final' ? 'Internship Summary' : 'Summary'"></span>
                    </label>
                    <textarea name="summary" rows="4" placeholder="Describe what you worked on and accomplished..."
                              class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('summary') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Tasks Completed</label>
                    <textarea name="tasks_completed" rows="3" placeholder="List key tasks, deliverables, or milestones..."
                              class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('tasks_completed') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Challenges Faced</label>
                    <textarea name="challenges_faced" rows="3" placeholder="Optional — note any blockers or difficulties..."
                              class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('challenges_faced') }}</textarea>
                </div>
            </div>

            {{-- Attachments --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-1">Attachments</h2>
                <p class="text-xs text-slate-400 mb-4">
                    Optional supporting files (PDF, DOCX, — max 10MB each).
                    <span x-show="reportType === 'final'" class="text-blue-500 font-medium">A final report attachment is recommended.</span>
                </p>

                <label
                    class="flex flex-col items-center justify-center gap-2 border-2 border-dashed rounded-xl px-6 py-8 cursor-pointer transition"
                    :class="dragOver ? 'border-blue-500 bg-blue-50/50' : 'border-slate-200 hover:border-slate-300'"
                    @dragover.prevent="dragOver = true"
                    @dragleave.prevent="dragOver = false"
                    @drop.prevent="dragOver = false; addFiles($event.dataTransfer.files)">
                    <svg class="w-8 h-8 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M12 12v9m0-9l-3 3m3-3l3 3" />
                    </svg>
                    <p class="text-sm text-slate-500">
                        <span class="text-blue-600 font-semibold">Click to upload</span> or drag and drop
                    </p>
                    <input type="file" name="attachments[]" multiple class="hidden"
                           accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                           @change="addFiles($event.target.files)" x-ref="fileInput">
                </label>

                <ul class="mt-4 space-y-2" x-show="files.length > 0">
                    <template x-for="(file, index) in files" :key="index">
                        <li class="flex items-center justify-between bg-slate-50 rounded-lg px-3 py-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="text-sm text-slate-700 truncate" x-text="file.name"></span>
                                <span class="text-xs text-slate-400 shrink-0" x-text="formatSize(file.size)"></span>
                            </div>
                            <button type="button" @click="removeFile(index)" class="text-slate-400 hover:text-rose-500 shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </li>
                    </template>
                </ul>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-3 pb-6">
                <a href="{{ route('reports.index') }}"
                   class="text-sm font-medium text-slate-500 hover:text-slate-700 px-4 py-2.5">
                    Cancel
                </a>
                <button type="submit" @click="saveAsDraft = false"
                        :disabled="submitting"
                        class="flex items-center gap-2 text-sm font-medium bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg transition disabled:opacity-50">
                    <svg x-show="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="submitting ? 'Submitting...' : 'Submit for Review'"></span>
                </button>
            </div>
        </form>
    </div>

    <script>
        function reportForm() {
            return {
                reportType: '{{ old('report_type', 'weekly') }}',
                dragOver: false,
                submitting: false,
                saveAsDraft: false,
                files: [],

                addFiles(fileList) {
                    for (const file of fileList) {
                        this.files.push(file);
                    }
                    this.syncInput();
                },

                removeFile(index) {
                    this.files.splice(index, 1);
                    this.syncInput();
                },

                syncInput() {
                    const dt = new DataTransfer();
                    this.files.forEach(f => dt.items.add(f));
                    this.$refs.fileInput.files = dt.files;
                },

                formatSize(bytes) {
                    if (bytes < 1024) return bytes + ' B';
                    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
                    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
                },
            };
        }
    </script>

</x-student-dashboard-layout>