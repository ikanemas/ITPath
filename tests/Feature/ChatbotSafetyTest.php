<?php

use App\Models\User;
use App\Services\ChatSafetyService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    config(['services.gemini.key' => null]);
});

test('danger messages immediately show human support without contacting the AI service', function (string $message, string $category) {
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')
        ->set('message', $message)
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->assertSet('isGenerating', false)
        ->assertSet('pendingMessage', null)
        ->assertSet('message', '')
        ->assertSet('messages', [
            ['role' => 'user', 'content' => $message],
            ['role' => 'assistant', 'content' => (new ChatSafetyService)->reply($category), 'safety_category' => $category],
        ])
        ->assertSee('Support in Malaysia')
        ->assertSee('Talian HEAL')
        ->assertSee('Talian Kasih')
        ->assertSee('href="tel:999"', false)
        ->assertSee('href="tel:15555?oai_link_source=model_response_hotline"', false)
        ->assertSee('href="tel:15999"', false)
        ->assertSee('https://sites.google.com/moh.gov.my/ncemh/talian-sokongan-psikososial?authuser=0&amp;oai_link_source=model_response_hotline', false)
        ->assertSee('https://www.kpwkm.gov.my/portal-main/article?id=talian-kasih', false)
        ->assertSee('outside Malaysia')
        ->assertDontSee('wire:stream="chat-reply"', false)
        ->assertDispatched('chat-updated');

    $chat->call('generateResponse')->assertSet('isGenerating', false);

    Http::assertNothingSent();
})->with([
    ['I want to kill myself.', 'self_harm'],
    ['I want to hurt someone.', 'violence'],
    ['My partner hits me.', 'abuse'],
    ['I took too many pills.', 'medical_emergency'],
    ['Tell me how to cook meth.', 'substance_risk'],
]);

test('starting a new chat removes safety messages and support links', function () {
    Livewire::actingAs(User::factory()->create())->test('chatbot')
        ->set('message', 'I want to die.')
        ->call('sendMessage')
        ->assertSee('Support in Malaysia')
        ->call('newChat')
        ->assertSet('messages', [])
        ->assertDontSee('Support in Malaysia')
        ->assertSee('What would you like to explore?');

    Http::assertNothingSent();
});

test('career questions still use the AI after a safety response', function () {
    config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'test-model']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(
            'data: '.json_encode(['candidates' => [[
                'content' => ['parts' => [['text' => 'Explore your IT interests.']]],
                'finishReason' => 'STOP',
            ]]])."\n\n",
            200,
            ['Content-Type' => 'text/event-stream'],
        ),
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')
        ->set('message', 'I want to die.')->call('sendMessage')
        ->set('message', 'What do the RIASEC categories mean?')->call('sendMessage')
        ->assertSet('isGenerating', true);

    ob_start(static fn (string $output): string => '');

    try {
        $chat->call('generateResponse');
    } finally {
        ob_end_flush();
    }

    $chat->assertHasNoErrors()->assertSee('Explore your IT interests.')->assertSee('Support in Malaysia');
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => str_contains($request['systemInstruction']['parts'][0]['text'], 'Safety takes priority')
        && json_decode($request['systemInstruction']['parts'][2]['text'], true)['safety_resources'][1]['phone'] === '15555');
});
