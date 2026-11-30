<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms and Conditions - Dream Achievers Learning Center PH</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('image/logo.png') }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
        }
    </style>
    <link href="{{ asset('css/portal.css') }}" rel="stylesheet">
</head>
<body class="portal-shell min-h-screen">

    <!-- Simple Top Bar -->
    <header class="no-print border-t-2 border-t-[var(--portal-accent)] border-b border-slate-200 bg-white sticky top-0 z-30">
        <div class="max-w-4xl mx-auto px-3 sm:px-6 min-h-16 py-1.5 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="portal-school-mark"><img src="{{ asset('image/logo.png') }}" alt=""></span>
                <span class="font-extrabold text-sm text-gray-900">Dream Achievers Learning Center</span>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <button onclick="window.print()" class="document-action inline-flex items-center px-2.5 sm:px-3 text-xs font-semibold transition-colors">
                    <i class="fa fa-print mr-1"></i> Print
                </button>
                @if(Auth::check())
                    <a href="{{ route(strtolower(Auth::user()->role) . '.dashboard') }}" class="portal-secondary text-xs font-semibold px-2.5 py-2">
                        Back to Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="portal-secondary text-xs font-semibold px-2.5 py-2">
                        Login
                    </a>
                @endif
            </div>
        </div>
    </header>

    <!-- Main Plain White Document -->
    <main class="w-full max-w-4xl mx-auto mt-4 sm:mt-6 px-4 sm:px-8 py-6 bg-white border border-slate-200 rounded-lg">
        @include('legal.terms-content')
    </main>

</body>
</html>
