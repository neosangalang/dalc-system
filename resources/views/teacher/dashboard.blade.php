@extends('layouts.app')

@section('title', 'Teacher Dashboard')

@php
    $teacher = Auth::user();
    $activeQuarter = $quarters->firstWhere('is_active', true);
    $workdays = collect(range(0, 4))->map(fn ($offset) => $weekStart->addDays($offset));
    $loggedWeekdays = $workdays->filter(fn ($day) => $logsByDay->has($day->toDateString()))->count();

    $logsSummary = $logsThisWeek
        ? $logsThisWeek . ' ' . Str::plural('log', $logsThisWeek) . ' recorded this week.'
        : 'You have no logs yet this week.';
    $welcomeMessage = $activeQuarter?->end_date
        ? $activeQuarter->name . ' ends ' . $activeQuarter->end_date->format('M j') . '. ' . $logsSummary
        : $logsSummary;
@endphp

@section('dashboard-subtitle')
    @if($activeQuarter)
        <span aria-hidden="true">·</span> {{ $activeQuarter->name }}
    @endif
@endsection

@section('header-search')
    <form action="{{ route('teacher.students.index') }}" method="GET" role="search" class="role-dashboard-search"
          x-data="{ query: '', open: false }" @focusin="open = true" @click.outside="open = false"
          @focusout="if (!$el.contains($event.relatedTarget)) open = false"
          @keydown.escape="if (open) { $refs.search.focus(); open = false }">
        <label class="sr-only" for="teacher-dashboard-search">Search students or reports</label>
        <input type="search" name="search" id="teacher-dashboard-search" placeholder="Search students or reports"
               x-model="query" x-ref="search" @input="open = true">
        <button type="submit" aria-label="Search students"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
        <div class="portal-menu role-search-options" x-show="open && query.trim()" x-cloak>
            <button type="submit" formaction="{{ route('teacher.reports.index') }}">Search reports</button>
        </div>
    </form>
@endsection

@section('content')
<div class="role-dashboard">
    <div class="role-dashboard-main">
        <x-dashboard.welcome :date="$today" :name="$teacher->name" :message="$welcomeMessage" />

        <x-dashboard.metrics label="Teaching summary" :metrics="[
            [$myStudentsCount, 'My students', 'user-group', 'blue'],
            [$logsThisWeek, 'Logs this week', 'pen', 'green'],
            [$activeGoals, 'Active IEP goals', 'bullseye', 'violet'],
        ]" />

        <section class="role-dashboard-card teacher-term-dates" aria-labelledby="teacher-term-dates-title">
            <div class="teacher-term-heading">
                <span class="teacher-term-heading-icon" aria-hidden="true">
                    <i class="fa-regular fa-calendar-days"></i>
                </span>
                <h2 class="role-card-title" id="teacher-term-dates-title">Academic calendar</h2>
            </div>

            @if($quarters->isNotEmpty())
                <ol class="teacher-term-list" role="list">
                    @foreach($quarters as $quarter)
                        <li class="teacher-term-item" @if($quarter->is_active) aria-current="step" @endif>
                            <div class="teacher-term-card">
                                <div class="teacher-term-card-heading">
                                    <h3>{{ $quarter->name }}</h3>
                                    @if($quarter->is_active)
                                        <span class="portal-status portal-status--green">Current</span>
                                    @endif
                                </div>
                                <dl class="teacher-term-range">
                                    <dt>Starts</dt>
                                    <dd>
                                        @if($quarter->start_date)
                                            <time datetime="{{ $quarter->start_date->toDateString() }}">{{ $quarter->start_date->format('M j, Y') }}</time>
                                        @else
                                            Not set
                                        @endif
                                    </dd>
                                    <dt>Ends</dt>
                                    <dd>
                                        @if($quarter->end_date)
                                            <time datetime="{{ $quarter->end_date->toDateString() }}">{{ $quarter->end_date->format('M j, Y') }}</time>
                                        @else
                                            Not set
                                        @endif
                                    </dd>
                                </dl>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="teacher-term-empty">No academic terms are scheduled.</p>
            @endif
        </section>
    </div>

    <aside class="role-dashboard-rail" aria-label="Teaching schedule and activity">
        <x-dashboard.calendar :date="$today" :quarters="$quarters" />

        <section class="role-dashboard-card teacher-weekly-logs" aria-labelledby="teacher-logs-title">
            <div class="role-rail-heading">
                <h2 class="role-card-title" id="teacher-logs-title">Logs this week</h2>
                <p class="role-card-meta">{{ $loggedWeekdays }} of 5 weekdays</p>
            </div>
            <ul class="teacher-week-chart">
                @foreach($workdays as $day)
                    @php $count = $logsByDay->get($day->toDateString(), 0); @endphp
                    <li @if($day->isSameDay($today)) aria-current="date" @endif>
                        <span class="sr-only">{{ $day->format('l') }}: {{ $count }} {{ Str::plural('log', $count) }}</span>
                        <span class="teacher-week-bar" aria-hidden="true">
                            @if($count)
                                <i class="fa-solid fa-check"></i>
                            @endif
                        </span>
                        <span aria-hidden="true">{{ $day->format('l')[0] }}</span>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('teacher.daily-logs.index', ['tab' => 'history']) }}" class="document-action teacher-log-action">
                <i class="fa-solid fa-file-pdf" aria-hidden="true"></i> View daily log PDFs
            </a>
        </section>
    </aside>
</div>
@endsection
