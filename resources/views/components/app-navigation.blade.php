<nav class="app-navigation" aria-label="Main navigation">
    @foreach (['dashboard' => 'Dashboard', 'history' => 'Assessment history', 'information' => 'More Information', 'chatbot' => 'Chatbot'] as $routeName => $label)
        <a href="{{ route($routeName) }}" @if (request()->routeIs($routeName)) aria-current="page" @endif>
            <span class="app-nav-dot" aria-hidden="true"></span>{{ $label }}
        </a>
    @endforeach
    @can('access-admin')
        <a class="app-admin-link" href="{{ route('admin.dashboard') }}">Admin dashboard <span aria-hidden="true">↗</span></a>
    @endcan
</nav>
