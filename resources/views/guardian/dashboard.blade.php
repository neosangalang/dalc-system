@extends('layouts.app')

@section('title', 'Guardian Dashboard')

@php
$today = now('Asia/Manila');
$welcomeMessage = $activeChild
? 'See what’s new for ' . $activeChild->first_name . ' at school.'
: 'Read the latest updates from your school.';
@endphp

@section('content')
<div class="role-dashboard guardian-dashboard"
    x-data="{ imageOpen: false, imageSrc: '', imageTitle: '', imageTrigger: null,
         @include('guardian.partials.student-switcher-state')
         closeImage() {
             this.imageOpen = false;
             const trigger = this.imageTrigger;
             this.imageTrigger = null;
             this.$nextTick(() => trigger?.focus({ preventScroll: true }));
         }
     }"
    @click="switchStudent($event)"
    @open-announcement-image="
         imageSrc = $event.detail.src;
         imageTitle = $event.detail.title;
         imageTrigger = $event.detail.trigger;
         imageOpen = true;
         $nextTick(() => $refs.closeImage.focus());
     ">
    <div class="role-dashboard-main">
        <x-dashboard.welcome :date="$today" :name="Auth::user()->name" :message="$welcomeMessage" message-key="welcome" class="guardian-welcome">
            @if($activeChild)
            <x-guardian-student-picker :students="$myChildren" :selected="$activeChild" />
            @else
            <p class="guardian-empty guardian-copy">No student is linked to this account yet. Contact the school office for help.</p>
            @endif
        </x-dashboard.welcome>

        @if($activeChild)
        <p role="status" class="sr-only" x-text="studentStatus"></p>
        <x-dashboard.metrics label="Family summary" :metrics="[
                'goals' => [$activeGoals->count(), 'Active learning goals', 'bullseye', 'violet'],
                'daily-reports' => [$recentLogs->count(), 'Daily reports today', 'file-lines', 'green'],
                [$newAnnouncementsCount, 'New announcements', 'bullhorn', 'blue'],
            ]" />

        <details class="role-dashboard-card p-4 sm:p-5" :inert="switchingStudent">
            <summary class="role-card-title cursor-pointer">School reports by term</summary>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach(\App\Models\Report::SCHOOL_TERMS as $type => $label)
                    <a href="{{ route('guardian.reports', ['type' => $type]) }}" class="guardian-control portal-secondary">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </details>
        @endif

        @include('guardian.partials.dashboard-announcements')
    </div>

    <aside class="role-dashboard-rail" aria-label="Calendar">
        <x-dashboard.calendar :date="$today" />
    </aside>

    <div hidden :hidden="!imageOpen" :inert="!imageOpen"
        @click.self="closeImage()" @keydown.escape="closeImage()"
        class="guardian-image-dialog fixed inset-0 z-[120] flex items-center justify-center bg-black/80 p-3 sm:p-6"
        role="dialog" aria-modal="true" aria-labelledby="guardian-image-title">
        <div class="w-full max-w-4xl rounded-lg bg-white overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-4">
                <h2 id="guardian-image-title" class="guardian-section-title" x-text="imageTitle"></h2>
                <button type="button" x-ref="closeImage" @click="closeImage()" @keydown.tab.prevent="$el.focus()" class="guardian-control portal-secondary">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    Close picture
                </button>
            </div>
            <div class="p-3">
                <img :src="imageSrc || null" :alt="imageTitle" class="block max-h-[70vh] w-auto max-w-full mx-auto object-contain">
            </div>
        </div>
    </div>
</div>
@endsection
