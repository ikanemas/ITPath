<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111D5E">
    <title>@yield('title', 'Overview') · ITPath Admin</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="itpath-app itpath-admin">
    <a href="#admin-content" class="app-skip-link">Skip to content</a>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <x-app-brand :href="route('admin.dashboard')" :light="true" />
            <span class="admin-workspace-label">ADMIN WORKSPACE</span>
            <nav class="admin-navigation" aria-label="Admin pages">
                @foreach (['dashboard' => 'Overview', 'users' => 'Users', 'assessments' => 'Assessments', 'careers' => 'Careers', 'questions' => 'Questions', 'information' => 'Information'] as $page => $label)
                    @php
                        $routeName = $page === 'dashboard' ? 'admin.dashboard' : 'admin.'.$page.'.index';
                        $isCurrent = $page === 'dashboard' ? request()->routeIs('admin.dashboard') : request()->routeIs('admin.'.$page.'.*');
                    @endphp
                    <a href="{{ route($routeName) }}" @if ($isCurrent) aria-current="page" @endif>
                        <span class="admin-nav-index" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $label }}
                        <span class="admin-nav-arrow" aria-hidden="true">↗</span>
                    </a>
                @endforeach
            </nav>
            <a href="{{ route('dashboard') }}" class="admin-return-link">User dashboard <span aria-hidden="true">↗</span></a>
        </aside>

        <div class="admin-workspace">
            <header class="admin-topbar">
                <p>ITPath <span aria-hidden="true">/</span> Administration</p>
                <div class="app-account">
                    <span class="app-account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="app-account-name">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="app-sign-out">Sign out <span aria-hidden="true">↗</span></button>
                    </form>
                </div>
            </header>
            <main id="admin-content" class="admin-content">
                <header class="app-page-heading">
                    <p class="app-eyebrow">ITPATH ADMINISTRATION</p>
                    <h1>@yield('title', 'Overview')</h1>
                    <p>@yield('description')</p>
                </header>
                @if (session('status'))
                    <div role="status" class="app-alert app-alert-success">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="app-alert app-alert-error">
                        <p class="font-semibold">Please check the following:</p>
                        <ul class="mt-2 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
