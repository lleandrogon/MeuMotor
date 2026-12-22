<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
        <link rel="stylesheet" href="{{ asset('css/components/auth.css') }}">
        <link rel="stylesheet" href="{{ asset('css/components/dark-mode.css') }}?v={{ filemtime(public_path('css/components/dark-mode.css')) }}">
    </head>
    <body class="auth-page">
        <main class="auth-layout">
            <div class="auth-container auth-container--wide">
                <a href="{{ route('home') }}" class="auth-brand" wire:navigate>
                    <span class="auth-logo-frame">
                        <x-app-logo-icon class="size-24 fill-current text-black dark:text-white" />
                    </span>

                    <span class="sr-only">{{ config('app.name', 'Laravel') }}</span>
                </a>

                <div class="auth-content">
                    {{ $slot }}
                </div>
            </div>
        </main>
        @fluxScripts
    </body>
</html>
