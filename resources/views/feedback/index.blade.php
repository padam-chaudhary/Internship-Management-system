<x-student-dashboard-layout title="Feedback Center">

    <x-slot:headerActions>
        <button @click="$dispatch('open-feedback-request')"
                class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Request Feedback
        </button>
    </x-slot:headerActions>

    <div x-data="{ open: false }" @open-feedback-request.window="open = true">

        @if (session('success'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                {{ session('error') }}
            </div>
        @endif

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
                    <button @click="open = true" class="mt-4 bg-white text-blue-600 text-xs font-bold tracking-wide uppercase px-4 py-2 rounded-lg hover:bg-blue-50 transition">
                        Start Request
                    </button>
                </div>

                {{-- Recent remarks --}}
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="font-semibold text-slate-800">Recent Remarks</h2>
                    </div>

                    @if ($remarks->isEmpty())
                        <div class="bg-white rounded-2xl border border-slate-200 p-6 text-center">
                            <p class="text-sm text-slate-400">No feedback has been submitted yet.</p>
                        </div>
                    @else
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

                                    @if ($remark['rating'] > 0)
                                        <div class="flex items-center gap-0.5 mt-3">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 {{ $i <= $remark['rating'] ? 'text-amber-400' : 'text-slate-200' }}" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.446a1 1 0 00-.363 1.118l1.287 3.957c.3.922-.755 1.688-1.538 1.118l-3.367-2.446a1 1 0 00-1.176 0l-3.367 2.446c-.783.57-1.838-.196-1.538-1.118l1.287-3.957a1 1 0 00-.363-1.118L2.062 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.957z" />
                                                </svg>
                                            @endfor
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- ---------- RIGHT ---------- --}}
            <div class="space-y-6">

                {{-- Competency map --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-6">
                    <h2 class="font-semibold text-slate-800 mb-4">Competency Map</h2>

                    @if (empty($competencies))
                        <p class="text-sm text-slate-400 py-4 text-center">No evaluation submitted yet.</p>
                    @else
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
                    @endif
                </div>

                {{-- Reviewer status --}}
                @if (!empty($reviewers))
                    <div class="bg-white rounded-2xl border border-slate-200 p-6">
                        <h2 class="font-semibold text-slate-800 mb-4">Your Reviewers</h2>
                        <div class="space-y-3">
                            @foreach ($reviewers as $r)
                                <div class="flex items-center justify-between text-sm">
                                    <div>
                                        <p class="font-medium text-slate-700">{{ $r['name'] }}</p>
                                        <p class="text-xs text-slate-400">{{ $r['label'] }}</p>
                                    </div>
                                    @if ($r['pending'])
                                        <span class="text-[10px] font-semibold px-2 py-1 rounded-full bg-amber-50 text-amber-600 whitespace-nowrap">
                                            Requested
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- ---------- Request Feedback Modal ---------- --}}
        <div x-show="open"
             x-cloak
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             style="display: none;">
            <div @click.outside="open = false"
                 x-show="open"
                 x-transition
                 class="bg-white rounded-2xl w-full max-w-md p-6 shadow-xl">

                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-slate-800 text-lg">Request Feedback</h3>
                    <button @click="open = false" class="text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @if (empty($reviewers))
                    <p class="text-sm text-slate-500">No reviewers are assigned to your internship yet, so a feedback request can't be sent.</p>
                @else
                    <form method="POST" action="{{ route('feedback.request.store') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-medium text-slate-500 mb-2">Send to</label>
                            <div class="space-y-2">
                                @foreach ($reviewers as $r)
                                    <label class="flex items-center gap-3 border border-slate-200 rounded-lg px-3 py-2.5 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 transition cursor-pointer {{ $r['pending'] ? 'opacity-50 cursor-not-allowed' : '' }}">
                                        <input type="radio" name="reviewer_type" value="{{ $r['type'] }}"
                                               {{ $loop->first && !$r['pending'] ? 'checked' : '' }}
                                               {{ $r['pending'] ? 'disabled' : '' }}
                                               class="text-blue-600 focus:ring-blue-500">
                                        <span class="text-sm">
                                            <span class="font-medium text-slate-700">{{ $r['name'] }}</span>
                                            <span class="text-slate-400"> &middot; {{ $r['label'] }}</span>
                                            @if ($r['pending'])
                                                <span class="text-amber-600 text-xs"> (request pending)</span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label for="message" class="block text-xs font-medium text-slate-500 mb-2">Message (optional)</label>
                            <textarea name="message" id="message" rows="3" maxlength="1000"
                                      class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2 focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                                      placeholder="e.g. Could you review my work on the Q3 dashboard project?"></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="open = false" class="text-sm font-medium text-slate-600 px-4 py-2 rounded-lg hover:bg-slate-50 transition">
                                Cancel
                            </button>
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                                Send Request
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-student-dashboard-layout>