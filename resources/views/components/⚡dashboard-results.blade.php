<?php

use App\Models\Attempt;
use App\Services\InformationContent;
use Livewire\Component;

new class extends Component
{
    /**
     * @return array{latestAttempt: ?Attempt, explanations: array<string, string>}
     */
    public function with(): array
    {
        abort_unless(auth()->check(), 403);

        $latestAttempt = auth()->user()->attempts()
            ->where('status', 'completed')
            ->whereHas('result')
            ->with('result')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->first();

        if ($latestAttempt) {
            $recommendations = $latestAttempt->recommendations()
                ->with('career.mapping')
                ->where('correlation_score', '>=', 0)
                ->orderBy('rank')
                ->limit(3)
                ->get();

            $latestAttempt->setRelation('recommendations', $recommendations);
        }

        return ['latestAttempt' => $latestAttempt, 'explanations' => app(InformationContent::class)->interestAreas()];
    }
};
?>

<section class="dashboard-panel" wire:poll.60s.visible aria-labelledby="latest-assessment-title">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h2 id="latest-assessment-title" class="text-xl font-semibold">
            <x-explanation text="The most recently completed assessment with saved results.">Latest assessment</x-explanation>
        </h2>

        @if ($latestAttempt)
            @php($assessmentDate = ($latestAttempt->completed_at ?? $latestAttempt->started_at ?? $latestAttempt->created_at)->timezone('Asia/Kuala_Lumpur'))
            <x-explanation text="Date and time the assessment was completed, in Malaysian time (MYT).">
                <time datetime="{{ $assessmentDate->toIso8601String() }}" class="text-sm text-slate-500">{{ $assessmentDate->format('d M Y, g:i a') }} MYT</time>
            </x-explanation>
        @endif
    </div>

    @if ($latestAttempt)
        <div wire:key="assessment-summary-{{ $latestAttempt->id }}">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h3 class="font-semibold"><x-explanation text="Six interest scores from 0 to 40. Higher scores indicate stronger interest in that area.">RIASEC scores</x-explanation></h3>

                <p class="text-sm">
                    <x-explanation text="The three highest interest areas, displayed in RIASEC order. This code describes interests rather than a career ranking.">
                        Interest code: <strong>{{ $latestAttempt->result->high_point_code }}</strong>
                    </x-explanation>
                </p>
            </div>

            <x-riasec-chart :result="$latestAttempt->result" type="radar" :show-description="false" :explanations="$explanations" />

            <h3 class="text-lg font-semibold mb-4"><x-explanation text="Up to three saved career matches, ordered from the strongest match across all six interest areas.">Recommended IT Careers</x-explanation></h3>

            <x-career-recommendations :recommendations="$latestAttempt->recommendations" :show-correlation="false" :carousel="true" />
        </div>
    @else
        <p>Complete an assessment to see RIASEC scores and career recommendations.</p>
    @endif
</section>
