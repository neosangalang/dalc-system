@extends('layouts.app')

@section('title', 'All Announcements')

@section('content')
<!-- Main Container -->
<div class="w-full">
    <div class="max-w-[1200px] mx-auto space-y-6">

        <!-- HEADER & DATE SELECTOR COMPONENT (Matching Daily Reports) -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b-2 border-slate-200 pb-3 mb-6 sm:mb-8">
            
            <!-- Left: Title & Subtitle -->
            <div class="flex flex-col gap-1">
                <h1 class="guardian-page-title">School announcements</h1>
                <p class="guardian-copy mt-2">Read school notices or choose a date.</p>
            </div>

            <!-- Right: Dedicated Date Selector Component -->
            <div class="flex flex-wrap items-center gap-2 self-start lg:self-auto w-full lg:w-auto">
                
                <!-- Step to Older Announcement -->
                @if(!empty($prevDate))
                    <a href="{{ route('guardian.announcements.index', ['date' => $prevDate]) }}" 
                       title="Previous announcement: {{ \Carbon\Carbon::parse($prevDate)->format('M d, Y') }}"
                       class="guardian-control portal-secondary">
                        <i class="fa-solid fa-chevron-left text-[11px] text-slate-500"></i>
                        <span>Earlier notices</span>
                    </a>
                @else
                    <span class="guardian-control text-slate-600" aria-disabled="true">
                        <i class="fa-solid fa-chevron-left text-[11px] text-slate-300"></i>
                        <span>Earlier notices</span>
                    </span>
                @endif

                <!-- Date Picker Form -->
                <form method="GET" action="{{ route('guardian.announcements.index') }}" class="flex flex-wrap items-end gap-2 m-0">
                    <div>
                        <label for="announcement_date_selector" class="block text-base font-semibold mb-1">Announcement date</label>
                        <input type="date" 
                               name="date" 
                               id="announcement_date_selector"
                               value="{{ $selectedDate !== 'all' ? $selectedDate : '' }}" 
                               onchange="this.form.submit()" 
                               class="min-h-11 px-3 text-base"
                               title="Select specific announcement date">
                    </div>

                    @if($availableDates->count() > 1)
                        <div>
                        <label for="announcement_date_list" class="block text-base font-semibold mb-1">Dates with announcements</label>
                        <select id="announcement_date_list" onchange="if(this.value) window.location.href='{{ route('guardian.announcements.index') }}?date=' + this.value"
                                class="min-h-11 px-3 text-base"
                                title="Jump to announcement date">
                            <option value="" disabled>Choose a date</option>
                            @foreach($availableDates as $d)
                                <option value="{{ $d }}" {{ $selectedDate === $d ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::parse($d)->format('M d, Y') }}
                                </option>
                            @endforeach
                            <option value="all" {{ $selectedDate === 'all' ? 'selected' : '' }}>All Dates ({{ $allAnnouncements->count() }})</option>
                        </select>
                        </div>
                    @endif
                </form>

                <!-- Step to Newer Announcement -->
                @if(!empty($nextDate))
                    <a href="{{ route('guardian.announcements.index', ['date' => $nextDate]) }}" 
                       title="Next announcement: {{ \Carbon\Carbon::parse($nextDate)->format('M d, Y') }}"
                       class="guardian-control portal-secondary">
                        <span>Newer notices</span>
                        <i class="fa-solid fa-chevron-right text-[11px] text-slate-500"></i>
                    </a>
                @else
                    <span class="guardian-control text-slate-600" aria-disabled="true">
                        <span>Newer notices</span>
                        <i class="fa-solid fa-chevron-right text-[11px] text-slate-300"></i>
                    </span>
                @endif

            </div>
        </div>

        <!-- SPECIFIED DATE ANNOUNCEMENTS DISPLAY -->
        <section>
            <div class="portal-panel p-4 sm:p-5 flex flex-col gap-5" data-tone="blue">
                
                @forelse($announcements as $announcement)
                    <div id="announcement-{{ $announcement->id }}" class="guardian-announcement flex flex-col gap-2">
                        <!-- Announcement Header -->
                        <div class="flex items-center gap-3 sm:gap-4 mb-1">
                            <div class="dashboard-tile-icon" aria-hidden="true">
                                <i class="fa-solid fa-bullhorn"></i>
                            </div>
                            <div class="flex flex-col min-w-0">
                                <h2 class="guardian-section-title">{{ $announcement->title }}</h2>
                                <span class="guardian-date">
                                    <i class="fa-regular fa-clock mr-1"></i> Posted {{ \Carbon\Carbon::parse($announcement->created_at)->format('F j, Y') }} ({{ \Carbon\Carbon::parse($announcement->created_at)->diffForHumans() }})
                                </span>
                            </div>
                        </div>

                        <!-- Content Bubble (Full width on mobile, indented on tablet/desktop) -->
                        <div class="border-t border-slate-200 pt-3 mt-1 sm:ml-11">
                            
                            <!-- Dynamic Category Badge -->
                            @php
                                $badgeIcon = match($announcement->type ?? 'Center Update') {
                                    'Class Suspension' => 'fa-triangle-exclamation',
                                    'Holiday'          => 'fa-calendar-star',
                                    'Event'            => 'fa-calendar-check',
                                    default            => 'fa-bullhorn',
                                };
                            @endphp
                            <span class="portal-status mb-3">
                                <i class="fa-solid {{ $badgeIcon }} mr-1"></i> {{ $announcement->type ?? 'Center Update' }}
                            </span>

                            <!-- Attached Image (Clean, uncropped container with click-to-view) -->
                            @if($announcement->image_path)
                                <div class="mb-5" x-data="{ imageAvailable: true }">
                                    <a href="{{ asset('storage/' . $announcement->image_path) }}" target="_blank" x-show="imageAvailable" class="block w-fit max-w-full text-center" aria-label="Open full-size announcement picture in a new tab">
                                        <img src="{{ asset('storage/' . $announcement->image_path) }}" alt="{{ $announcement->title }}" class="max-h-[520px] w-auto max-w-full object-contain rounded-lg" x-init="imageAvailable = !$el.complete || $el.naturalWidth > 0" x-on:error="imageAvailable = false">
                                        <span class="guardian-control portal-secondary mt-2"><i class="fa-solid fa-expand" aria-hidden="true"></i> Open full-size picture</span>
                                    </a>
                                    <p x-show="!imageAvailable" x-cloak class="guardian-copy">This picture is unavailable.</p>
                                </div>
                            @endif

                            <p class="guardian-copy whitespace-pre-line">{{ $announcement->content }}</p>

                            <!-- FACEBOOK-STYLE COMMENTS -->
                            @include('partials.announcement-comments', ['announcement' => $announcement])
                        </div>
                    </div>

                    <!-- Divider -->
                    @if (!$loop->last)
                        <div class="w-full h-px bg-black/5 my-4 ml-0 sm:ml-[56px] sm:w-[calc(100%-56px)]"></div>
                    @endif

                @empty
                    <!-- Empty State (Matching Daily Reports Archive) -->
                    <div class="bg-white rounded-lg p-8 sm:p-12 text-center text-slate-500">
                        <div class="w-16 h-16 bg-slate-100 rounded-md flex items-center justify-center mx-auto mb-4 text-slate-400 text-2xl">
                            <i class="fa-regular fa-calendar-xmark"></i>
                        </div>
                        @if($selectedDate !== 'all')
                            <h4 class="text-base sm:text-lg font-bold text-slate-700 mb-1">
                                No Announcement Found for {{ \Carbon\Carbon::parse($selectedDate)->format('F j, Y') }}
                            </h4>
                            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto mb-6">
                                There are no announcements posted on this specific date. Pick another date using the selector above or return to the latest announcement.
                            </p>
                            @if($availableDates->isNotEmpty())
                                <a href="{{ route('guardian.announcements.index', ['date' => $availableDates->first()]) }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs rounded-lg transition-colors">
                                    <i class="fa-solid fa-clock-rotate-left"></i> View Latest Announcement ({{ \Carbon\Carbon::parse($availableDates->first())->format('M j, Y') }})
                                </a>
                            @endif
                        @else
                            <h4 class="text-base sm:text-lg font-bold text-slate-700 mb-1">No Announcements Yet</h4>
                            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">We'll let you know when the center posts an update.</p>
                        @endif
                    </div>
                @endforelse

            </div>
        </section>

    </div>
</div>
@endsection
