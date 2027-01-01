<?php

use App\Models\Attempt;
use App\Models\Career;
use App\Models\SFIP60;
use App\Models\User;
use Database\Seeders\CareerSeeder;
use Database\Seeders\MapSeeder;
use Database\Seeders\OIPSeeder;
use Database\Seeders\SFIP60Seeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

test('a completed assessment shows only its top three matching careers and their mappings', function () {
    $this->seed([SFIP60Seeder::class, CareerSeeder::class, OIPSeeder::class, MapSeeder::class]);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    $remainingScores = ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30];
    $answers = [];

    foreach (SFIP60::orderBy('id')->get() as $question) {
        $answer = min(4, $remainingScores[$question->riasec_type]);
        $answers[$question->id] = (string) $answer;
        $remainingScores[$question->riasec_type] -= $answer;
    }

    Livewire::actingAs($user)
        ->test('take-assessment', ['attempt' => $attempt])
        ->set('answers', $answers)
        ->call('submitAssessment');

    $this->get(route('assessment.result', $attempt))
        ->assertSee('Your RIASEC Result')
        ->assertDontSee('aria-roledescription="carousel"', false)
        ->assertSee('RIASEC bar chart')
        ->assertSee('data-chart-type="bar"', false)
        ->assertDontSee('data-chart-type="radar"', false)
        ->assertSee('aria-label="Realistic: 29 out of 40"', false)
        ->assertSee('aria-label="Conventional: 30 out of 40"', false)
        ->assertSee('style="width: 80%"', false)
        ->assertSee('Back to dashboard')
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertSee('href="'.route('information').'#career-'.Career::where('onet_soc_code', '27-4021.00')->value('id').'"', false)
        ->assertSeeInOrder(['Photographers', 'Special Effects Artists and Animators', 'Cartographers and Photogrammetrists'])
        ->assertDontSee('2542-01')
        ->assertDontSee('2543-01')
        ->assertDontSee('2514-01')
        ->assertDontSee('Software Developers')
        ->assertDontSee('Web Developers')
        ->assertDontSee('Software Quality Assurance Analysts and Testers')
        ->assertDontSee('Computer Systems Engineers/Architects')
        ->assertDontSee('Computer and Information Systems Managers');

    $this->assertDatabaseCount('recommendations', 66);
});

test('completed assessments with no recommendations display the empty message', function () {
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create([
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    $this->actingAs($user)->get(route('assessment.result', $attempt))
        ->assertSee('Your RIASEC Result')
        ->assertSee('No suitable career recommendations are available.');
});

test('guests must log in to view assessment results', function () {
    $attempt = Attempt::factory()->create();

    $this->get(route('assessment.result', $attempt))
        ->assertRedirect(route('login'));
});

test('users cannot view another users assessment results', function () {
    $attempt = Attempt::factory()->create([
        'status' => 'completed',
        'completed_at' => now(),
    ]);
    $otherUser = User::factory()->create();

    $this->actingAs($otherUser)->get(route('assessment.result', $attempt))
        ->assertForbidden();
});

test('in progress assessments have no accessible result page', function () {
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();

    $this->actingAs($user)->get(route('assessment.result', $attempt))
        ->assertNotFound();
});

test('a missing assessment result returns not found', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('assessment.result', ['attempt' => 9999]))
        ->assertNotFound();
});
