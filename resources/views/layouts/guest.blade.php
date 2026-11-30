<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Favicon -->
        <link rel="icon" type="image/png" href="{{ asset('image/logo.png') }}">
        <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
            <link href="{{ asset('css/portal.css') }}" rel="stylesheet">
    </head>
    <body class="portal-auth font-sans antialiased">
        <main class="portal-auth-card">
            <div class="portal-auth-brand">
                <span class="portal-school-mark"><img src="{{ asset('image/logo.png') }}" alt=""></span>
                <span>Dream Achievers Learning Center</span>
            </div>
            {{ $slot }}
        </main>
        @include('components.toast-notification')
        @include('components.dynamic-validation')
    </body>
</html>
