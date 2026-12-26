@extends('layouts.admin')
@section('title', 'Overview')
@section('description', 'Manage career guidance content and follow assessment activity.')
@section('content')
    <dl class="mb-8 grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ($stats as $label => $count)
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-500">{{ $label }}</dt>
                <dd class="mt-3 text-3xl font-bold text-indigo-900">{{ number_format($count) }}</dd>
            </div>
        @endforeach
    </dl>
    <section class="dashboard-panel">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">Recent assessments</h2>
            <a href="{{ route('admin.assessments.index') }}" class="dashboard-link text-sm">View all assessments</a>
        </div>
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead><tr><th scope="col">User</th><th scope="col">Status</th><th scope="col">Interest code</th><th scope="col">Details</th></tr></thead>
                <tbody>
                    @forelse ($recentAttempts as $attempt)
                        <tr>
                            <td>{{ $attempt->user->name }}<span class="block text-xs text-slate-500">{{ $attempt->user->email }}</span></td>
                            <td><span class="fit-badge">{{ $attempt->status === 'completed' ? 'Completed' : 'In progress' }}</span></td>
                            <td>{{ $attempt->result?->high_point_code ?? '—' }}</td>
                            <td><a href="{{ route('admin.assessments.show', $attempt) }}" class="dashboard-link" aria-label="View assessment {{ $attempt->id }} for {{ $attempt->user->name }}">View #{{ $attempt->id }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-slate-500">No assessments yet. New activity will appear here.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <div class="grid gap-4 md:grid-cols-2">
        <a href="{{ route('admin.questions.index') }}" class="dashboard-panel mb-0 transition-colors hover:border-indigo-300">
            <h2 class="font-semibold text-indigo-800">Assessment questions <span aria-hidden="true">→</span></h2>
            <p class="mt-2 text-sm text-slate-600">{{ $questionCount }} active questions. Review and update assessment wording.</p>
        </a>
        <a href="{{ route('admin.information.index') }}" class="dashboard-panel mb-0 transition-colors hover:border-indigo-300">
            <h2 class="font-semibold text-indigo-800">Information content <span aria-hidden="true">→</span></h2>
            <p class="mt-2 text-sm text-slate-600">{{ $informationCount }} sections shared by More Information and the chatbot.</p>
        </a>
    </div>
@endsection
