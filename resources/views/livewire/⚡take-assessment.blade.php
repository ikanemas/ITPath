<?php

use App\Models\Attempt;
use App\Models\SFIP60;
use App\Services\CareerRecommendationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Random\Engine\Mt19937;
use Random\Randomizer;

return new class extends Component
{
    public Attempt $attempt;

    public array $answers = [];

    /** @var list<int> */
    #[Locked]
    public array $questionIds = [];

    public function mount(Attempt $attempt): void
    {
        abort_unless(
            $attempt->user_id === auth()->id(),
            403
        );

        $this->attempt = $attempt;

        $randomizer = new Randomizer(new Mt19937($attempt->id));
        $this->questionIds = $randomizer->shuffleArray(
            SFIP60::where('is_active', true)->orderBy('id')->pluck('id')->all()
        );

        if ($attempt->status === 'completed') {
            $this->redirectRoute('assessment.result', ['attempt' => $attempt->id]);
        }
    }

    public function submitAssessment(): void
    {
        $questions = $this->questions();

        if ($questions->isEmpty()) {
            $this->addError('answers', 'No assessment questions are available. Please try again later.');

            return;
        }

        $rules = [];

        foreach ($questions as $question) {
            $rules["answers.{$question->id}"] = ['required', 'integer', 'min:0', 'max:4'];
        }

        try {
            $validated = $this->validate($rules, [
                'answers.*.required' => 'Please select an answer for this question.',
            ]);
        } catch (ValidationException $exception) {
            $errors = $exception->errors();
            $firstInvalidQuestion = $questions->first(
                fn (SFIP60 $question): bool => isset($errors["answers.{$question->id}"]),
            );

            if ($firstInvalidQuestion) {
                $this->dispatch('scroll-to-question', questionId: $firstInvalidQuestion->id);
            }

            throw $exception;
        }

        DB::transaction(function () use ($questions, $validated): void {
            $attempt = Attempt::query()->lockForUpdate()->findOrFail($this->attempt->id);

            abort_unless($attempt->user_id === auth()->id(), 403);

            if ($attempt->status === 'completed') {
                return;
            }

            $scores = [
                'r_score' => 0,
                'i_score' => 0,
                'a_score' => 0,
                's_score' => 0,
                'e_score' => 0,
                'c_score' => 0,
            ];

            foreach ($questions as $question) {
                $responseValue = (int) $validated['answers'][$question->id];
                $scoreColumn = strtolower($question->riasec_type).'_score';
                $scores[$scoreColumn] += $responseValue;

                $attempt->responses()->updateOrCreate(
                    ['sfip60_id' => $question->id],
                    ['response_value' => $responseValue],
                );
            }

            $result = $attempt->result()->create($scores);

            $recommendationService = app(CareerRecommendationService::class);

            $recommendationService->generate(
                $attempt,
                $result
            );

            $attempt->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        });

        session()->flash('status', 'Assessment submitted successfully.');

        $this->redirectRoute('assessment.result', ['attempt' => $this->attempt->id]);
    }

    /**
     * @return Collection<int, SFIP60>
     */
    protected function questions(): Collection
    {
        $positions = array_flip($this->questionIds);

        return SFIP60::where('is_active', true)->get()
            ->sortBy(fn (SFIP60 $question): int => $positions[$question->id] ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * @return array{questions: Collection<int, SFIP60>}
     */
    public function with(): array
    {
        return [
            'questions' => $this->questions(),
        ];
    }
};

?>

<div
    class="max-w-5xl mx-auto p-8"
    x-data
    x-on:scroll-to-question.window="$nextTick(() => {
        const question = document.getElementById('question-' + $event.detail.questionId);
        question?.focus({ preventScroll: true });
        question?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'center' });
    })"
>

    <h1>RIASEC Assessment</h1>

    <form wire:submit="submitAssessment">

        @foreach ($questions as $question)

            <fieldset class="mb-6 scroll-mt-6" id="question-{{ $question->id }}" tabindex="-1" wire:key="question-{{ $question->id }}" aria-describedby="question-error-{{ $question->id }}">

                <legend>
                    {{ $loop->iteration }}.
                    {{ $question->question_text }}
                </legend>

                <label>
                    <input
                        type="radio"
                        name="answers[{{ $question->id }}]"
                        wire:model="answers.{{ $question->id }}"
                        value="0"
                    >
                    Strongly Dislike
                </label>

                <label>
                    <input
                        type="radio"
                        name="answers[{{ $question->id }}]"
                        wire:model="answers.{{ $question->id }}"
                        value="1"
                    >
                    Dislike
                </label>

                <label>
                    <input
                        type="radio"
                        name="answers[{{ $question->id }}]"
                        wire:model="answers.{{ $question->id }}"
                        value="2"
                    >
                    Unsure
                </label>

                <label>
                    <input
                        type="radio"
                        name="answers[{{ $question->id }}]"
                        wire:model="answers.{{ $question->id }}"
                        value="3"
                    >
                    Like
                </label>

                <label>
                    <input
                        type="radio"
                        name="answers[{{ $question->id }}]"
                        wire:model="answers.{{ $question->id }}"
                        value="4"
                    >
                    Strongly Like
                </label>

                @error("answers.{$question->id}")
                    <p id="question-error-{{ $question->id }}" role="alert">{{ $message }}</p>
                @enderror

            </fieldset>

        @endforeach

        @error('answers')
            <p role="alert">{{ $message }}</p>
        @enderror

        @if ($errors->any() && ! $errors->has('answers'))
            <p role="alert">Please answer all questions with a response from 0 to 4 before submitting.</p>
        @endif

        <button type="submit" wire:loading.attr="disabled" wire:target="submitAssessment">
            <span wire:loading.remove wire:target="submitAssessment">Submit Assessment</span>
            <span wire:loading wire:target="submitAssessment">Submitting...</span>
        </button>

    </form>

</div>
