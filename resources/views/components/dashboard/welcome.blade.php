@props(['date', 'name', 'message', 'messageKey' => null])

@php
    $greeting = match (true) {
        $date->hour < 12 => 'Good morning',
        $date->hour < 18 => 'Good afternoon',
        default => 'Good evening',
    };
@endphp

<section {{ $attributes->class(['role-hero', 'role-dashboard-welcome']) }} aria-labelledby="dashboard-welcome-title">
    <div>
        <time class="role-hero-date" datetime="{{ $date->toDateString() }}">{{ $date->format('l, F j, Y') }}</time>
        <h2 id="dashboard-welcome-title">{{ $greeting }}, {{ $name }}</h2>
        <p @if($messageKey) data-student-summary="{{ $messageKey }}" @endif>{{ $message }}</p>
    </div>
    {{ $slot }}
</section>
