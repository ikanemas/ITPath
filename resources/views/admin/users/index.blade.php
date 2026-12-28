@extends('layouts.admin')
@section('title', 'Users')
@section('content')
    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <div class="min-w-56 flex-1"><x-admin-field name="search" label="Search by name or email" :value="$search" type="search" maxlength="100" /></div>
        <button class="dashboard-button" type="submit">Search</button>
        @if ($search !== '') <a href="{{ route('admin.users.index') }}" class="dashboard-link py-3">Clear</a> @endif
    </form>
    <section class="dashboard-panel overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th scope="col">User</th><th scope="col">Role</th><th scope="col">Assessments</th><th scope="col">Manage</th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td class="font-medium">{{ $user->name }}<span class="block text-xs font-normal text-slate-500">{{ $user->email }}</span></td>
                        <td><span class="fit-badge">{{ $user->is_admin ? 'Administrator' : 'User' }}</span></td>
                        <td>
                            @if ($user->is_admin)
                                -
                            @else
                                <a href="{{ route('admin.assessments.index', ['search' => $user->email]) }}" class="dashboard-link" aria-label="View assessments for {{ $user->name }}">{{ $user->attempts_count }}</a>
                            @endif
                        </td>
                        <td><a href="{{ route('admin.users.edit', $user) }}" class="dashboard-link" aria-label="Edit {{ $user->name }}">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-slate-500">No users match your search.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    {{ $users->links() }}
@endsection
