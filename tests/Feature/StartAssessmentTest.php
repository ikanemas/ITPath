<?php

use App\Models\Attempt;
use App\Models\History;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('guests must log in to start an assessment', function () {
    $this->post(route('assessment.start'))->assertRedirect(route('login'));
});

test('users can start another assessment while preserving a completed result', function () {
    $user = User::factory()->create();
    $completed = Attempt::factory()->for($user)->completed()->create();
    $result = History::factory()->for($completed)->create();
    $originalResult = $result->getAttributes();

    $this->actingAs($user)->post(route('assessment.start'))
        ->assertRedirect(route('assessment.take', ['attempt' => $completed->id + 1]));

    $this->assertDatabaseCount('attempts', 2);
    $this->assertDatabaseHas('results', $originalResult);
    $this->assertDatabaseHas('attempts', [
        'id' => $completed->id + 1,
        'user_id' => $user->id,
        'status' => 'in_progress',
    ]);
});

test('starting an assessment resumes the users current unfinished attempt', function () {
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    Attempt::factory()->create();

    $this->actingAs($user)->post(route('assessment.start'))
        ->assertRedirect(route('assessment.take', $attempt));

    $this->assertDatabaseCount('attempts', 2);
});
