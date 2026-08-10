<x-student-dashboard-layout title="Edit Report">

    <x-slot:headerActions>
        <a href="{{ route('reports.show', $report->id) }}"
           class="flex items-center gap-2 text-slate-500 hover:text-slate-700 text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Cancel
        </a>
    </x-slot:headerActions>

    <div x-data="editReportForm()" class="max-w-4xl mx-auto space-y-6">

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

        @if (session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-xl px-4 py-3">
                {{ session('error') }}
            </div>
        @endif

        @if ($report->status === 'NEEDS_REVISION' && $report->supervisor_feedback)
            <div class="bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-xl px-4 py-3">
                <p class="font-semibold mb-1">Supervisor Feedback:</p>
                <p>{{ $report->supervisor_feedback }}</p>
            </div>
        @endif

        <form action="{{ route('reports.update', $report->id) }}" method="POST" enctype="multipart/form-data" @submit="submitting = true" class="space-y-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="report_type" value="{{ $report->report_type }}">

            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-4">Reporting Period</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @if ($report->report_type === 'weekly')
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Week Number</label>
                            <input type="number" name="week_number" min="1" value="{{ old('week_number', $report->week_number) }}"
                                   class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    @endif
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Start Date</label>
                        <input type="date" name="start_date" value="{{ old('start_date', $report->start_date->format('Y-m-d')) }}"
                               class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">End Date</label>
                        <input type="date" name="end_date" value="{{ old('end_date', $report->end_date->format('Y-m-d')) }}"
                               class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                <h2 class="font-semibold text-slate-800">Report Content</h2>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Summary</label>
                    <textarea name="summary" rows="4"
                              class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('summary', $report->summary) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Tasks Completed</label>
                    <textarea name="tasks_completed" rows="3"
                              class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('tasks_completed', $report->tasks_completed) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Challenges Faced</label>
                    <textarea name="challenges_faced" rows="3"
                              class="w-full text-sm rounded-lg border border-slate-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('challenges_faced', $report->challenges_faced) }}</textarea>
                </div>
            </div>

            {{-- Attachments --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-1">Attachments</h2>
                <p class="text-xs text-slate-400 mb-4">Optional supporting files (PDF, DOCX — max 10MB each).</p>

                @if ($report->documents->isNotEmpty())
                    <div class="mb-4">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Current Attachments</p>
                        <ul class="space-y-2">
                            @foreach ($report->documents as $doc)
                                <li class="flex items-center justify-between bg-slate-50 rounded-lg px-3 py-2"
                                    x-show="!removedDocIds.includes({{ $doc->id }})">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span class="text-sm text-slate-700 truncate">{{ $doc->file_name }}</span>
                                        <span class="text-xs text-slate-400 shrink-0">{{ $doc->file_size_kb }} KB</span>
                                    </div>
                                    <button type="button" @click="removeExisting({{ $doc->id }})" class="text-slate-400 hover:text-rose-500 shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                    <input type="hidden" name="removed_documents[]" :value="{{ $doc->id }}" x-show="false"
                                           x-bind:disabled="!removedDocIds.includes({{ $doc->id }})">
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Hidden inputs actually submitted for removed doc ids --}}
                <template x-for="id in removedDocIds" :key="id">
                    <input type="hidden" name="removed_documents[]" :value="id">
                </template>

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
                        <span class="text-blue-600 font-semibold">Click to upload</span> or drag and drop new files
                    </p>
                    <input type="file" name="attachments[]" multiple class="hidden"
                           accept=".pdf,.docx"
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

            <div class="flex items-center justify-end gap-3 pb-6">
                <a href="{{ route('reports.show', $report->id) }}" class="text-sm font-medium text-slate-500 hover:text-slate-700 px-4 py-2.5">
                    Cancel
                </a>
                <button type="submit" :disabled="submitting"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg transition disabled:opacity-50">
                    <span x-text="submitting ? 'Saving...' : 'Save Changes'"></span>
                </button>
            </div>
        </form>
    </div>

    <script>
        function editReportForm() {
            return {
                dragOver: false,
                submitting: false,
                files: [],
                removedDocIds: [],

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

                removeExisting(id) {
                    if (!this.removedDocIds.includes(id)) {
                        this.removedDocIds.push(id);
                    }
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