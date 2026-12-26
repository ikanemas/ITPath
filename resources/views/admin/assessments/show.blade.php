@extends('layouts.admin')
@section('title', 'Assessment #'.$attempt->id)
@section('description', 'Review the saved assessment for '.$attempt->user->name.'.')
@section('content')
    <a href="{{ route('admin.assessments.index') }}" class="dashboard-link mb-6 inline-block">Back to assessments</a>
    <section class="dashboard-panel">
        <dl class="grid gap-5 text-sm sm:grid-cols-2">
            <div><dt class="text-slate-500">User</dt><dd class="mt-1 font-semibold">{{ $attempt->user->name }}</dd><dd>{{ $attempt->user->email }}</dd></div>
            <div><dt class="text-slate-500">Status</dt><dd class="mt-1 font-semibold">{{ $attempt->status === 'completed' ? 'Completed' : 'In progress' }}</dd></div>
            <div><dt class="text-slate-500">Started (MYT)</dt><dd class="mt-1">{{ $attempt->started_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a') ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Completed (MYT)</dt><dd class="mt-1">{{ $attempt->completed_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a') ?? '—' }}</dd></div>
        </dl>
    </section>
    @if ($attempt->result)
        <section class="dashboard-panel">
            <h2 class="mb-5 text-xl font-semibold">RIASEC scores <span class="rank-badge ml-2">{{ $attempt->result->high_point_code }}</span></h2>
            <x-riasec-chart :result="$attempt->result" type="radar" />
        </section>
        <section class="dashboard-panel overflow-x-auto">
            <h2 class="mb-5 text-xl font-semibold">Saved career recommendations</h2>
            <table class="admin-table">
                <thead><tr><th scope="col">Rank</th><th scope="col">Career</th><th scope="col">Fit</th><th scope="col">Correlation</th></tr></thead>
                <tbody>
                    @forelse ($attempt->recommendations as $recommendation)
                        <tr>
                            <td>{{ $recommendation->rank }}</td>
                            <td>@if ($recommendation->career)<a href="{{ route('admin.careers.edit', $recommendation->career) }}" class="dashboard-link">{{ $recommendation->career->name }}</a>@else Career unavailable @endif</td>
                            <td>{{ $recommendation->fit_category }}</td>
                            <td>{{ number_format((float) $recommendation->correlation_score, 5) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-slate-500">No career recommendations were saved for this assessment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @else
        <div class="dashboard-panel text-slate-600">{{ $attempt->status === 'completed' ? 'No saved result is available for this assessment.' : 'This assessment is in progress. Scores will appear after submission.' }}</div>
    @endif
@endsection
