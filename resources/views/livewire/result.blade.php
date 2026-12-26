<?php

use App\Models\Attempt;
use Livewire\Component;

return new class extends Component
{
    public Attempt $attempt;

    public function mount(Attempt $attempt): void
    {
        abort_unless(
            $attempt->user_id === auth()->id(),
            403
        );

        abort_unless(
            $attempt->status === 'completed',
            404
        );

        $this->attempt = $attempt;
    }

    public function with(): array
    {
        return [
            'result' => $this->attempt->result,

            'recommendations' => $this->attempt
                ->recommendations()
                ->with('career.mapping')
                ->where('correlation_score', '>=', 0)
                ->orderBy('rank')
                ->take(3)
                ->get(),
        ];
    }
};

?>

<div class="max-w-5xl mx-auto p-8">

    <a href="{{ route('dashboard') }}" class="inline-block underline mb-6">Back to dashboard</a>

    <h1 class="text-3xl font-bold mb-2">
        Your RIASEC Result
    </h1>

    <p class="mb-8">
        Your scores represent your level of interest across the six
        RIASEC vocational interest areas.
    </p>

    @if ($result)

        <x-riasec-chart :result="$result" type="bar" />

    @endif

    <h2 class="text-2xl font-bold mb-4">
        Recommended IT Careers
    </h2>

    <x-career-recommendations :recommendations="$recommendations" />

</div>
