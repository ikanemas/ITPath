<?php

use App\Models\Attempt;
use App\Models\History;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    /**
     * @return array{results: LengthAwarePaginator}
     */
    public function with(): array
    {
        abort_unless(auth()->check(), 403);

        return [
            'results' => History::query()
                ->forUser(auth()->user())
                ->with('attempt')
                ->orderByDesc(Attempt::query()->select('completed_at')->whereColumn('attempts.id', 'results.attempt_id'))
                ->orderByDesc('attempt_id')
                ->paginate(10),
        ];
    }
};
?>

<div class="max-w-5xl mx-auto p-8">
    <a href="{{ route('dashboard') }}" class="inline-block underline mb-6">Back to dashboard</a>

    <h1 class="text-3xl font-bold mb-2">Assessment history</h1>
    <p class="mb-8">Review your completed assessments, with the most recent result first.</p>

    <div class="space-y-6 mb-6">
        @forelse ($results as $result)
            <article class="border rounded p-6" wire:key="history-{{ $result->id }}">
                <h2 class="text-xl font-semibold mb-2">Assessment #{{ $result->attempt_id }}</h2>
                <p class="text-sm text-gray-600 mb-3">
                    Completed {{ $result->attempt->completed_at?->format('d M Y, H:i') ?? 'date unavailable' }}
                </p>
                <p class="mb-4">Interest code: <strong>{{ $result->high_point_code }}</strong></p>

                <dl class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
                    @foreach (['r_score' => 'Realistic', 'i_score' => 'Investigative', 'a_score' => 'Artistic', 's_score' => 'Social', 'e_score' => 'Enterprising', 'c_score' => 'Conventional'] as $attribute => $label)
                        <div wire:key="history-{{ $result->id }}-{{ $attribute }}">
                            <dt>{{ $label }}</dt>
                            <dd class="font-semibold">{{ $result->{$attribute} }} / 40</dd>
                        </div>
                    @endforeach
                </dl>

                <a href="{{ route('assessment.result', ['attempt' => $result->attempt_id]) }}" class="underline">
                    Review result and recommended careers
                </a>
            </article>
        @empty
            <p>You have no completed assessments yet. Complete an assessment to start your history.</p>
        @endforelse
    </div>

    {{ $results->links() }}

    <form method="POST" action="{{ route('assessment.start') }}" class="mt-6">
        @csrf
        <button type="submit" class="border rounded px-4 py-2">Take another assessment</button>
    </form>
</div>
