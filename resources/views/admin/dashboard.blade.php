@extends('layouts.app')

@section('title', 'Admin Dashboard')

@php
    $today = now('Asia/Manila');
    $approvalsUrl = route('admin.report-approval.index');
    $approvalSummary = $pendingReports
        ? $pendingReports . ' ' . Str::plural('report', $pendingReports) . ' awaiting approval.'
        : 'No reports are waiting for approval.';
@endphp

@section('header-search')
    <form action="{{ $approvalsUrl }}" method="GET" role="search" class="role-dashboard-search">
        <label class="sr-only" for="admin-dashboard-search">Search pending reports</label>
        <input type="search" name="search" id="admin-dashboard-search" placeholder="Search pending reports">
        <button type="submit" aria-label="Search pending reports"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
    </form>
@endsection

@section('content')
<div class="role-dashboard">
    <div class="role-dashboard-main">
        <x-dashboard.welcome :date="$today" :name="Auth::user()->name" :message="$approvalSummary" />

        <x-dashboard.metrics label="School statistics" :metrics="[
            [$totalStudents, 'Active students', 'user-group', 'blue'],
            [$activeTeachers, 'Active teachers', 'person-chalkboard', 'green'],
            [$guardians, 'Guardians', 'users', 'violet'],
            [$pendingReports, 'Reports due', 'file-circle-check', 'amber'],
        ]" />

        <section class="role-dashboard-card role-dashboard-section" aria-labelledby="admin-recent-students-title">
            <h2 id="admin-recent-students-title" class="role-card-title">Recently added students</h2>

            <ul class="role-divided-list">
                @forelse($recentStudents as $student)
                    <li>
                        <a href="{{ route('admin.students.show', $student) }}" class="role-module-link" data-tone="blue">
                            <span class="role-module-text">
                                <strong>{{ $student->first_name }} {{ $student->last_name }}</strong>
                                @if($student->created_at)
                                    <small><time datetime="{{ $student->created_at->toDateString() }}">{{ $student->created_at->format('M j, Y') }}</time></small>
                                @endif
                            </span>
                            <i class="fa-solid fa-arrow-right role-module-arrow" aria-hidden="true"></i>
                        </a>
                    </li>
                @empty
                    <li class="role-card-meta py-3">No students have been added yet.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <aside class="role-dashboard-rail" aria-label="School calendar">
        <x-dashboard.calendar :date="$today" />
    </aside>
</div>
@endsection
