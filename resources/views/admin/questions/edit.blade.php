@extends('layouts.admin')
@section('title', 'Edit question')
@section('description', 'Update the wording of an assessment activity.')
@section('content')
    <form method="POST" action="{{ route('admin.questions.update', $question) }}" class="dashboard-panel max-w-2xl space-y-5">
        @csrf
        @method('PUT')
        <p class="text-sm text-slate-500">Question #{{ $question->id }} · RIASEC area <span class="font-semibold text-slate-800">{{ $question->riasec_type }}</span></p>
        <x-admin-field name="question_text" label="Question wording" :value="$question->question_text" :multiline="true" rows="5" required maxlength="2000" />
        <p class="text-sm text-slate-500">The interest area and active status are fixed to preserve the assessment structure. Wording changes apply when questions are next loaded.</p>
        <div class="flex items-center gap-4">
            <button type="submit" class="dashboard-button">Save question</button>
            <a href="{{ route('admin.questions.index', ['area' => $question->riasec_type]) }}" class="dashboard-link">Cancel</a>
        </div>
    </form>
@endsection
