@props(['students', 'selected'])

<div class="guardian-student-picker" data-active-student="{{ $selected->id }}"
     :data-active-student="activeStudentId" :aria-busy="switchingStudent">
    <p class="guardian-student-label">Viewing information for</p>
    <div class="guardian-student-identity">
        <span class="portal-initials" aria-hidden="true" data-student-summary="initials">{{ Str::upper(Str::substr($selected->first_name, 0, 1) . Str::substr($selected->last_name, 0, 1)) }}</span>
        <p class="guardian-student-name" data-student-summary="name" title="{{ $selected->first_name }} {{ $selected->last_name }}">{{ $selected->first_name }} {{ $selected->last_name }}</p>
    </div>

    @if($students->count() > 1)
        <details class="guardian-disclosure mt-2" x-data @click.outside="$el.open = false"
                 @keydown.escape="if ($el.open) { $el.open = false; $refs.toggle.focus(); }">
            <summary x-ref="toggle" class="guardian-control portal-secondary">
                <span x-text="switchingStudent ? 'Changing student…' : 'Change student'">Change student</span>
                <i class="fa-solid fa-chevron-down guardian-disclosure-arrow" aria-hidden="true"></i>
            </summary>
            <ul class="guardian-disclosure-options">
                @foreach($students as $student)
                    <li>
                        <a href="{{ route(Route::currentRouteName(), ['student_id' => $student->id] + request()->except(['student_id', 'student', 'goal_id', 'report_id'])) }}"
                           data-student-option="{{ $student->id }}"
                           @class(['guardian-choice', 'guardian-choice-current' => $student->id === $selected->id])
                           @if($student->id === $selected->id) aria-current="true" @endif
                           :class="{ 'guardian-choice-current': activeStudentId === $el.dataset.studentOption }"
                           :aria-current="activeStudentId === $el.dataset.studentOption ? 'true' : null">
                            <span>{{ $student->first_name }} {{ $student->last_name }}</span>
                            <span aria-hidden="true" @if($student->id !== $selected->id) hidden @endif
                                  :hidden="activeStudentId !== $el.closest('[data-student-option]').dataset.studentOption">Selected</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
</div>
