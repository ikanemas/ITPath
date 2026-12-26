@props(['title' => null])

@php
    $isAuthPage = request()->routeIs('login', 'register');
    $pageTitles = [
        'login' => 'Welcome back',
        'register' => 'Create your account',
        'dashboard' => 'Dashboard',
        'history' => 'Assessment history',
        'information' => 'Career information',
        'chatbot' => 'Your career assistant',
        'assessment.take' => 'RIASEC assessment',
        'assessment.result' => 'Your results',
    ];
    $pageTitle = $pageTitles[request()->route()?->getName()] ?? $title ?? 'Your workspace';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#111D5E">
        <title>{{ $pageTitle }} · ITPath</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body @class([
        'itpath-app',
        'app-auth' => $isAuthPage,
        'app-page-assessment' => request()->routeIs('assessment.take'),
        'app-page-results' => request()->routeIs('assessment.result'),
        'app-page-history' => request()->routeIs('history'),
        'app-page-information' => request()->routeIs('information'),
        'app-page-chat' => request()->routeIs('chatbot'),
    ])>
        <a class="app-skip-link" href="#app-content">Skip to content</a>

        @if ($isAuthPage)
            <div class="auth-layout">
                <aside class="auth-story">
                    <x-app-brand :light="true" />
                    <div class="auth-story-copy">
                        <p class="app-eyebrow">YOUR FUTURE, CONNECTED</p>
                        <h2>A world of<br>possibilities.<br><em>A path that's yours.</em></h2>
                        <p>Connect your interests to a future in tech.<br>It all starts with getting to know you.</p>
                    </div>
                    <div class="auth-earth" aria-hidden="true">
                        <span></span>
                        <img src="{{ asset('earth-natural.png') }}" alt="" width="1254" height="1254">
                    </div>
                    <a class="auth-back-link" href="{{ url('/') }}">Back to the welcome page <span aria-hidden="true">↗</span></a>
                </aside>
                <main id="app-content" class="auth-content">
                    <div class="auth-content-inner">
                        <p class="app-eyebrow">{{ request()->routeIs('login') ? 'GOOD TO SEE YOU AGAIN' : 'YOUR NEXT CHAPTER STARTS HERE' }}</p>
                        {{ $slot }}
                    </div>
                    <p class="auth-footnote">Discover yourself. Find your direction.</p>
                </main>
            </div>
        @else
            <header class="app-header">
                <div class="app-header-inner">
                    <div class="app-header-brand">
                        <x-app-brand :href="route('dashboard')" :light="true" />
                        <span class="app-header-caption">Your career workspace</span>
                    </div>
                    @auth
                        <div class="app-account">
                            <span class="app-account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="app-account-name">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="app-sign-out">Sign out <span aria-hidden="true">↗</span></button>
                            </form>
                        </div>
                    @endauth
                </div>
                <div class="app-navigation-wrap"><x-app-navigation /></div>
            </header>

            <main id="app-content" class="app-main">
                <div class="app-content-topline"><p class="app-eyebrow">YOUR PATH <span aria-hidden="true">/</span> {{ $pageTitle }}</p><span class="app-connected-mark" aria-hidden="true"><i></i>ITPath</span></div>
                <div class="app-content">{{ $slot }}</div>
            </main>

            <footer class="app-footer">
                <span>ITPath<span class="app-brand-dot">.</span> <span class="app-footer-message">A little clarity. A new direction.</span></span>
                <a href="{{ url('/') }}">Back to welcome <span aria-hidden="true">↗</span></a>
            </footer>
        @endif

        @livewireScripts
    </body>
</html>
