@extends('layouts.admin')
@section('title', 'Edit user')
@section('description', 'Update account details and access to administration.')
@section('content')
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="dashboard-panel max-w-2xl space-y-5">
        @csrf
        @method('PUT')
        <x-admin-field name="name" label="Name" :value="$user->name" required maxlength="255" autocomplete="name" />
        <x-admin-field name="email" label="Email address" :value="$user->email" type="email" required maxlength="255" autocomplete="email" />
        <div>
            <label for="is_admin" class="admin-label">Account role</label>
            <select name="is_admin" id="is_admin" class="admin-input" required>
                <option value="0" @selected((string) old('is_admin', (int) $user->is_admin) === '0')>User</option>
                <option value="1" @selected((string) old('is_admin', (int) $user->is_admin) === '1')>Administrator</option>
            </select>
            <p class="mt-2 text-sm text-slate-500">Administrators can manage users and all guidance content.</p>
            @if (auth()->user()->is($user))
                <p class="mt-1 text-sm text-slate-500">You must keep administrator access on your own account.</p>
            @endif
        </div>
        <div class="flex items-center gap-4 pt-2">
            <button type="submit" class="dashboard-button">Save user</button>
            <a href="{{ route('admin.users.index') }}" class="dashboard-link">Cancel</a>
        </div>
    </form>
@endsection
