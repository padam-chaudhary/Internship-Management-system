<x-student-dashboard-layout title="Report Details">

    <x-slot:headerActions>
        <a href="{{ route('reports.index') }}"
           class="flex items-center gap-2 text-slate-500 hover:text-slate-700 text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Back to Reports
        </a>
    </x-slot:headerActions>

    @php
        $statusStyles = [
            'PENDING'        => 'bg-amber-50 text-amber-600',
            'APPROVED'       => 'bg-emerald-50 text-emerald-600',
            'NEEDS_REVISION' => 'bg-rose-50 text-rose-500',
            'REJECTED'       => 'bg-rose-100 text-rose-700',
        ];
    @endphp

    <div class="max-w-3xl mx-auto space-y-6">

        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">
                        {{ $report->report_type === 'final' ? 'Final Report' : 'Week ' . $report->week_number }}
                    </p>
                    <p class="text-sm text-slate-500 mt-1">
                        {{ $report->start_date->format('M d, Y') }} – {{ $report->end_date->format('M d, Y') }}
                    </p>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $statusStyles[$report->status] ?? 'bg-slate-50 text-slate-500' }}">
                    {{ ucwords(strtolower(str_replace('_', ' ', $report->status))) }}
                </span>
            </div>

            @if ($report->status === 'submitted')
                <a href="{{ route('reports.edit', $report->id) }}"
                   class="inline-flex items-center gap-2 mt-4 text-sm font-medium text-blue-600 hover:text-blue-700">
                    Edit this report
                </a>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1.5">Summary</p>
                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $report->summary }}</p>
            </div>

            @if ($report->tasks_completed)
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1.5">Tasks Completed</p>
                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $report->tasks_completed }}</p>
                </div>
            @endif

            @if ($report->challenges_faced)
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1.5">Challenges Faced</p>
                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $report->challenges_faced }}</p>
                </div>
            @endif
        </div>

        {{-- Supervisor feedback, anchored so "View Feedback" links can jump straight here --}}
        <div id="feedback" class="bg-white rounded-2xl border border-slate-200 p-6">
            <h2 class="font-semibold text-slate-800 mb-3">Supervisor Feedback</h2>

            @if ($report->supervisor_feedback)
                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $report->supervisor_feedback }}</p>
            @else
                <p class="text-sm text-slate-400">No feedback yet — this report hasn't been reviewed.</p>
            @endif
        </div>

        @if ($report->documents->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-3">Attachments</h2>
                <ul class="space-y-2">
                    @foreach ($report->documents as $doc)
                        <li class="flex items-center gap-2 text-sm text-slate-700">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <a href="{{ route('documents.attachments.download', $doc) }}" class="underline underline-offset-2 hover:text-blue-700">{{ $doc->file_name }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

</x-student-dashboard-layout>