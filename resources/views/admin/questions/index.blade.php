@extends('layouts.admin')
@section('title', 'Assessment questions')
@section('description', 'Review question wording while preserving the six interest areas and assessment scoring.')
@section('content')
    <form method="GET" action="{{ route('admin.questions.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <div>
            <label for="area" class="admin-label">Interest area</label>
            <select name="area" id="area" class="admin-input">
                <option value="">All areas</option>
                @foreach (['R' => 'Realistic', 'I' => 'Investigative', 'A' => 'Artistic', 'S' => 'Social', 'E' => 'Enterprising', 'C' => 'Conventional'] as $code => $label)
                    <option value="{{ $code }}" @selected($area === $code)>{{ $label }} ({{ $code }})</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="dashboard-button">Filter</button>
    </form>
    <section class="dashboard-panel overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th scope="col">ID</th><th scope="col">Question</th><th scope="col">Area</th><th scope="col">Manage</th></tr></thead>
            <tbody>
                @forelse ($questions as $question)
                    <tr>
                        <td>{{ $question->id }}</td>
                        <td>{{ $question->question_text }}@unless ($question->is_active)<span class="block text-xs text-slate-500">Inactive</span>@endunless</td>
                        <td><span class="fit-badge">{{ $question->riasec_type }}</span></td>
                        <td><a href="{{ route('admin.questions.edit', $question) }}" class="dashboard-link" aria-label="Edit question {{ $question->id }}">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-slate-500">No questions found for this area.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    {{ $questions->links() }}
@endsection
