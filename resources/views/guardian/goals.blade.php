@extends('layouts.app')

@section('title', 'Student Goals')

@section('content')

@if($myChildren->count() > 1)
    @include('components.comment-thread-scripts')
@endif

<style>
    [x-cloak] { display: none !important; }
</style>

<!-- Main Container -->
<div class="w-full max-w-[1200px] mx-auto space-y-6 md:space-y-8"
    x-data="{ @include('guardian.partials.student-switcher-state') }"
    @click="switchStudent($event)">

    <!-- HEADER SECTION -->
    <div class="flex flex-col md:flex-row md:justify-between md:items-end mb-8 gap-4 w-full">
        <div>
            <h1 class="guardian-page-title mb-1 m-0">Learning Goals</h1>
            <p class="guardian-copy mt-2">Track your child's progress in learning, communication, and daily skills.</p>
        </div>
        
        @if(isset($activeChild) && isset($myChildren))
            <div class="w-full md:w-80 shrink-0">
                <x-guardian-student-picker :students="$myChildren" :selected="$activeChild" />
            </div>
        @endif
    </div>

    @if(isset($activeChild))
        <div id="guardian-goal-progress" x-ref="studentContent" class="portal-panel overflow-hidden mb-6"
             data-student-panel data-tone="violet" :aria-busy="switchingStudent" :inert="switchingStudent">
            
            <!-- MAIN CARD HEADER -->
            <div class="px-5 sm:px-6 py-4 sm:py-5 border-b border-black/10 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 sm:gap-4 bg-white">
                <h5 class="font-extrabold text-[#1E2657] m-0 text-base sm:text-lg flex items-center leading-tight">
                    <i class="fa fa-chart-pie text-[#8B5CF6] mr-2.5"></i> {{ $activeChild->first_name }}'s IEP Goal Progress
                </h5>
                
                <a href="{{ route('guardian.goals.download-iep', $activeChild->id) }}" target="_blank" title="View Official IEP" class="document-action guardian-control w-full sm:w-auto" aria-label="Open IEP PDF in a new tab">
                    <i class="fa fa-file-pdf mr-2"></i> Open IEP PDF
                </a>
            </div>
            
            <div class="p-5 sm:p-6 grid grid-cols-1 gap-5 sm:gap-6 bg-[#F4F6FA]/50">
                @forelse($activeChild->iepGoals as $goal)
                    
                    @php
                        // Check if the teacher has replied and it is unread by the guardian
                        $goalUnreadCount = $goal->comments->filter(function($comment) {
                            return $comment->user_id != Auth::id() && !$comment->is_guardian_read;
                        })->count();
                    @endphp

                    <!-- GOAL CARD: Reactive Alpine State Wrapper -->
                    <div x-data="{ 
                            goalUnread: {{ $goalUnreadCount > 0 ? 'true' : 'false' }},
                            markAsRead() {
                                if (this.goalUnread) {
                                    this.goalUnread = false;
                                    fetch('{{ route('guardian.goals.mark-read', $goal->id) }}', {
                                        method: 'POST',
                                        headers: { 
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}', 
                                            'Accept': 'application/json',
                                            'Content-Type': 'application/json'
                                        }
                                    }).catch(err => console.error('Error marking as read', err));
                                }
                            }
                         }" 
                         id="goal-{{ $goal->id }}"
                         class="bg-white rounded-lg border transition-colors duration-150 overflow-hidden {{ request('goal_id') == $goal->id ? 'ring-2 ring-[#8B5CF6] border-[#8B5CF6]' : '' }}"
                         :class="goalUnread ? 'border-red-400 ring-2 ring-red-400/20' : 'border-black/15'">
                        
                        <!-- GOAL HEADER -->
                        <div class="px-5 sm:px-6 py-4 sm:py-5 border-b border-black/10 bg-white flex flex-wrap justify-between items-center gap-2 sm:gap-0 transition-colors duration-150"
                             :class="goalUnread ? 'bg-red-50/30' : 'bg-white'">
                            
                            <h6 class="m-0 font-extrabold text-[#1E2657] flex items-center gap-3 text-[14px] sm:text-base">
                                <div class="w-8 h-8 bg-[#F4F6FA] text-[#8B5CF6] border border-black/5 rounded-lg flex items-center justify-center shrink-0">
                                    <i class="fa fa-layer-group text-[13px]"></i>
                                </div>
                                {{ $goal->domain }}
                                
                                <!-- Reactive New Reply Badge -->
                                <span x-show="goalUnread" 
                                      x-transition.opacity.duration.120ms
                                      class="inline-flex items-center px-2.5 py-1 rounded-md bg-red-500 text-white font-extrabold text-[9px] uppercase tracking-widest ml-1">
                                    <i class="fa fa-bell mr-1.5"></i> New Reply
                                </span>
                            </h6>
                            
                            @if($goal->status == 'achieved')
                                <span class="portal-status portal-status--green">
                                    <i class="fa fa-check-circle mr-1.5"></i> Achieved
                                </span>
                            @else
                                <span class="portal-status portal-status--amber">
                                    <i class="faner fa-spin mr-1.5"></i> In Progress
                                </span>
                            @endif
                        </div>

                        <!-- GOAL BODY -->
                        <div class="p-5 sm:p-6">
                            @php
                                $text = $goal->goal_description ?? '';
                                
                                // Split multiple objectives if separated by AI block dividers
                                $sections = explode('------------------------', $text);
                                $parsedHtml = '';

                                foreach ($sections as $section) {
                                    $section = trim($section);
                                    if (empty($section)) continue;

                                    $objText = '';
                                    $actText = '';

                                    if (strpos($section, 'ACTIVITIES:') !== false) {
                                        $subParts = explode('ACTIVITIES:', $section);
                                        $objText = trim(str_replace('OBJECTIVE:', '', $subParts[0]));
                                        $actText = trim($subParts[1]);
                                    } else {
                                        $objText = trim(str_replace('OBJECTIVE:', '', $section));
                                    }

                                    // Build objective card box
                                    $parsedHtml .= '<div class="bg-white border-y border-r border-l-4 border-black/15 border-l-[#8B5CF6] rounded-r-lg p-5 mb-4">';
                                    $parsedHtml .= '<h6 class="uppercase text-[#8B5CF6] font-extrabold text-[10px] tracking-widest mb-2 flex items-center m-0"><i class="fa fa-bullseye mr-1.5 text-[#8B5CF6]"></i> Objective</h6>';
                                    $parsedHtml .= '<p class="m-0 text-[#1E2657] text-[14px] font-extrabold leading-relaxed">' . htmlspecialchars($objText) . '</p>';
                                    $parsedHtml .= '</div>';

                                    // Build activity checklist box for this objective
                                    $parsedHtml .= '<div class="mb-6">';
                                    $parsedHtml .= '<h6 class="uppercase text-[#6B7086] font-extrabold text-[10px] tracking-widest mb-3 px-1 flex items-center m-0"><i class="fa fa-list-check mr-1.5 text-[#9CA0AF]"></i> Activities / Interventions</h6>';
                                    $parsedHtml .= '<div class="max-h-[300px] overflow-y-auto pr-2 border border-black/15 bg-slate-50/30 rounded-lg p-3 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:bg-[#D1D5DB] [&::-webkit-scrollbar-thumb]:rounded-md hover:[&::-webkit-scrollbar-thumb]:bg-[#9CA0AF]">';

                                    if ($actText) {
                                        $actText = str_replace(["\r\n", "\r"], "\n", $actText);
                                        $actText = preg_replace('/(?<=\S)\s*(\[[xX\s]\])/', "\n$1", $actText);
                                        $lines = explode("\n", trim($actText));

                                        foreach ($lines as $line) {
                                            $line = trim($line);
                                            if (empty($line)) continue;

                                            if (str_starts_with($line, '- ')) {
                                                $line = preg_replace('/^- /', '[ ] ', $line);
                                            }

                                            // Unchecked
                                            if (preg_match('/^\[[\s]*\]/', $line)) {
                                                $itemText = trim(preg_replace('/^\[[\s]*\]/', '', $line));
                                                $parsedHtml .= '<div class="flex items-start gap-3 mb-2 px-3 py-2.5 rounded-lg border border-black/15 bg-white"><div class="w-4 h-4 bg-white border border-black/20 rounded shrink-0 mt-0.5"></div><span class="text-[13px] font-medium text-[#1E2657] leading-tight pt-[1px]">' . htmlspecialchars($itemText) . '</span></div>';
                                            } 
                                            // Checked
                                            elseif (preg_match('/^\[[xX]\]/', $line)) {
                                                $itemText = trim(preg_replace('/^\[[xX]\]/', '', $line));
                                                $parsedHtml .= '<div class="flex items-start gap-3 mb-2 px-3 py-2.5 rounded-lg bg-[#F4F6FA] border border-black/5"><div class="w-4 h-4 bg-[#10B981] border border-[#10B981] rounded shrink-0 mt-0.5 flex items-center justify-center"><i class="fa fa-check text-white text-[10px]"></i></div><span class="text-[13px] font-medium text-[#9CA0AF] line-through leading-tight pt-[1px]">' . htmlspecialchars($itemText) . '</span></div>';
                                            }
                                            else {
                                                $parsedHtml .= '<div class="mt-3 mb-2 px-1 text-[11px] font-extrabold text-[#3B82F6] uppercase tracking-widest">' . htmlspecialchars($line) . '</div>';
                                            }
                                        }
                                    } else {
                                        $parsedHtml .= '<p class="text-[#9CA0AF] text-[13px] font-medium mb-0 px-3">No specific activities listed.</p>';
                                    }

                                    $parsedHtml .= '</div></div>';
                                }
                            @endphp

                            {!! $parsedHtml !!}

                            <div class="mt-5 max-w-xl">
                                <div class="mb-2 flex items-baseline justify-between gap-3">
                                    <label for="goal-progress-{{ $goal->id }}" class="portal-label">IEP progress</label>
                                    <span class="text-base font-semibold tabular-nums">{{ $goal->progress_percentage }}%</span>
                                </div>
                                <progress id="goal-progress-{{ $goal->id }}" class="portal-progress" data-tone="violet"
                                          value="{{ $goal->progress_percentage }}" max="100">{{ $goal->progress_percentage }}%</progress>
                            </div>
                        </div>

                        <!-- GOAL COMMENTS: Interactive Read Trigger on Hover/Tap -->
                        <div class="border-t border-black/10 p-5 sm:p-6 transition-colors duration-150 rounded-b-lg cursor-pointer"
                             :class="goalUnread ? 'bg-red-50/70 hover:bg-[#F4F6FA]' : 'bg-[#F4F6FA]'"
                             @mouseenter.once="markAsRead()"
                             @touchstart.once="markAsRead()">
                            
                            <div class="flex justify-between items-center mb-4">
                                <h6 class="font-extrabold transition-colors duration-150 flex items-center m-0 text-[11px] uppercase tracking-widest"
                                    :class="goalUnread ? 'text-red-500' : 'text-[#6B7086]'">
                                    <i class="fa fa-comments mr-2" :class="goalUnread ? 'text-red-500' : 'text-[#9CA0AF]'"></i> Discussion & Notes
                                </h6>
                                
                                <span x-show="goalUnread" x-transition.opacity.duration.120ms class="text-[9px] font-extrabold text-red-500 uppercase tracking-widest">
                                    Tap or hover here to clear
                                </span>
                            </div>

                            @include('components.comment-thread', ['item' => $goal])
                        </div>

                    </div>
                @empty
                    <div class="w-full text-center py-12 bg-white rounded-lg border border-black/15">
                        <i class="fa fa-clipboard-list text-5xl mb-4 text-[#E8E5DC]"></i>
                        <p class="text-[15px] font-extrabold text-[#1E2657] m-0 mb-1">No IEP Goals Assigned Yet</p>
                        <p class="text-[13px] font-medium text-[#6B7086] m-0">Goals will appear here once the teacher establishes them.</p>
                    </div>
                @endforelse
            </div>
        </div>
    @else
        <div class="bg-sky-50 border border-sky-200 text-sky-800 px-5 py-4 rounded-lg flex items-center gap-3">
            <i class="fa fa-info-circle text-sky-500 text-xl shrink-0"></i> 
            <span class="text-[13px] font-extrabold leading-snug">No children are currently linked to your account.</span>
        </div>
    @endif

    <p role="status" class="sr-only" x-text="studentStatus"></p>
</div>

@if(request('goal_id'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const targetId = 'goal-{{ request('goal_id') }}';
        const el = document.getElementById(targetId);
        if (el) {
            setTimeout(function() {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 300);
        }
    });
</script>
@endif

@endsection
