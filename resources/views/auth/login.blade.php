<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Login - Dream Achievers Learning Center</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('image/logo.png') }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
    </style>
    <link href="{{ asset('css/portal.css') }}?v=3" rel="stylesheet">
</head>

<body class="portal-auth portal-signin antialiased">

    <main class="portal-auth-card portal-signin-panel" aria-labelledby="signin-title">
        <div class="portal-signin-brand">
            <span class="portal-signin-brand-shapes" aria-hidden="true"></span>
            <span class="portal-school-mark">
                <img src="{{ asset('image/logo.png') }}" alt="Dream Achievers Learning Center" width="500" height="500">
            </span>
        </div>

        <div class="portal-signin-content">
            <header class="portal-signin-heading">
                <h1 id="signin-title" class="portal-auth-title">Sign in</h1>
                <p>Enter your school username and password.</p>
            </header>
            <form method="POST" action="{{ route('login') }}">
                @csrf

                @if (session('status'))
                <div x-data="{ 
                            show: true, 
                            duration: 4500, 
                            remaining: 4500, 
                            progress: 100, 
                            paused: false, 
                            interval: null,
                            init() {
                                const step = 25;
                                this.interval = setInterval(() => {
                                    if (!this.paused) {
                                        this.remaining -= step;
                                        this.progress = Math.max(0, (this.remaining / this.duration) * 100);
                                        if (this.remaining <= 0) {
                                            if (this.interval) clearInterval(this.interval);
                                            this.show = false;
                                        }
                                    }
                                }, step);
                            }
                        }"
                    x-show="show"
                    x-cloak
                    @mouseenter="paused = true"
                    @mouseleave="paused = false"
                    x-transition:leave="transition-opacity ease-in-out duration-150"
                    x-transition:leave-start="opacity-100 max-h-32 mb-4 py-2.5"
                    x-transition:leave-end="opacity-0 max-h-0 mb-0 py-0 overflow-hidden border-transparent"
                    role="status"
                    class="relative overflow-hidden bg-emerald-50 border border-emerald-200 text-emerald-700 text-[12px] py-2.5 px-3 rounded-lg mb-4 font-bold flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 text-sm shrink-0"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                    <button type="button" aria-label="Dismiss notification" @click="if (interval) clearInterval(interval); show = false" class="text-emerald-500 hover:text-emerald-700 p-0.5 cursor-pointer shrink-0">
                        <i class="fa fa-times text-xs"></i>
                    </button>
                    <div class="absolute bottom-0 left-0 right-0 h-0.5 bg-emerald-200 overflow-hidden">
                        <div class="h-full bg-emerald-500 transition-colors duration-75 ease-linear" :style="'width: ' + progress + '%'"></div>
                    </div>
                </div>
                @endif

                @if ($errors->any())
                <div x-data="{ 
                            show: true, 
                            duration: 6000, 
                            remaining: 6000, 
                            progress: 100, 
                            paused: false, 
                            interval: null,
                            init() {
                                const step = 25;
                                this.interval = setInterval(() => {
                                    if (!this.paused) {
                                        this.remaining -= step;
                                        this.progress = Math.max(0, (this.remaining / this.duration) * 100);
                                        if (this.remaining <= 0) {
                                            if (this.interval) clearInterval(this.interval);
                                            this.show = false;
                                        }
                                    }
                                }, step);
                            }
                        }"
                    x-show="show"
                    x-cloak
                    @mouseenter="paused = true"
                    @mouseleave="paused = false"
                    x-transition:leave="transition-opacity ease-in-out duration-150"
                    x-transition:leave-start="opacity-100 max-h-32 mb-4 py-2.5"
                    x-transition:leave-end="opacity-0 max-h-0 mb-0 py-0 overflow-hidden border-transparent"
                    role="alert"
                    class="relative overflow-hidden bg-rose-50 border border-rose-200 text-rose-600 text-[12px] py-2.5 px-3 rounded-lg mb-4 font-bold flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5 text-sm shrink-0"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                    <button type="button" aria-label="Dismiss error" @click="if (interval) clearInterval(interval); show = false" class="text-rose-400 hover:text-rose-600 p-0.5 cursor-pointer shrink-0">
                        <i class="fa fa-times text-xs"></i>
                    </button>
                    <div class="absolute bottom-0 left-0 right-0 h-0.5 bg-rose-200 overflow-hidden">
                        <div class="h-full bg-rose-500 transition-colors duration-75 ease-linear" :style="'width: ' + progress + '%'"></div>
                    </div>
                </div>
                @endif

                <div class="portal-signin-field">
                    <label for="username" class="portal-auth-field-label">Username</label>
                    <div class="portal-signin-input-wrap">
                        <i class="fa-solid fa-user portal-signin-field-icon" aria-hidden="true"></i>
                        <input type="text" name="username" id="username" autocomplete="username"
                               autocapitalize="none" spellcheck="false" required autofocus class="portal-signin-input">
                    </div>
                </div>

                <div class="portal-signin-field" x-data="{ showPassword: false }">
                    <label for="password" class="portal-auth-field-label">Password</label>
                    <div class="portal-signin-input-wrap portal-signin-password">
                        <i class="fa-solid fa-lock portal-signin-field-icon" aria-hidden="true"></i>
                        <input type="password" :type="showPassword ? 'text' : 'password'" name="password" id="password"
                               autocomplete="current-password" autocapitalize="none" spellcheck="false" required
                               class="portal-signin-input">
                        <button type="button"
                            @click="showPassword = !showPassword"
                            class="portal-signin-visibility"
                            aria-controls="password"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            :title="showPassword ? 'Hide password' : 'Show password'">
                            <i class="fa-solid" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                            <span x-text="showPassword ? 'Hide' : 'Show'" aria-hidden="true">Show</span>
                        </button>
                    </div>
                    @if (Route::has('password.request'))
                        <div class="flex justify-end">
                            <a href="{{ route('password.request') }}" class="portal-signin-link portal-signin-recovery">Forgot password?</a>
                        </div>
                    @endif
                </div>

                <button type="submit" class="portal-primary portal-signin-submit">
                    <i class="fa fa-sign-in-alt" aria-hidden="true"></i> Sign in
                </button>
            </form>

            <footer class="portal-signin-footer">
                <p>By signing in, you agree to our
                    <a href="{{ route('legal.terms') }}" onclick="return openTermsModal(event)" class="portal-signin-link">Terms and Conditions</a>
                    and
                    <a href="{{ route('legal.privacy') }}" onclick="return openPrivacyModal(event)" class="portal-signin-link">Privacy Policy</a> <span class="whitespace-nowrap">(RA 10173).</span>
                </p>
            </footer>
        </div>
    </main>

    @include('components.terms-modal')
    @include('components.privacy-modal')
    @include('components.toast-notification')
    @include('components.dynamic-validation')

</body>

</html>
