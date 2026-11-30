<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <title>@yield('title', 'System') - Dream Achievers Learning Center PH</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('image/logo.png') }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Nunito:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="{{ asset('css/portal.css') }}?v=7" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #ddd8ca; border-radius: 10px; }

        /* Mobile-first usability enhancements */
        html {
            -webkit-tap-highlight-color: transparent;
        }

        /* Prevent iOS Safari auto-zoom on input focus by enforcing 16px font-size on mobile */
        @media (max-width: 640px) {
            input[type="text"],
            input[type="email"],
            input[type="password"],
            input[type="number"],
            input[type="date"],
            input[type="search"],
            select,
            textarea {
                font-size: 16px !important;
            }
        }

    </style>
</head>

@php
    $portalUser = Auth::user();
    $hasRoleSidebar = in_array($portalUser?->role, ['admin', 'teacher', 'guardian'], true);
    $isDashboard = request()->routeIs('*.dashboard');
    $accountInitials = $portalUser ? Str::of($portalUser->name)->trim()->explode(' ')
        ->filter()->take(2)->map(fn ($part) => Str::substr($part, 0, 1))->implode('') : 'U';
    $accountInitials = Str::upper($accountInitials ?: 'U');
@endphp

<body class="portal-shell antialiased min-h-screen" data-role="{{ $portalUser?->role }}"
      @if($hasRoleSidebar) data-role-sidebar @endif
      x-data="{
          roleSidebarOpen: false,
          closeRoleSidebar() {
              this.roleSidebarOpen = false;
              this.$nextTick(() => this.$refs.roleMenuToggle.focus());
          }
      }"
      @resize.window="if (roleSidebarOpen && window.innerWidth >= 1024) roleSidebarOpen = false">

    @if(Auth::user()?->role === 'guardian')
        <a href="#guardian-main" class="guardian-skip-link" :inert="roleSidebarOpen">Skip to main content</a>
    @endif

    @if($hasRoleSidebar)
        @include('layouts.role-sidebar', ['user' => $portalUser])
    @endif

    <header class="portal-header sticky top-0 z-40" :inert="roleSidebarOpen">
        <div class="portal-header-brand">
            @if($hasRoleSidebar)
                <button type="button" x-ref="roleMenuToggle" @click="roleSidebarOpen = true; $nextTick(() => $refs.roleMenuClose.focus())"
                        :aria-expanded="roleSidebarOpen" aria-controls="role-navigation" aria-label="Open navigation" class="portal-icon-button portal-role-toggle">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
            @else
                <a href="{{ route('home') }}" class="portal-brand-link">
                    <span class="portal-school-mark"><img src="{{ asset('image/logo.png') }}" alt=""></span>
                    <span class="portal-brand-name">Dream Achievers Learning Center</span>
                </a>
            @endif
        </div>

        @if($hasRoleSidebar && $isDashboard)
            <div class="portal-dashboard-heading">
                <h1>@yield('title')</h1>
                <p>Dream Achievers Learning Center @yield('dashboard-subtitle')</p>
            </div>
        @else
        <nav aria-label="Breadcrumb" class="portal-breadcrumb">
            @if(!$isDashboard && Auth::check())
                <a href="{{ route(strtolower(Auth::user()->role) . '.dashboard') }}" id="back-to-dashboard-btn">
                    <i class="fa-solid fa-arrow-left mr-1" aria-hidden="true"></i> Back to Dashboard
                </a>
                <span aria-hidden="true">/</span>
            @endif
            <span class="portal-module-name truncate" aria-current="page">@yield('title', 'System Module')</span>
        </nav>
        @endif

        @yield('header-search')

        <div class="portal-header-tools">
            <!-- Notifications Menu (Real-Time Poller) -->
            <div x-data="{ 
                    notifOpen: false, 
                    unreadCount: 0, 
                    notifications: [],
                    fetchNotifs() {
                        fetch('{{ route('notifications.fetch') }}')
                            .then(res => res.json())
                            .then(data => {
                                this.unreadCount = data.count;
                                this.notifications = data.items;
                            });
                    },
                    markAllRead() {
                        if(this.unreadCount > 0) {
                            this.unreadCount = 0;
                            this.notifications.forEach(n => n.is_read = true);
                            fetch('{{ route('notifications.markAllRead') }}', {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                            });
                        }
                    }
                }" 
                x-init="fetchNotifs(); setInterval(() => fetchNotifs(), 15000);"
                @keydown.escape="if (notifOpen) { notifOpen = false; $refs.notificationToggle.focus(); }"
                @click.outside="notifOpen = false"
                class="relative">
                
                <!-- Bell Button -->
                <button type="button" x-ref="notificationToggle" :aria-label="unreadCount ? 'Notifications, ' + unreadCount + ' unread' : 'Notifications'" :aria-expanded="notifOpen" @click="notifOpen = !notifOpen; if(notifOpen) { markAllRead(); }" class="portal-icon-button relative">
                    <i class="fa-regular fa-bell" aria-hidden="true"></i>
                    
                    <!-- Dynamic Red Dot Indicator -->
                    <span x-show="unreadCount > 0" x-text="unreadCount" x-cloak class="portal-count portal-notification-count"></span>
                </button>

                <!-- Dropdown (Mobile-Optimized Width & Viewport-Centered on Mobile) -->
                <div x-show="notifOpen" x-cloak class="portal-menu portal-notifications fixed sm:absolute top-[var(--portal-header-height)] sm:top-auto sm:mt-2 sm:right-0 sm:w-80 z-50">
                    <div class="bg-[#F8F9FD] px-4 py-3 border-b border-[#E8E5DC] flex justify-between items-center">
                        <span class="font-extrabold text-[13px] tracking-widest uppercase text-[#1E2657]">Notifications</span>
                    </div>
                    
                    <!-- Empty State -->
                    <div x-show="notifications.length === 0" class="px-4 py-8 text-center text-[#9CA0AF]">
                        <i class="fa-regular fa-bell-slash text-2xl mb-2 block text-[#E8E5DC]"></i>
                        <p class="portal-notification-empty text-[12px] font-bold m-0">No notifications.</p>
                    </div>

                    <!-- List State -->
                    <div x-show="notifications.length > 0" class="max-h-[300px] overflow-y-auto custom-scrollbar flex flex-col bg-white">
                        <template x-for="notif in notifications" :key="notif.id">
                            <!-- UPDATED HREF TO HIT THE MARK-AS-READ ROUTE -->
                            <a :href="'/notifications/' + notif.id + '/read'" class="portal-notification-row px-4 py-3.5 border-b border-black/5 hover:bg-[#F0F3FA] transition flex flex-col gap-1 decoration-transparent"
                               :class="notif.is_read ? 'bg-white' : 'bg-blue-50/50'">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="portal-notification-message text-[13px] font-extrabold leading-tight" :class="notif.is_read ? 'text-[#6B7086]' : 'text-[#1E2657]'" x-text="notif.message"></span>
                                    <span x-show="!notif.is_read" class="w-2 h-2 rounded-full bg-[#3B82F6] shrink-0 mt-1"></span>
                                </div>
                                <span class="portal-notification-time text-[10px] text-[#9CA0AF] font-bold uppercase tracking-wider" x-text="notif.time"></span>
                            </a>
                        </template>
                    </div>
                    @if(Auth::user()?->role === 'guardian')
                        <a href="{{ route('guardian.notifications') }}" class="guardian-text-control guardian-control px-4 w-full border-t border-slate-200">
                            View all notifications
                        </a>
                    @endif
                </div>
            </div>

            <!-- Profile Menu -->
            <div x-data="{ profileOpen: false }" class="relative"
                 @keydown.escape="if (profileOpen) { profileOpen = false; $refs.accountToggle.focus(); }"
                 @click.outside="profileOpen = false">
                <button type="button" x-ref="accountToggle" aria-label="Account menu" :aria-expanded="profileOpen" @click="profileOpen = !profileOpen" class="portal-icon-button portal-avatar">
                    @if($hasRoleSidebar)
                        <span class="portal-account-name"><strong>{{ $portalUser->name }}</strong><small>{{ ucfirst($portalUser->role) }}</small></span>
                        <span class="portal-initials" aria-hidden="true">{{ $accountInitials }}</span>
                    @else
                        {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                    @endif
                </button>
                <div x-show="profileOpen" x-cloak class="portal-menu absolute right-0 mt-2 w-56 py-1 z-50">
                    <div class="px-4 py-3 border-b border-[#E8E5DC] bg-[#F8F9FD]">
                        <span class="block text-sm font-extrabold text-[#1E2657]">{{ Auth::user()->name ?? 'Guest User' }}</span>
                        <span class="block text-[10px] font-bold text-slate-600 uppercase tracking-wide mt-0.5">{{ Auth::user()->role ?? 'Role' }} Account</span>
                    </div>
                    <div class="py-1 border-b border-slate-100">
                        @if($hasRoleSidebar && !$isDashboard)
                            <a href="{{ route('profile.index') }}" class="flex items-center gap-2 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                <i class="fa-regular fa-user w-4 text-center" aria-hidden="true"></i> Account settings
                            </a>
                        @endif
                        <a href="{{ route('legal.terms') }}" @click="profileOpen = false" onclick="return openTermsModal(event)" class="w-full flex items-center gap-2 px-4 py-2 text-[12px] font-bold text-[#4B5563] hover:text-[#4F6AF5] hover:bg-slate-50 transition text-left decoration-transparent cursor-pointer">
                            <i class="fa fa-file-contract w-4 text-center text-[#9CA3AF]"></i> Terms & Conditions
                        </a>
                        <a href="{{ route('legal.privacy') }}" @click="profileOpen = false" onclick="return openPrivacyModal(event)" class="w-full flex items-center gap-2 px-4 py-2 text-[12px] font-bold text-[#4B5563] hover:text-[#4F6AF5] hover:bg-slate-50 transition text-left decoration-transparent cursor-pointer">
                            <i class="fa fa-shield-halved w-4 text-center text-[#9CA3AF]"></i> Privacy Policy
                        </a>
                    </div>
                    @if(!$hasRoleSidebar || !$isDashboard)
                        <form method="POST" action="{{ route('logout') }}" class="m-0 pt-1">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2 px-4 py-2.5 text-[13px] font-bold text-rose-600 hover:bg-rose-50 transition text-left cursor-pointer">
                                <i class="fa fa-sign-out-alt w-4 text-center"></i> Log Out
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </header>



    <!-- ========================================== -->
    <!-- 2. MAIN PAGE WRAPPER                       -->
    <!-- ========================================== -->
    <div class="portal-workspace" :inert="roleSidebarOpen">
    <main class="portal-main" @if(Auth::user()?->role === 'guardian') id="guardian-main" tabindex="-1" @endif>
        <!-- Dynamic Action Alert Notifications (Auto-dismissing) -->
        <div class="w-full max-w-[1200px] mx-auto">
            @include('components.action-alert')
        </div>

        <!-- ========================================== -->
        <!-- YIELD CONTENT: Injects your specific files -->
        <!-- ========================================== -->
        <div id="injected-dashboard-content" class="portal-content w-full">
            @yield('content')
        </div>

    </main>
    </div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.addEventListener('click', function(e) {
                const backBtn = e.target.closest('#back-to-dashboard-btn, a[href*="dashboard"]');
                if (backBtn && window.hasUnsavedAiChanges) {
                    if (!confirm("You have unsaved changes. Are you sure you want to leave?")) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                }
            }, true);
        });

        function handleFileInputChange(inputEl, previewContainerId, fileNameId, maxMb = 5) {
            if (inputEl && inputEl.files && inputEl.files[0]) {
                const file = inputEl.files[0];
                if (file.size > maxMb * 1024 * 1024) {
                    const msg = `"${file.name}" (${(file.size / 1024 / 1024).toFixed(1)}MB) exceeds the maximum allowed size of ${maxMb}MB.`;
                    if (typeof window.showToast === 'function') {
                        window.showToast(msg, 'error');
                    } else {
                        alert(msg);
                    }
                    inputEl.value = '';
                    const containerEl = document.getElementById(previewContainerId);
                    if (containerEl) containerEl.classList.add('hidden');
                    return;
                }
                const fileNameEl = document.getElementById(fileNameId);
                const containerEl = document.getElementById(previewContainerId);
                if (fileNameEl) fileNameEl.textContent = file.name;
                if (containerEl) containerEl.classList.remove('hidden');
            }
        }

        function clearSelectedFile(inputId, previewContainerId) {
            const inputEl = document.getElementById(inputId);
            if (inputEl) {
                inputEl.value = '';
            }
            const containerEl = document.getElementById(previewContainerId);
            if (containerEl) {
                containerEl.classList.add('hidden');
            }
        }

        function handleMultiFileInputChange(inputEl, previewContainerId, maxMbPerFile = 5) {
            const containerEl = document.getElementById(previewContainerId);
            if (!containerEl) return;
            containerEl.innerHTML = '';
            if (!inputEl || !inputEl.files || inputEl.files.length === 0) {
                containerEl.classList.add('hidden');
                return;
            }

            const maxBytes = maxMbPerFile * 1024 * 1024;
            const oversized = Array.from(inputEl.files).filter(f => f.size > maxBytes);
            if (oversized.length > 0) {
                const names = oversized.map(f => `"${f.name}" (${(f.size / 1024 / 1024).toFixed(1)}MB)`).join(', ');
                const msg = `File size limit is ${maxMbPerFile}MB per file. The following file(s) are too large: ${names}`;
                if (typeof window.showToast === 'function') {
                    window.showToast(msg, 'error');
                } else {
                    alert(msg);
                }
                inputEl.value = '';
                containerEl.classList.add('hidden');
                return;
            }

            containerEl.classList.remove('hidden');

            const wrapper = document.createElement('div');
            wrapper.className = 'p-2.5 bg-blue-50/80 border border-blue-200 rounded-xl space-y-1.5 shadow-sm';

            const header = document.createElement('div');
            header.className = 'flex items-center justify-between text-[11px] font-extrabold text-[#3B82F6] pb-1 border-b border-blue-200/60';
            header.innerHTML = `<span><i class="fa fa-paperclip mr-1"></i> ${inputEl.files.length} file(s) selected</span>`;

            const clearBtn = document.createElement('button');
            clearBtn.type = 'button';
            clearBtn.className = 'text-rose-600 hover:text-rose-800 text-[10px] font-bold cursor-pointer';
            clearBtn.innerHTML = '<i class="fa fa-times mr-0.5"></i> Clear all';
            clearBtn.onclick = function() {
                inputEl.value = '';
                containerEl.innerHTML = '';
                containerEl.classList.add('hidden');
            };
            header.appendChild(clearBtn);
            wrapper.appendChild(header);

            const list = document.createElement('div');
            list.className = 'space-y-1 max-h-36 overflow-y-auto pr-1';
            Array.from(inputEl.files).forEach(file => {
                const item = document.createElement('div');
                item.className = 'flex items-center justify-between text-[11px] font-semibold text-[#1E2657] bg-white px-2 py-1 rounded-lg border border-blue-100';
                const sizeStr = (file.size / 1024 / 1024).toFixed(2) + ' MB';
                item.innerHTML = `<span class="truncate max-w-[240px]"><i class="fa fa-file text-[#3B82F6] mr-1.5"></i>${file.name}</span><span class="text-[10px] text-[#9CA0AF] font-bold">${sizeStr}</span>`;
                list.appendChild(item);
            });
            wrapper.appendChild(list);
            containerEl.appendChild(wrapper);
        }
    </script>

    @include('components.terms-modal')
    @include('components.privacy-modal')
    @include('components.confirm-modal')
    @include('components.toast-notification')
    @include('components.dynamic-validation')

@stack('scripts')
</body>
</html>
