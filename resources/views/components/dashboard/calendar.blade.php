@props(['date', 'quarters' => []])

@php
    $monthStart = $date->copy()->startOfMonth();
    $monthDays = [...array_fill(0, $monthStart->dayOfWeekIso - 1, null), ...range(1, $monthStart->daysInMonth)];
    $weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $today = $date->toDateString();
    $terms = collect($quarters)->filter(fn ($term) => $term->start_date && $term->end_date)
        ->map(fn ($term) => [
            'name' => $term->name,
            'start' => $term->start_date->toDateString(),
            'end' => $term->end_date->toDateString(),
        ])->values();
    $currentTerm = $terms->first(fn ($term) => $term['start'] <= $today && $today <= $term['end']);
@endphp

@pushOnce('scripts')
    <script src="{{ asset('js/dashboard-calendar.js') }}"></script>
@endPushOnce

<section class="role-dashboard-card role-calendar" aria-labelledby="dashboard-calendar-title"
         x-data="dashboardCalendar(@js($today), @js($terms))">
    <div class="role-calendar-heading">
        <div>
            <p class="role-card-meta">Selected date</p>
            <h2 id="dashboard-calendar-title" class="role-card-title" aria-live="polite">
                <time datetime="{{ $today }}" :datetime="selectedDate" x-text="selectedLabel">{{ $date->format('M j, Y') }}</time>
            </h2>
        </div>
        <button type="button" class="role-calendar-control" @click="goToToday()"
                :disabled="selectedDate === today && focusedDate.slice(0, 7) === today.slice(0, 7)" x-cloak>Today</button>
    </div>
    <div class="role-calendar-caption">
        <strong x-text="monthLabel" x-effect="animateMonth($el, focusedDate.slice(0, 7))"
                aria-live="polite">{{ $monthStart->format('F Y') }}</strong>
        <div class="role-calendar-navigation" x-cloak>
            <button type="button" class="role-calendar-control" @click="changeMonth(-1)" aria-label="Previous month">
                <span aria-hidden="true">&lsaquo;</span>
            </button>
            <button type="button" class="role-calendar-control" @click="changeMonth(1)" aria-label="Next month">
                <span aria-hidden="true">&rsaquo;</span>
            </button>
        </div>
    </div>
    <table class="role-calendar-grid" aria-label="{{ $monthStart->format('F Y') }} calendar" :aria-label="monthLabel + ' calendar'">
        <thead>
            <tr>
                @foreach($weekdays as $weekday)
                    <th scope="col" aria-label="{{ $weekday }}">{{ $weekday[0] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody x-show="false">
            @foreach(array_chunk(array_pad($monthDays, 42, null), 7) as $week)
                <tr>
                    @foreach($week as $day)
                        <td>
                            @if($day)
                                <time datetime="{{ $monthStart->format('Y-m') . '-' . sprintf('%02d', $day) }}"
                                      @if($day === $date->day) aria-current="date"@endif>{{ $day }}</time>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        <tbody x-cloak>
            <template x-for="(week, index) in weeks" :key="index">
                <tr>
                    <template x-for="(day, column) in week" :key="column">
                        <td>
                            <template x-if="day">
                                <button type="button" class="role-calendar-day" :data-calendar-date="day.key"
                                        :aria-label="day.label" :aria-pressed="selectedDate === day.key"
                                        :aria-current="today === day.key ? 'date' : null"
                                        :tabindex="focusedDate === day.key ? 0 : -1"
                                        x-effect="if (focusPending && focusedDate === day?.key) focusDay($el)"
                                        @click="selectDate(day.key)" @keydown="handleDayKey($event)" x-text="day.day"></button>
                            </template>
                        </td>
                    </template>
                </tr>
            </template>
        </tbody>
    </table>
    @if($terms->isNotEmpty())
        <p class="role-calendar-term">
            <span class="portal-status portal-status--green" x-show="selectedTerm" @unless($currentTerm) x-cloak @endunless
                  x-text="selectedTerm?.name">{{ $currentTerm['name'] ?? '' }}</span>
            <span class="role-card-meta" x-show="selectedTerm?.start === selectedDate" x-cloak>Term begins</span>
            <span class="role-card-meta" x-show="selectedTerm?.end === selectedDate" x-cloak>Term ends</span>
        </p>
    @endif
</section>
