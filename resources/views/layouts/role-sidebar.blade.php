@php
    $isAdmin = $user->role === 'admin';
    $isTeacher = $user->role === 'teacher';
    $brandTag = $isDashboard ? 'div' : 'a';
    $links = match ($user->role) {
        'admin' => [
            ['admin.dashboard', 'admin.dashboard', 'Dashboard', 'table-cells-large', 'blue'],
            ['admin.students.index', 'admin.students.*', 'Student Profiles', 'user-group', 'blue'],
            ['admin.report-approval.index', 'admin.report-approval.*', 'Report Approvals', 'file-circle-check', 'amber'],
            ['admin.accounts.index', 'admin.accounts.*', 'User Management', 'user-shield', 'violet'],
            ['admin.quarters.index', 'admin.quarters.*', 'Calendar & Terms', 'calendar-days', 'amber'],
            ['admin.announcements.index', 'admin.announcements.*', 'Announcements', 'bullhorn', 'rose'],
            ['admin.archive.index', 'admin.archive.*', 'Year-End Archive', 'box-archive', 'slate'],
        ],
        'teacher' => [
            ['teacher.dashboard', 'teacher.dashboard', 'Dashboard', 'table-cells-large', 'blue'],
            ['teacher.students.index', 'teacher.students.*', 'My Students', 'user-group', 'blue'],
            ['teacher.iep-goals.index', 'teacher.iep-goals.*', 'IEP Goals', 'bullseye', 'violet'],
            ['teacher.daily-logs.index', 'teacher.daily-logs.*', 'Daily Logging', 'pen', 'green'],
            ['teacher.reports.index', 'teacher.reports.*', 'Reports', 'file-lines', 'blue'],
            ['teacher.announcements', 'teacher.announcements*', 'Announcements', 'bullhorn', 'rose'],
        ],
        'guardian' => [
            ['guardian.dashboard', 'guardian.dashboard', 'Dashboard', 'table-cells-large', 'blue'],
            ['guardian.goals', 'guardian.goals*', 'Learning Goals', 'bullseye', 'violet'],
            ['guardian.reports', 'guardian.reports*', 'School Reports', 'file-lines', 'blue'],
            ['guardian.recommendations', 'guardian.recommendations', 'Daily Activity', 'id-badge', 'green'],
            ['guardian.announcements.index', 'guardian.announcements.*', 'Announcements', 'bullhorn', 'rose'],
        ],
    };
    $adminLinks = $isTeacher ? array_filter([
        'can_approve_reports' => ['admin.report-approval.index', 'admin.report-approval.*', 'Approvals', 'file-circle-check', 'amber'],
        'can_manage_credentials' => ['admin.accounts.index', 'admin.accounts.*', 'User Accounts', 'user-plus', 'blue'],
        'can_create_profiles' => ['admin.students.index', 'admin.students.*', 'Student Profiles', 'address-card', 'blue'],
        'can_manage_calendar' => ['admin.quarters.index', 'admin.quarters.*', 'Calendar', 'calendar-days', 'amber'],
        'can_archive_students' => ['admin.archive.index', 'admin.archive.*', 'Archive', 'box-archive', 'slate'],
        'can_manage_announcements' => ['admin.announcements.index', 'admin.announcements.*', 'Manage Announcements', 'bullhorn', 'rose'],
    ], fn ($permission) => $user->{$permission}, ARRAY_FILTER_USE_KEY) : [];
    $auditLinks = $isAdmin ? [
        ['admin.data-retention.index', 'admin.data-retention.*', 'Data Retention', 'clock-rotate-left', 'rose'],
        ['admin.audit-logs.index', 'admin.audit-logs.*', 'Audit Logs', 'shield-halved', 'slate'],
    ] : [];
    $dashboardBadges = $isDashboard ? match ($user->role) {
        'teacher' => [
            'teacher.iep-goals.index' => [$unreadIepCommentsCount ?? 0, 'unread reply'],
            'teacher.daily-logs.index' => [$unreadDailyLogCommentsCount ?? 0, 'unread reply'],
            'teacher.announcements' => [$newAnnouncementsCount ?? 0, 'new announcement'],
        ],
        'guardian' => [
            'guardian.goals' => [$unreadIepCommentsCount ?? 0, 'unread reply'],
            'guardian.announcements.index' => [$newAnnouncementsCount ?? 0, 'new announcement'],
        ],
        default => [],
    } : [];
    $initialPending = null;
    if ($isAdmin && request()->routeIs('admin.dashboard')) {
        $initialPending = $pendingReports;
    } elseif ($isAdmin && request()->routeIs('admin.report-approval.index') && !request()->filled('search') && !request()->filled('type')) {
        $initialPending = $pendingReports->total();
    }
@endphp

<div x-show="roleSidebarOpen" x-cloak
     @click="closeRoleSidebar()" class="portal-drawer-backdrop fixed inset-0 z-50 lg:hidden"></div>

<aside id="role-navigation" class="portal-sidebar portal-role-sidebar" x-show="roleSidebarOpen" x-cloak
       x-transition:enter="portal-drawer-transition" x-transition:enter-start="portal-drawer-offscreen" x-transition:enter-end="portal-drawer-onscreen"
       x-transition:leave="portal-drawer-transition" x-transition:leave-start="portal-drawer-onscreen" x-transition:leave-end="portal-drawer-offscreen"
       @keydown.escape.window="if (roleSidebarOpen) closeRoleSidebar()">
    <div class="portal-role-brand">
        <{{ $brandTag }} class="portal-brand-link" @unless($isDashboard) href="{{ route($user->role . '.dashboard') }}" @endunless>
            <span class="portal-monogram" aria-hidden="true">DA</span>
            <span>Dream Achievers<small>Learning Center</small></span>
        </{{ $brandTag }}>
        <button type="button" x-ref="roleMenuClose" @click="closeRoleSidebar()"
                aria-label="Close navigation" class="portal-icon-button portal-role-toggle">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    <nav class="portal-role-nav custom-scrollbar" aria-label="Main menu"
         @if($isAdmin)
             x-data="{
                 pending: null,
                 async loadPending() {
                     if ($el.dataset.initialPending !== undefined) {
                         this.pending = Number($el.dataset.initialPending);
                         return;
                     }
                     try {
                         const response = await fetch($el.dataset.approvalUrl);
                         if (!response.ok) return;
                         const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                         const counter = page.querySelector('[data-pending-approvals]');
                         if (counter) this.pending = Number(counter.dataset.pendingApprovals);
                     } catch {
                         this.pending = null;
                     }
                 }
             }"
             @if($initialPending !== null) data-initial-pending="{{ $initialPending }}" @endif
             data-approval-url="{{ route('admin.report-approval.index') }}" x-init="loadPending()"
         @endif>
        <p class="portal-role-nav-title">Menu</p>
        @foreach(['Menu' => $links, 'Admin' => $adminLinks, 'Audit & Compliance' => $auditLinks] as $group => $items)
            @if(!$loop->first && $items)
                <p class="portal-label portal-role-nav-label">{{ $group }}</p>
            @endif
            @foreach($items as [$route, $pattern, $label, $icon, $tone])
                @php
                    [$count, $countLabel] = $dashboardBadges[$route] ?? [0, ''];
                    $parameters = $isDashboard && $route === 'guardian.announcements.index' ? ['date' => 'all'] : [];
                    $isCurrentPage = request()->routeIs($pattern);
                    $linkTag = $isDashboard && $isCurrentPage ? 'span' : 'a';
                @endphp
                <{{ $linkTag }} class="portal-sidebar-link" data-tone="{{ $tone }}"
                   @if($linkTag === 'a') href="{{ route($route, $parameters) }}" @endif
                   @if($isCurrentPage) aria-current="page" @endif>
                    <i class="portal-sidebar-icon fa-solid fa-{{ $icon }}" aria-hidden="true"></i>
                    <span>{{ $label }}</span>
                    @if($isAdmin && $route === 'admin.report-approval.index')
                        <span x-show="pending > 0" x-text="pending" x-cloak
                              :aria-label="pending + ' pending reports'" class="portal-count ml-auto"></span>
                    @elseif($isDashboard && $route === 'guardian.goals')
                        <span class="portal-count ml-auto" data-student-summary="replies-count" aria-hidden="true"
                              @if(!$count) hidden @endif>{{ $count }}</span>
                        <span class="sr-only" data-student-summary="replies-label">{{ $count ? $count.' '.Str::plural($countLabel, $count) : '' }}</span>
                    @elseif($count > 0)
                        <span class="portal-count ml-auto" aria-hidden="true">{{ $count }}</span>
                        <span class="sr-only">{{ $count }} {{ Str::plural($countLabel, $count) }}</span>
                    @endif
                </{{ $linkTag }}>
            @endforeach
        @endforeach
    </nav>

    <div class="portal-role-footer">
        <a href="{{ route('profile.index') }}" class="portal-sidebar-link" data-tone="slate"
           @if(request()->routeIs('profile.*')) aria-current="page" @endif>
            <i class="portal-sidebar-icon fa-solid fa-gear" aria-hidden="true"></i>
            <span>Settings</span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="portal-sidebar-link w-full" data-tone="slate">
                <i class="portal-sidebar-icon fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                <span>Log out</span>
            </button>
        </form>
    </div>
</aside>
