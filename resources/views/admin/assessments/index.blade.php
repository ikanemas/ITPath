@extends('layouts.admin')
@section('title', 'Assessments')
@section('description', 'Review assessment activity, saved scores, and career recommendations.')
@section('content')
    <form method="GET" action="{{ route('admin.assessments.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <div class="min-w-56 flex-1"><x-admin-field name="search" label="Search user name or email" :value="$search" type="search" maxlength="100" /></div>
        <div>
            <label for="status" class="admin-label">Status</label>
            <select name="status" id="status" class="admin-input">
                <option value="">All statuses</option>
                <option value="completed" @selected($status === 'completed')>Completed</option>
                <option value="in_progress" @selected($status === 'in_progress')>In progress</option>
            </select>
        </div>
        <button type="submit" class="dashboard-button">Filter</button>
        @if ($search !== '' || $status !== '') <a href="{{ route('admin.assessments.index') }}" class="dashboard-link py-3">Clear</a> @endif
    </form>
    <section class="dashboard-panel overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th scope="col">User</th><th scope="col">Status</th><th scope="col">Started (MYT)</th><th scope="col">Interest code</th><th scope="col">Details</th></tr></thead>
            <tbody>
                @forelse ($attempts as $attempt)
                    <tr>
                        <td class="font-medium">{{ $attempt->user->name }}<span class="block text-xs font-normal text-slate-500">{{ $attempt->user->email }}</span></td>
                        <td><span class="fit-badge">{{ $attempt->status === 'completed' ? 'Completed' : 'In progress' }}</span></td>
                        <td class="whitespace-nowrap">{{ $attempt->started_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a') ?? '—' }}</td>
                        <td>{{ $attempt->result?->high_point_code ?? '—' }}</td>
                        <td><a href="{{ route('admin.assessments.show', $attempt) }}" class="dashboard-link" aria-label="View assessment {{ $attempt->id }} for {{ $attempt->user->name }}">View #{{ $attempt->id }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-slate-500">No assessments match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    {{ $attempts->links() }}
@endsection
