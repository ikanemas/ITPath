<?php

use App\Models\Attempt;
use App\Models\History;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

test('guests must log in to view assessment history', function () {
    $this->get(route('history'))->assertRedirect(route('login'));
});

test('history prompts users without completed results to take an assessment', function () {
    $user = User::factory()->create();
    Attempt::factory()->for($user)->create();

    $this->actingAs($user)->get(route('history'))
        ->assertSee('You have no completed assessments yet.')
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertSee('action="'.route('assessment.start').'"', false);
});

test('history includes existing results newest completion first and excludes other users and incomplete attempts', function () {
    $this->travelTo(Carbon::parse('2026-10-22 10:00:00'));
    $user = User::factory()->create();
    $lastCompleted = Attempt::factory()->for($user)->completed()->create();
    $older = Attempt::factory()->for($user)->completed()->create(['completed_at' => now()->subDay()]);
    $tiedLatest = Attempt::factory()->for($user)->completed()->create();

    foreach ([$lastCompleted, $older, $tiedLatest] as $attempt) {
        $attempt->result()->create([
            'r_score' => 10, 'i_score' => 30, 'a_score' => 20,
            's_score' => 5, 'e_score' => 0, 'c_score' => 40,
        ]);
    }

    $otherResult = History::factory()->create();
    $incomplete = Attempt::factory()->for($user)->create();
    History::factory()->for($incomplete)->create();
    $withoutResult = Attempt::factory()->for($user)->completed()->create();

    $this->actingAs($user)->get(route('history'))
        ->assertSeeInOrder(['Assessment #'.$tiedLatest->id, 'Assessment #'.$lastCompleted->id, 'Assessment #'.$older->id])
        ->assertSee('IAC')
        ->assertSee('30 / 40')
        ->assertSee('href="'.route('assessment.result', $older).'"', false)
        ->assertDontSee('Assessment #'.$otherResult->attempt_id)
        ->assertDontSee('Assessment #'.$incomplete->id)
        ->assertDontSee('Assessment #'.$withoutResult->id);

    $this->get(route('assessment.result', $older))->assertSee('Your RIASEC Result');
});

test('users can page through all their saved results', function () {
    $this->freezeTime();
    $user = User::factory()->create();
    $attempts = Attempt::factory()->for($user)->completed()->count(11)->create();

    foreach ($attempts as $attempt) {
        History::factory()->for($attempt)->create();
    }

    Livewire::actingAs($user)->test('history')
        ->assertSee('href="'.route('assessment.result', $attempts->last()).'"', false)
        ->assertDontSee('href="'.route('assessment.result', $attempts->first()).'"', false)
        ->call('nextPage')
        ->assertSee('href="'.route('assessment.result', $attempts->first()).'"', false)
        ->assertDontSee('href="'.route('assessment.result', $attempts->last()).'"', false);
});
