@props(['label', 'metrics'])

<section @class(['role-dashboard-stats', 'role-dashboard-stats--four' => count($metrics) === 4]) aria-label="{{ $label }}">
    @foreach($metrics as $key => [$value, $title, $icon, $tone])
        <div class="role-dashboard-card role-stat" data-tone="{{ $tone }}">
            <span class="dashboard-tile-icon" aria-hidden="true"><i class="fa-solid fa-{{ $icon }}"></i></span>
            <p class="role-stat-value" @if(is_string($key)) data-student-summary="{{ $key }}" @endif>{{ $value }}</p>
            <p class="role-stat-label">{{ $title }}</p>
        </div>
    @endforeach
</section>
