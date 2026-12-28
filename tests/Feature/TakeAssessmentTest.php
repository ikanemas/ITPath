<?php

use App\Models\Attempt;
use App\Models\SFIP60;
use App\Models\User;
use Database\Seeders\SFIP60Seeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

test('submitting all answers saves the responses and completes the assessment', function () {
    $this->travelTo(Carbon::parse('2026-10-13 09:00:00'));
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    $questions = SFIP60::orderBy('id')->get();
    $answers = $questions->mapWithKeys(fn (SFIP60 $question, int $index): array => [
        $question->id => (string) ($index % 5),
    ])->all();

    Livewire::actingAs($user)
        ->test('take-assessment', ['attempt' => $attempt])
        ->set('answers', $answers)
        ->call('submitAssessment')
        ->assertHasNoErrors()
        ->assertRedirect(route('assessment.result', $attempt));

    $this->assertDatabaseCount('responses', 60);

    foreach ($answers as $questionId => $answer) {
        $this->assertDatabaseHas('responses', [
            'attempt_id' => $attempt->id,
            'sfip60_id' => $questionId,
            'response_value' => (int) $answer,
        ]);
    }

    $this->assertDatabaseHas('attempts', [
        'id' => $attempt->id,
        'status' => 'completed',
        'completed_at' => '2026-10-13 09:00:00',
    ]);

    $this->assertDatabaseHas('results', [
        'attempt_id' => $attempt->id,
        'r_score' => 20,
        'i_score' => 20,
        'a_score' => 20,
        's_score' => 20,
        'e_score' => 20,
        'c_score' => 20,
        'high_point_code' => 'RIA',
    ]);

    $this->get(route('assessment.result', $attempt))
        ->assertSee('Your RIASEC Result');
});

test('unanswered questions show validation feedback without completing the assessment', function () {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();

    Livewire::actingAs($user)
        ->test('take-assessment', ['attempt' => $attempt])
        ->call('submitAssessment')
        ->assertHasErrors(SFIP60::all()->mapWithKeys(fn (SFIP60 $question): array => [
            "answers.{$question->id}" => 'required',
        ])->all())
        ->assertSee('Please select an answer for this question.')
        ->assertSee('Please answer all questions with a response from 0 to 4 before submitting.')
        ->assertNoRedirect();

    $this->assertDatabaseEmpty('responses');
    $this->assertDatabaseEmpty('results');
    $this->assertDatabaseHas('attempts', [
        'id' => $attempt->id,
        'status' => 'in_progress',
        'completed_at' => null,
    ]);
});

test('each attempt has its own shuffled question order that survives reloading', function (): void {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    $nextAttempt = Attempt::factory()->for($user)->create();

    $order = Livewire::actingAs($user)->test('take-assessment', ['attempt' => $attempt])->get('questionIds');

    Livewire::test('take-assessment', ['attempt' => $attempt])->assertSet('questionIds', $order);
    expect(Livewire::test('take-assessment', ['attempt' => $nextAttempt])->get('questionIds'))->not->toBe($order);
});

test('question order stays stable through validation and the first unanswered displayed question receives focus', function () {
    $this->seed(SFIP60Seeder::class);
    $expectedQuestionIds = SFIP60::orderBy('id')->pluck('id')->all();
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    $component = Livewire::actingAs($user)->test('take-assessment', ['attempt' => $attempt]);
    $questionIds = $component->get('questionIds');
    $answers = array_fill_keys($questionIds, '0');
    unset($answers[$questionIds[1]], $answers[$questionIds[5]]);
    $sortedQuestionIds = $questionIds;
    sort($sortedQuestionIds);

    expect($sortedQuestionIds)
        ->toHaveCount(60)
        ->toBe($expectedQuestionIds);

    $component->set('answers', $answers)
        ->call('submitAssessment')
        ->assertHasErrors(["answers.{$questionIds[1]}" => 'required', "answers.{$questionIds[5]}" => 'required'])
        ->assertDispatched('scroll-to-question', questionId: $questionIds[1])
        ->assertSet('questionIds', $questionIds);

    preg_match_all('/<fieldset[^>]* id="question-(\d+)"/', $component->html(), $displayedQuestions);
    expect(array_map('intval', $displayedQuestions[1]))->toBe($questionIds);

    $this->assertDatabaseEmpty('results');
});

test('invalid answers do not save responses or complete the assessment', function (mixed $answer, string $rule) {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    $questions = SFIP60::orderBy('id')->get();
    $answers = $questions->mapWithKeys(fn (SFIP60 $question): array => [$question->id => '2'])->all();
    $answers[$questions->first()->id] = $answer;

    Livewire::actingAs($user)
        ->test('take-assessment', ['attempt' => $attempt])
        ->set('answers', $answers)
        ->call('submitAssessment')
        ->assertHasErrors(["answers.{$questions->first()->id}" => $rule])
        ->assertSee('Please answer all questions with a response from 0 to 4 before submitting.')
        ->assertNoRedirect();

    $this->assertDatabaseEmpty('responses');
    $this->assertDatabaseEmpty('results');
    $this->assertDatabaseHas('attempts', [
        'id' => $attempt->id,
        'status' => 'in_progress',
        'completed_at' => null,
    ]);
})->with([
    'below the response range' => [-1, 'min'],
    'above the response range' => [5, 'max'],
    'text instead of a response' => ['invalid', 'integer'],
    'a fractional response' => [2.5, 'integer'],
]);

test('only active questions are required and unexpected answers are not saved', function () {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    $inactiveQuestion = SFIP60::orderBy('id')->first();
    $inactiveQuestion->update(['is_active' => false]);
    $answers = SFIP60::where('is_active', true)->get()
        ->mapWithKeys(fn (SFIP60 $question): array => [$question->id => '4'])->all();
    $answers[9999] = '4';

    Livewire::actingAs($user)
        ->test('take-assessment', ['attempt' => $attempt])
        ->assertDontSee($inactiveQuestion->question_text)
        ->set('answers', $answers)
        ->call('submitAssessment')
        ->assertHasNoErrors()
        ->assertRedirect(route('assessment.result', $attempt));

    $this->assertDatabaseCount('responses', 59);
    $this->assertDatabaseMissing('responses', ['sfip60_id' => $inactiveQuestion->id]);
    $this->assertDatabaseMissing('responses', ['sfip60_id' => 9999]);
    expect($attempt->responses()->pluck('sfip60_id')->all())->not->toContain($inactiveQuestion->id);
    $this->assertDatabaseHas('results', [
        'attempt_id' => $attempt->id,
        'r_score' => 36,
        'i_score' => 40,
        'a_score' => 40,
        's_score' => 40,
        'e_score' => 40,
        'c_score' => 40,
    ]);
});

test('an assessment cannot be completed when no active questions are available', function () {
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();

    Livewire::actingAs($user)
        ->test('take-assessment', ['attempt' => $attempt])
        ->call('submitAssessment')
        ->assertHasErrors('answers')
        ->assertSee('No assessment questions are available. Please try again later.')
        ->assertNoRedirect();

    $this->assertDatabaseEmpty('responses');
    $this->assertDatabaseEmpty('results');
    $this->assertDatabaseHas('attempts', [
        'id' => $attempt->id,
        'status' => 'in_progress',
        'completed_at' => null,
    ]);
});

test('a repeated submission preserves the original responses and completion time', function () {
    $this->travelTo(Carbon::parse('2026-10-13 09:00:00'));
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    $answers = SFIP60::all()->mapWithKeys(fn (SFIP60 $question): array => [$question->id => '0'])->all();
    $firstSubmission = Livewire::actingAs($user)->test('take-assessment', ['attempt' => $attempt]);
    $repeatedSubmission = Livewire::actingAs($user)->test('take-assessment', ['attempt' => $attempt]);
    $firstSubmission->set('answers', $answers)->call('submitAssessment');
    $this->travel(1)->minutes();

    $repeatedSubmission->set('answers', array_fill_keys(array_keys($answers), '4'))
        ->call('submitAssessment')
        ->assertRedirect(route('assessment.result', $attempt));

    $this->assertDatabaseCount('responses', 60);
    $this->assertDatabaseMissing('responses', ['response_value' => 4]);
    $this->assertDatabaseCount('results', 1);
    $this->assertDatabaseHas('results', [
        'attempt_id' => $attempt->id,
        'r_score' => 0,
        'i_score' => 0,
        'a_score' => 0,
        's_score' => 0,
        'e_score' => 0,
        'c_score' => 0,
        'high_point_code' => 'RIA',
    ]);
    $this->assertDatabaseHas('attempts', [
        'id' => $attempt->id,
        'status' => 'completed',
        'completed_at' => '2026-10-13 09:00:00',
    ]);
});

test('completed assessments redirect to their result page', function () {
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create([
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    $this->actingAs($user)->get(route('assessment.take', $attempt))
        ->assertRedirect(route('assessment.result', $attempt));
});

test('guests must log in to take an assessment', function () {
    $attempt = Attempt::factory()->create();

    $this->get(route('assessment.take', $attempt))
        ->assertRedirect(route('login'));
});

test('users cannot open another users assessment', function () {
    $attempt = Attempt::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($otherUser)->get(route('assessment.take', $attempt))
        ->assertForbidden();
});

test('submission checks the current attempt owner before saving responses', function () {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    $component = Livewire::actingAs($user)->test('take-assessment', ['attempt' => $attempt]);
    $answers = SFIP60::all()->mapWithKeys(fn (SFIP60 $question): array => [$question->id => '2'])->all();
    $attempt->update(['user_id' => $otherUser->id]);

    $component->set('answers', $answers)
        ->call('submitAssessment')
        ->assertForbidden();

    $this->assertDatabaseEmpty('responses');
    $this->assertDatabaseEmpty('results');
    $this->assertDatabaseHas('attempts', [
        'id' => $attempt->id,
        'status' => 'in_progress',
        'completed_at' => null,
    ]);
});

test('a completion failure rolls back all assessment responses', function () {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    $answers = SFIP60::all()->mapWithKeys(fn (SFIP60 $question): array => [$question->id => '2'])->all();
    Attempt::updating(function (Attempt $attempt): void {
        if ($attempt->isDirty('status')) {
            throw new RuntimeException('Assessment completion failed.');
        }
    });

    $component = Livewire::actingAs($user)
        ->test('take-assessment', ['attempt' => $attempt])
        ->set('answers', $answers);

    expect(fn () => $component->call('submitAssessment'))
        ->toThrow(RuntimeException::class, 'Assessment completion failed.');

    $this->assertDatabaseEmpty('responses');
    $this->assertDatabaseEmpty('results');
    $this->assertDatabaseHas('attempts', [
        'id' => $attempt->id,
        'status' => 'in_progress',
        'completed_at' => null,
    ]);
});

test('RIASEC totals sum answers under the questions assigned category', function () {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    $responsesByType = ['R' => '1', 'I' => '4', 'A' => '2', 'S' => '0', 'E' => '3', 'C' => '4'];
    $questions = SFIP60::orderBy('id')->get();
    $answers = $questions->mapWithKeys(fn (SFIP60 $question): array => [
        $question->id => $responsesByType[$question->riasec_type],
    ])->all();
    $realisticQuestion = $questions->firstWhere('riasec_type', 'R');
    $investigativeQuestion = $questions->firstWhere('riasec_type', 'I');
    $realisticQuestion->update(['riasec_type' => 'I']);
    $investigativeQuestion->update(['riasec_type' => 'R']);

    Livewire::actingAs($user)
        ->test('take-assessment', ['attempt' => $attempt])
        ->set('answers', $answers)
        ->call('submitAssessment')
        ->assertHasNoErrors()
        ->assertRedirect(route('assessment.result', $attempt));

    $this->assertDatabaseCount('results', 1);
    expect($attempt->fresh()->result->only([
        'r_score', 'i_score', 'a_score', 's_score', 'e_score', 'c_score',
    ]))->toBe([
        'r_score' => 13,
        'i_score' => 37,
        'a_score' => 20,
        's_score' => 0,
        'e_score' => 30,
        'c_score' => 40,
    ]);
});

test('each submitted attempt stores its own RIASEC scores', function () {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $firstAttempt = Attempt::factory()->for($user)->create();
    $secondAttempt = Attempt::factory()->for($user)->create();
    $answers = SFIP60::all()->mapWithKeys(fn (SFIP60 $question): array => [$question->id => '0'])->all();
    Livewire::actingAs($user)
        ->test('take-assessment', ['attempt' => $firstAttempt])
        ->set('answers', $answers)
        ->call('submitAssessment');

    Livewire::actingAs($user)
        ->test('take-assessment', ['attempt' => $secondAttempt])
        ->set('answers', array_fill_keys(array_keys($answers), '4'))
        ->call('submitAssessment')
        ->assertHasNoErrors()
        ->assertRedirect(route('assessment.result', $secondAttempt));

    $this->assertDatabaseCount('results', 2);
    $this->assertDatabaseHas('results', [
        'attempt_id' => $firstAttempt->id,
        'r_score' => 0,
        'i_score' => 0,
        'a_score' => 0,
        's_score' => 0,
        'e_score' => 0,
        'c_score' => 0,
    ]);
    $this->assertDatabaseHas('results', [
        'attempt_id' => $secondAttempt->id,
        'r_score' => 40,
        'i_score' => 40,
        'a_score' => 40,
        's_score' => 40,
        'e_score' => 40,
        'c_score' => 40,
    ]);
});

test('submission saves the three highest categories in RIASEC order and completes the attempt', function (array $categoryScores, string $highPointCode) {
    $this->travelTo(Carbon::parse('2026-10-13 09:00:00'));
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    $remainingScores = $categoryScores;
    $answers = [];

    foreach (SFIP60::orderBy('id')->get() as $question) {
        $answer = min(4, $remainingScores[$question->riasec_type]);
        $answers[$question->id] = (string) $answer;
        $remainingScores[$question->riasec_type] -= $answer;
    }

    Livewire::actingAs($user)
        ->test('take-assessment', ['attempt' => $attempt])
        ->set('answers', $answers)
        ->call('submitAssessment')
        ->assertHasNoErrors()
        ->assertRedirect(route('assessment.result', $attempt));

    $this->assertDatabaseHas('results', [
        'attempt_id' => $attempt->id,
        'r_score' => $categoryScores['R'],
        'i_score' => $categoryScores['I'],
        'a_score' => $categoryScores['A'],
        's_score' => $categoryScores['S'],
        'e_score' => $categoryScores['E'],
        'c_score' => $categoryScores['C'],
        'high_point_code' => $highPointCode,
    ]);
    $this->assertDatabaseHas('attempts', [
        'id' => $attempt->id,
        'status' => 'completed',
        'completed_at' => '2026-10-13 09:00:00',
    ]);
})->with([
    'the attempt 2 score example' => [
        ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30],
        'RAC',
    ],
    'a different highest three categories' => [
        ['R' => 5, 'I' => 38, 'A' => 12, 'S' => 32, 'E' => 29, 'C' => 7],
        'ISE',
    ],
    'a tie for the third category' => [
        ['R' => 10, 'I' => 10, 'A' => 9, 'S' => 0, 'E' => 40, 'C' => 40],
        'REC',
    ],
    'all categories score zero' => [
        ['R' => 0, 'I' => 0, 'A' => 0, 'S' => 0, 'E' => 0, 'C' => 0],
        'RIA',
    ],
    'all categories score the maximum' => [
        ['R' => 40, 'I' => 40, 'A' => 40, 'S' => 40, 'E' => 40, 'C' => 40],
        'RIA',
    ],
]);
