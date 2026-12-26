<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

dataset('removed skills assessment endpoints', [
    'form' => ['get', '/skills-assessment'],
    'submission' => ['post', '/skills-assessment'],
    'saved result' => ['get', '/skills-assessment/1'],
]);

test('guests cannot access removed skills assessment endpoints', function (string $method, string $path) {
    $this->{$method}($path)->assertNotFound();
})->with('removed skills assessment endpoints');

test('signed in users cannot access removed skills assessment endpoints', function (string $method, string $path) {
    $user = User::factory()->create();

    $this->actingAs($user)->{$method}($path)->assertNotFound();
})->with('removed skills assessment endpoints');

test('the dashboard offers the RIASEC assessment and chatbot without the removed skills assessment', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSee('RIASEC Career Assessment')
        ->assertSee(route('assessment.start'), false)
        ->assertSee('ITPath Chatbot')
        ->assertSee(route('chatbot'), false)
        ->assertDontSee('Skills Assessment')
        ->assertDontSee('Assess my skills')
        ->assertDontSee('/skills-assessment', false);
});
