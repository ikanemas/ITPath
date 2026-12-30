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
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

/**
 * @param  array{R: int, I: int, A: int, S: int, E: int, C: int}  $categoryScores
 */
function submitDashboardAssessment(Attempt $attempt, array $categoryScores): void
{
    $remainingScores = $categoryScores;
    $answers = [];

    foreach (SFIP60::orderBy('id')->get() as $question) {
        $answer = min(4, $remainingScores[$question->riasec_type]);
        $answers[$question->id] = (string) $answer;
        $remainingScores[$question->riasec_type] -= $answer;
    }

    Livewire::actingAs($attempt->user)
        ->test('take-assessment', ['attempt' => $attempt])
        ->set('answers', $answers)
        ->call('submitAssessment')
        ->assertHasNoErrors();
}

test('guests must log in to view the dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('the dashboard prompts users without results to take their first assessment', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSee('Latest assessment')
        ->assertSee('Complete an assessment to see RIASEC scores and career recommendations.')
        ->assertDontSee('data-chart-type="radar"', false);
});

test('the dashboard displays all six scores and the same top three careers as the result page', function () {
    $this->seed([SFIP60Seeder::class, CareerSeeder::class, OIPSeeder::class, MapSeeder::class]);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    submitDashboardAssessment($attempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);

    $response = $this->get(route('dashboard'));

    $response->assertSee('Latest assessment')
        ->assertSee('More Information')
        ->assertSee('aria-roledescription="carousel"', false)
        ->assertSee('aria-label="Previous career"', false)
        ->assertSee('aria-label="Next career"', false)
        ->assertSee('href="'.route('information').'#career-'.Career::where('onet_soc_code', '15-1255.00')->value('id').'"', false)
        ->assertSee('href="https://emasco.mohr.gov.my/masco/2543-01"', false)
        ->assertSee('href="https://emasco.mohr.gov.my/masco/2542-01"', false)
        ->assertSee('href="https://emasco.mohr.gov.my/masco/2514-01"', false)
        ->assertDontSee('Profile correlation:')
        ->assertDontSee('Your latest assessment')
        ->assertDontSee('Your RIASEC scores')
        ->assertDontSee('Your most recent completed assessment. Updates automatically.')
        ->assertSee('RAC')
        ->assertSee('data-chart-type="radar"', false)
        ->assertSee('RIASEC spider graph')
        ->assertSee('data-riasec-profile', false)
        ->assertDontSee('role="meter"', false)
        ->assertSee(route('history'), false)
        ->assertSee(route('information'), false)
        ->assertDontSee('View full result')
        ->assertSeeInOrder(['Video Game Designers', 'Web and Digital Interface Designers', 'Computer Programmers'])
        ->assertSee('2542-01')
        ->assertSee('2543-01')
        ->assertSee('2514-01')
        ->assertDontSee('Software Developers')
        ->assertDontSee('Web Developers')
        ->assertDontSee('Software Quality Assurance Analysts and Testers')
        ->assertDontSee('Computer Systems Engineers/Architects')
        ->assertDontSee('Computer and Information Systems Managers');

    foreach (['Realistic' => 29, 'Investigative' => 27, 'Artistic' => 32, 'Social' => 24, 'Enterprising' => 22, 'Conventional' => 30] as $label => $score) {
        $response->assertSee('aria-label="'.$label.': '.$score.' out of 40"', false);
    }
});

test('the dashboard chooses the latest completion with scores rather than the newest attempt id', function () {
    $this->seed(SFIP60Seeder::class);
    $this->travelTo(Carbon::parse('2026-10-14 09:00:00'));
    $user = User::factory()->create();
    $earlierAttempt = Attempt::factory()->for($user)->create();
    $higherIdAttempt = Attempt::factory()->for($user)->create();
    submitDashboardAssessment($higherIdAttempt, ['R' => 40, 'I' => 40, 'A' => 40, 'S' => 40, 'E' => 40, 'C' => 40]);
    $this->travel(1)->hours();
    submitDashboardAssessment($earlierAttempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    Attempt::factory()->for($user)->create();
    Attempt::factory()->for($user)->create([
        'status' => 'completed',
        'completed_at' => now()->addHour(),
    ]);

    $this->get(route('dashboard'))
        ->assertDontSee('View full result')
        ->assertDontSee(route('assessment.result', $higherIdAttempt), false)
        ->assertSee('aria-label="Realistic: 29 out of 40"', false);
});

test('the dashboard shows the latest assessment completion date in Malaysian time beside its heading', function () {
    $this->travelTo(Carbon::parse('2026-11-02 01:30:00', 'UTC'));
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    submitDashboardAssessment($attempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);

    $this->get(route('dashboard'))
        ->assertSeeInOrder(['Latest assessment', '02 Nov 2026, 9:30 am MYT', 'RIASEC scores'])
        ->assertSee('datetime="2026-11-02T09:30:00+08:00"', false);
});

test('equally recent completions use the higher attempt id', function () {
    $this->seed(SFIP60Seeder::class);
    $this->freezeTime();
    $user = User::factory()->create();
    $firstAttempt = Attempt::factory()->for($user)->create();
    $secondAttempt = Attempt::factory()->for($user)->create();
    submitDashboardAssessment($firstAttempt, ['R' => 40, 'I' => 40, 'A' => 40, 'S' => 40, 'E' => 40, 'C' => 40]);
    submitDashboardAssessment($secondAttempt, ['R' => 0, 'I' => 0, 'A' => 0, 'S' => 0, 'E' => 0, 'C' => 0]);

    $this->get(route('dashboard'))
        ->assertDontSee('View full result')
        ->assertDontSee(route('assessment.result', $firstAttempt), false)
        ->assertSee('aria-label="Realistic: 0 out of 40"', false)
        ->assertSee('points="280,210 280,210 280,210 280,210 280,210 280,210"', false);
});

test('maximum RIASEC scores reach the outer ring of the spider graph', function () {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    submitDashboardAssessment($attempt, ['R' => 40, 'I' => 40, 'A' => 40, 'S' => 40, 'E' => 40, 'C' => 40]);

    $this->get(route('dashboard'))
        ->assertSee('aria-label="Realistic: 40 out of 40"', false)
        ->assertSee('data-riasec-profile points="280,70 401.24,140 401.24,280 280,350 158.76,280 158.76,140"', false);
});

test('the dashboard never shows a newer result belonging to another user', function () {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    submitDashboardAssessment($attempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    $otherAttempt = Attempt::factory()->create();
    submitDashboardAssessment($otherAttempt, ['R' => 40, 'I' => 40, 'A' => 40, 'S' => 40, 'E' => 40, 'C' => 40]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertDontSee('View full result')
        ->assertDontSee(route('assessment.result', $otherAttempt), false)
        ->assertSee('aria-label="Realistic: 29 out of 40"', false)
        ->assertDontSee('aria-label="Realistic: 40 out of 40"', false);
});

test('users without their own results cannot see another users scores', function () {
    $this->seed(SFIP60Seeder::class);
    $otherAttempt = Attempt::factory()->create();
    submitDashboardAssessment($otherAttempt, ['R' => 40, 'I' => 40, 'A' => 40, 'S' => 40, 'E' => 40, 'C' => 40]);
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSee('Complete an assessment to see RIASEC scores and career recommendations.')
        ->assertDontSee('data-chart-type="radar"', false)
        ->assertDontSee(route('assessment.result', $otherAttempt), false);
});

test('refreshing the summary replaces both scores and recommendations with the latest result', function () {
    $this->seed([SFIP60Seeder::class, CareerSeeder::class, OIPSeeder::class]);
    $this->freezeTime();
    $user = User::factory()->create();
    $summary = Livewire::actingAs($user)->test('dashboard-results')
        ->assertSee('Complete an assessment to see RIASEC scores and career recommendations.');
    $firstAttempt = Attempt::factory()->for($user)->create();
    submitDashboardAssessment($firstAttempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);

    $summary->call('$refresh')
        ->assertSee('aria-label="Realistic: 29 out of 40"', false)
        ->assertSee('Web and Digital Interface Designers');

    $this->travel(1)->minutes();
    $latestAttempt = Attempt::factory()->for($user)->create();
    submitDashboardAssessment($latestAttempt, ['R' => 20, 'I' => 20, 'A' => 20, 'S' => 20, 'E' => 20, 'C' => 20]);

    $summary->call('$refresh')
        ->assertSee('aria-label="Realistic: 20 out of 40"', false)
        ->assertDontSee('View full result')
        ->assertDontSee(route('assessment.result', $firstAttempt), false)
        ->assertSee('No suitable career recommendations are available.')
        ->assertDontSee('Web and Digital Interface Designers');
});
