<x-dashboard-layout title="Feedback Center">

    <x-slot:headerActions>
        <button class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Request Feedback
        </button>
    </x-slot:headerActions>

    @php
        $remarks = $remarks ?? [
            [
                'type' => 'person',
                'name' => 'Sarah Jenkins',
                'role' => 'Lead Dev @ TechFlow Systems',
                'tag' => 'MENTOR',
                'avatar' => 'Sarah+Jenkins',
                'quote' => 'Alex showed exceptional initiative during the API integration phase. His documentation is clean and he isn\'t afraid to ask for clarification when requirements are ambiguous. Great progress this week.',
                'rating' => 5,
                'date' => 'Feb 24, 2024',
            ],
            [
                'type' => 'person',
                'name' => 'Dr. Robert Vance',
                'role' => 'Faculty Supervisor - CS Dept.',
                'tag' => 'FACULTY',
                'avatar' => 'Robert+Vance',
                'quote' => 'Mid-term report is well-structured. Make sure to correlate your daily tasks more explicitly with the learning objectives mentioned in your internship agreement. Overall, excellent academic standing.',
                'rating' => 4,
                'date' => 'Feb 22, 2024',
            ],
        ];

        $systemEval = $systemEval ?? [
            'title' => 'System Evaluation',
            'subtitle' => 'Weekly Activity Bot',
            'tag' => 'SYSTEM',
            'metrics' => [
                ['label' => 'Punctuality Rate', 'value' => 100, 'color' => 'bg-emerald-500'],
                ['label' => 'Log Submission', 'value' => 85, 'color' => 'bg-amber-500'],
            ],
        ];

        $competencies = $competencies ?? [
            ['label' => 'Technical Skill', 'level' => 'Advanced', 'value' => 90],
            ['label' => 'Communication', 'level' => 'Intermediate', 'value' => 55],
            ['label' => 'Problem Solving', 'level' => 'Advanced', 'value' => 85],
            ['label' => 'Teamwork', 'level' => 'Proficient', 'value' => 70],
        ];

        $activeRequests = $activeRequests ?? [
            ['title' => 'Monthly Assessment', 'to' => 'Sarah Jenkins', 'status' => 'Sent 2d ago', 'state' => 'pending'],
            ['title' => 'Week 6 Review', 'to' => 'Dr. Robert Vance', 'status' => 'Completed', 'state' => 'done'],
        ];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ---------- LEFT / CENTER ---------- --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Needs a review CTA --}}
            <div class="bg-blue-600 rounded-2xl p-6 text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-blue-200 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 11l6-6 3 3-6 6H9v-3z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 20h4l10-10-4-4L4 16v4z" />
                </svg>
                <h2 class="text-lg font-semibold">Needs a Review?</h2>
                <p class="text-sm text-blue-100 mt-1 max-w-md">
                    Finished a project? Send a quick feedback request to your mentor or supervisor now.
                </p>
                <button class="mt-4 bg-white text-blue-600 text-xs font-bold tracking-wide uppercase px-4 py-2 rounded-lg hover:bg-blue-50 transition">
                    Start Request
                </button>
            </div>

            {{-- Recent remarks --}}
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-semibold text-slate-800">Recent Remarks</h2>
                    <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 text-slate-400 hover:bg-slate-50 bg-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18M6 8h12M9 12h6M11 16h2" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-4">
                    @foreach ($remarks as $remark)
                        <div class="bg-white rounded-2xl border border-slate-200 p-5">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex items-start gap-3">
                                    <img src="https://ui-avatars.com/api/?name={{ urlencode($remark['avatar']) }}&background=e2e8f0&color=334155"
                                         class="w-10 h-10 rounded-full object-cover shrink-0" alt="{{ $remark['name'] }}">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <p class="text-sm font-semibold text-slate-800">{{ $remark['name'] }}</p>
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-purple-50 text-purple-500">{{ $remark['tag'] }}</span>
                                        </div>
                                        <p class="text-xs text-slate-400">{{ $remark['role'] }}</p>
                                    </div>
                                </div>
                                <p class="text-xs text-slate-400 whitespace-nowrap">{{ $remark['date'] }}</p>
                            </div>

                            <p class="text-sm text-slate-600 italic mt-3">&ldquo;{{ $remark['quote'] }}&rdquo;</p>

                            <div class="flex items-center gap-0.5 mt-3">
                                @for ($i = 1; $i <= 5; $i++)
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 {{ $i <= $remark['rating'] ? 'text-amber-400' : 'text-slate-200' }}" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.446a1 1 0 00-.363 1.118l1.287 3.957c.3.922-.755 1.688-1.538 1.118l-3.367-2.446a1 1 0 00-1.176 0l-3.367 2.446c-.783.57-1.838-.196-1.538-1.118l1.287-3.957a1 1 0 00-.363-1.118L2.062 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.957z" />
                                    </svg>
                                @endfor
                            </div>
                        </div>
                    @endforeach

                    {{-- System evaluation card --}}
                    <div class="bg-white rounded-2xl border border-slate-200 p-5">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center shrink-0 text-slate-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <rect x="4" y="4" width="16" height="16" rx="3" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 9h.01M15 9h.01M9 15c.7.7 1.9 1 3 1s2.3-.3 3-1" />
                                    </svg>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-semibold text-slate-800">{{ $systemEval['title'] }}</p>
                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">{{ $systemEval['tag'] }}</span>
                                    </div>
                                    <p class="text-xs text-slate-400">{{ $systemEval['subtitle'] }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 space-y-3">
                            @foreach ($systemEval['metrics'] as $metric)
                                <div>
                                    <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                                        <span>{{ $metric['label'] }}</span>
                                        <span class="font-medium">{{ $metric['value'] }}%</span>
                                    </div>
                                    <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full {{ $metric['color'] }}" style="width: {{ $metric['value'] }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ---------- RIGHT ---------- --}}
        <div class="space-y-6">

            {{-- Competency map --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-800 mb-4">Competency Map</h2>

                <div class="space-y-4">
                    @foreach ($competencies as $c)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="text-slate-600 font-medium">{{ $c['label'] }}</span>
                                <span class="text-slate-400">{{ $c['level'] }}</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-blue-600" style="width: {{ $c['value'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button class="w-full mt-5 text-xs font-semibold tracking-wide uppercase text-blue-600 border border-blue-200 rounded-lg py-2 hover:bg-blue-50 transition">
                    View Full Evaluation
                </button>
            </div>

            {{-- Active requests --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-center gap-2 mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l2.5 2.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <h2 class="font-semibold text-slate-800">Active Requests</h2>
                </div>

                <div class="space-y-3">
                    @foreach ($activeRequests as $req)
                        <div class="flex items-center justify-between border border-slate-100 rounded-xl p-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-700 truncate">{{ $req['title'] }}</p>
                                <p class="text-xs text-slate-400 truncate">to: {{ $req['to'] }}</p>
                            </div>
                            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full whitespace-nowrap
                                {{ $req['state'] === 'done' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">
                                {{ $req['status'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-dashboard-layout>