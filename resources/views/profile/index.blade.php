@extends('layouts.app')

@section('title', 'Account')

@section('content')
    @php $user = Auth::user(); @endphp

    <section class="portal-panel mx-auto max-w-2xl p-5 sm:p-7" aria-labelledby="account-title">
        <h1 id="account-title" class="portal-page-title">Account</h1>
        <dl class="mt-5 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="portal-label">Name</dt>
                <dd class="break-words">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="portal-label">Role</dt>
                <dd>{{ ucfirst($user->role ?? 'User') }}</dd>
            </div>
            @if($user->username)
                <div>
                    <dt class="portal-label">Username</dt>
                    <dd class="break-words">{{ $user->username }}</dd>
                </div>
            @endif
            @if($user->email)
                <div>
                    <dt class="portal-label">Email</dt>
                    <dd class="break-words">{{ $user->email }}</dd>
                </div>
            @endif
        </dl>
        <div class="mt-6 flex flex-wrap gap-3 border-t border-slate-200 pt-4">
            <a href="{{ route('legal.terms') }}" class="portal-secondary inline-flex items-center px-4 py-2">Terms &amp; Conditions</a>
            <a href="{{ route('legal.privacy') }}" class="portal-secondary inline-flex items-center px-4 py-2">Privacy Policy</a>
        </div>
    </section>
@endsection
