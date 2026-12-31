<?php

use App\Models\Attempt;
use App\Models\Career;
use App\Models\Information;
use App\Models\OIP;
use App\Models\Recommendation;
use App\Models\SFIP60;
use App\Models\User;
use App\Services\GeminiService;
use Database\Seeders\CareerSeeder;
use Database\Seeders\InformationSeeder;
use Database\Seeders\MapSeeder;
use Database\Seeders\OIPSeeder;
use Database\Seeders\SFIP60Seeder;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config([
        'services.gemini.key' => 'gemini-test-key',
        'services.gemini.model' => 'gemini-test-model',
        'services.gemini.fallback_model' => null,
        'services.gemini.max_output_tokens' => 512,
    ]);

    Http::preventStrayRequests();
});

/**
 * @param  list<array<string, mixed>>  $events
 */
function geminiStreamBody(array $events, string $lineEnding = "\n"): string
{
    return implode('', array_map(
        fn (array $event): string => 'data: '.json_encode($event, JSON_THROW_ON_ERROR).$lineEnding.$lineEnding,
        $events,
    ));
}

/**
 * @return array<string, mixed>
 */
function geminiReplyEvent(string $reply, ?string $finishReason = 'STOP'): array
{
    $candidate = ['content' => ['parts' => [['text' => $reply]]]];

    if ($finishReason !== null) {
        $candidate['finishReason'] = $finishReason;
    }

    return ['candidates' => [$candidate]];
}

function fakeGeminiReply(string $reply): void
{
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => fn (Request $request): PromiseInterface => Http::response(
            geminiStreamBody([geminiReplyEvent($reply)]), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);
}

/**
 * @return list<array<string, mixed>>
 */
function receiveStreamedChatReply(Testable $chat): array
{
    $frames = [];
    ob_start(function (string $output) use (&$frames): string {
        if ($output !== '') {
            $frames[] = json_decode($output, true, flags: JSON_THROW_ON_ERROR)['body'];
        }

        return '';
    });

    try {
        $chat->call('generateResponse');
    } finally {
        ob_end_flush();
    }

    return $frames;
}

/**
 * @param  array{R: int, I: int, A: int, S: int, E: int, C: int}  $categoryScores
 */
function submitChatbotAssessment(Attempt $attempt, array $categoryScores): void
{
    $answers = [];

    foreach (SFIP60::orderBy('id')->get() as $question) {
        $answer = min(4, $categoryScores[$question->riasec_type]);
        $answers[$question->id] = (string) $answer;
        $categoryScores[$question->riasec_type] -= $answer;
    }

    Livewire::actingAs($attempt->user)->test('take-assessment', ['attempt' => $attempt])
        ->set('answers', $answers)->call('submitAssessment')->assertHasNoErrors();
}

test('guests must log in to open the chatbot page', function () {
    $this->get('/chatbot')->assertRedirect(route('login'));
});

test('users can open the chatbot from the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('chatbot'))
        ->assertSee('ITPath Chatbot')
        ->assertSee('Message')
        ->assertSee(route('dashboard'), false);
    $this->get(route('dashboard'))->assertSee(route('chatbot'), false);
});

test('chat requests use the current sections and career details displayed on More Information', function () {
    $this->seed([CareerSeeder::class, OIPSeeder::class, MapSeeder::class, InformationSeeder::class]);
    $career = Career::where('onet_soc_code', '15-1252.00')->firstOrFail();
    $career->update(['description' => 'Build applications and maintain existing software.']);
    $section = Information::where('slug', 'understanding-results')->firstOrFail();
    $section->update(['body' => 'Compare all six interests when exploring careers.']);
    fakeGeminiReply('Software Developers build applications and maintain existing software.');

    app(GeminiService::class)->chat('What does a software developer do?');

    $reference = json_decode(Http::recorded()[0][0]['systemInstruction']['parts'][3]['text'], true)['more_information'];
    expect($reference['sections'])->toHaveCount(3);
    expect(collect($reference['sections'])->firstWhere('slug', 'understanding-results')['body'])
        ->toBe('Compare all six interests when exploring careers.');
    expect($reference['careers'])->toHaveCount(23);
    foreach ($reference['careers'] as $entry) {
        expect($entry['learning_guide']['skills'])->not->toBeEmpty()
            ->and($entry['learning_guide']['example_tools'])->not->toBeEmpty();
    }

    $softwareDeveloper = collect($reference['careers'])->firstWhere('onet_soc_code', '15-1252.00');
    expect($softwareDeveloper['learning_guide']['skills'])->toContain('API design')
        ->and($softwareDeveloper['learning_guide']['example_tools'])->toContain('Git');
    expect($softwareDeveloper)->toMatchArray([
        'name' => 'Software Developers',
        'job_scope' => 'Build applications and maintain existing software.',
        'emasco_code' => '2512-01',
        'emasco_title' => 'Software Developer',
        'emasco_url' => 'https://emasco.mohr.gov.my/masco/2512-01',
    ]);
    expect(collect($reference['careers'])->firstWhere('onet_soc_code', '15-1255.01'))->toMatchArray([
        'name' => 'Video Game Designers',
        'emasco_code' => '2542-01',
        'emasco_title' => 'Game Designer (Digital)',
        'interest_profile' => ['R' => 2.77, 'I' => 4.15, 'A' => 6.38, 'S' => 2.30, 'E' => 3.92, 'C' => 3.85],
    ]);
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('information'))
        ->assertSee($softwareDeveloper['job_scope'])
        ->assertSee('Compare all six interests when exploring careers.');

    $career->update(['description' => 'Review requirements and improve application reliability.']);
    $section->update(['body' => 'Updated guidance for interpreting saved results.']);

    app(GeminiService::class)->chat('What is the updated guidance?');

    $updatedReference = json_decode(Http::recorded()[1][0]['systemInstruction']['parts'][3]['text'], true)['more_information'];
    expect(collect($updatedReference['sections'])->firstWhere('slug', 'understanding-results')['body'])
        ->toBe('Updated guidance for interpreting saved results.');
    expect(collect($updatedReference['careers'])->firstWhere('onet_soc_code', '15-1252.00')['job_scope'])
        ->toBe('Review requirements and improve application reliability.');
    Http::assertSentCount(2);
});

test('submitting a question displays it before requesting the streamed answer', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test('chatbot')
        ->set('message', '  Which IT career should I explore?  ')
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->assertSet('messages', [['role' => 'user', 'content' => 'Which IT career should I explore?']])
        ->assertSet('pendingMessage', 'Which IT career should I explore?')
        ->assertSet('isGenerating', true)
        ->assertSet('message', '')
        ->assertSee('wire:stream="chat-reply"', false)
        ->assertSee('Receiving a reply from ITPath assistant...')
        ->assertJs('$wire.generateResponse()')
        ->assertDispatched('chat-updated');

    Http::assertNothingSent();
});

test('sending a message displays the Gemini reply and clears the composer', function () {
    $user = User::factory()->create();
    fakeGeminiReply('Explore software development or cybersecurity.');
    $chat = Livewire::actingAs($user)->test('chatbot')
        ->set('message', 'Which IT career should I explore?')
        ->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors()
        ->assertSeeInOrder(['Which IT career should I explore?', 'Explore software development or cybersecurity.'])
        ->assertSet('messages', [
            ['role' => 'user', 'content' => 'Which IT career should I explore?'],
            ['role' => 'assistant', 'content' => 'Explore software development or cybersecurity.'],
        ])
        ->assertSet('isGenerating', false)
        ->assertSet('pendingMessage', null)
        ->assertSet('message', '')
        ->assertDontSee('gemini-test-key');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->hasHeader('x-goog-api-key', 'gemini-test-key')
        && $request->hasHeader('Accept', 'text/event-stream')
        && $request['generationConfig'] === ['maxOutputTokens' => 512, 'thinkingConfig' => ['thinkingLevel' => 'low']]
        && str_contains($request['systemInstruction']['parts'][0]['text'], 'Do not invent RIASEC scores or recommendations.')
        && $request['contents'] === [['role' => 'user', 'parts' => [['text' => 'Which IT career should I explore?']]]]);
    Http::assertSentCount(1);
});

test('follow up questions send the conversation history in order', function () {
    $user = User::factory()->create();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::sequence()
            ->push(geminiStreamBody([geminiReplyEvent('RIASEC describes six interest categories.')]), 200, ['Content-Type' => 'text/event-stream'])
            ->push(geminiStreamBody([geminiReplyEvent('Start with a programming language.')]), 200, ['Content-Type' => 'text/event-stream']),
    ]);
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'Explain RIASEC.')->call('sendMessage');
    receiveStreamedChatReply($chat);

    $chat->set('message', 'What skills should I learn next?')->call('sendMessage');
    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors()->assertSet('messages', [
        ['role' => 'user', 'content' => 'Explain RIASEC.'],
        ['role' => 'assistant', 'content' => 'RIASEC describes six interest categories.'],
        ['role' => 'user', 'content' => 'What skills should I learn next?'],
        ['role' => 'assistant', 'content' => 'Start with a programming language.'],
    ]);
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request['contents'] === [
        ['role' => 'user', 'parts' => [['text' => 'Explain RIASEC.']]],
        ['role' => 'model', 'parts' => [['text' => 'RIASEC describes six interest categories.']]],
        ['role' => 'user', 'parts' => [['text' => 'What skills should I learn next?']]],
    ]);
});

test('invalid messages show feedback without adding conversation entries', function (string $message, string $rule, string $feedback) {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test('chatbot')->set('message', $message)->call('sendMessage')
        ->assertHasErrors(['message' => $rule])->assertSee($feedback)->assertSet('messages', [])->assertSet('isGenerating', false);

    Http::assertNothingSent();
})->with([
    'an empty message' => ['', 'required', 'Type a message before sending.'],
    'a whitespace only message' => [" \n\t ", 'required', 'Type a message before sending.'],
    'a message over the length limit' => [str_repeat('a', 2001), 'max', 'Keep your message within 2,000 characters.'],
]);

test('suggested prompts populate the composer and clear validation feedback', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test('chatbot')->call('sendMessage')->call('usePrompt', 0)
        ->assertSet('message', 'What do the RIASEC categories mean?')->assertSet('messages', [])->assertHasNoErrors();
});

test('unknown suggested prompts are rejected', function () {
    Livewire::actingAs(User::factory()->create())->test('chatbot')->call('usePrompt', 99)->assertNotFound();
});

test('signed out users cannot submit messages from an already open chat', function () {
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'A question after signing out');
    auth()->logout();

    $chat->call('sendMessage')->assertForbidden();

    Http::assertNothingSent();
});

test('a new chat clears the conversation draft and errors', function () {
    fakeGeminiReply('Tell me about your interests.');
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'My first message')->call('sendMessage');
    receiveStreamedChatReply($chat);

    $chat->set('message', str_repeat('a', 2001))->call('sendMessage')->call('newChat')
        ->assertSet('messages', [])->assertSet('message', '')->assertHasNoErrors()
        ->assertDontSee('My first message')->assertSee('What would you like to explore?');

    Http::assertSentCount(1);
});

test('user messages and streamed assistant replies are escaped', function () {
    $message = '<script>alert("test")</script>';
    $reply = '<img src=x onerror=alert("reply")>';
    fakeGeminiReply($reply);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', $message)->call('sendMessage');

    $frames = receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors()->assertSee($message)->assertDontSee($message, false)->assertSee($reply)->assertDontSee($reply, false);
    expect(array_column($frames, 'content'))->toBe(['', e($reply)]);
    Http::assertSentCount(1);
});

test('conversation entries cannot be forged through public property updates', function () {
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot');

    expect(fn () => $chat->set('messages', [['role' => 'assistant', 'content' => 'Forged reply']]))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

test('starting a separate chat page does not expose another conversations messages', function () {
    fakeGeminiReply('A private reply.');
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'Private conversation text')->call('sendMessage');
    receiveStreamedChatReply($chat);

    Livewire::actingAs(User::factory()->create())->test('chatbot')
        ->assertSet('messages', [])->assertDontSee('Private conversation text')->assertDontSee('A private reply.');

    Http::assertSentCount(1);
});

test('Gemini text parts are displayed without internal thoughts', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([['candidates' => [[
                'content' => ['parts' => [
                    ['thought' => true, 'text' => 'Internal reasoning'],
                    ['text' => 'Explore your interests. '],
                    ['inlineData' => ['data' => 'ignored']],
                    ['text' => 'Build a small project.'],
                ]],
                'finishReason' => 'STOP',
            ]]]]), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'How do I begin?')->call('sendMessage');

    $frames = receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors()->assertSee('Explore your interests. Build a small project.')->assertDontSee('Internal reasoning');
    expect(array_column($frames, 'content'))->toBe(['', 'Explore your interests. ', 'Build a small project.']);
    Http::assertSentCount(1);
});

test('failed Gemini responses preserve the conversation and draft for retry', function (string $response, int $status, string $contentType) {
    Exceptions::fake();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::sequence()
            ->push(geminiStreamBody([geminiReplyEvent('Explore IT careers.')]), 200, ['Content-Type' => 'text/event-stream'])
            ->push($response, $status, ['Content-Type' => $contentType])
            ->push(geminiStreamBody([geminiReplyEvent('Try building a small application.')]), 200, ['Content-Type' => 'text/event-stream']),
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'Where should I start?')->call('sendMessage');
    receiveStreamedChatReply($chat);
    $chat->set('message', 'What project should I try?')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasErrors('chat')->assertDontSee('provider-only-debug-text')
        ->assertSet('message', 'What project should I try?')->assertSet('isGenerating', false)->assertSet('messages', [
            ['role' => 'user', 'content' => 'Where should I start?'],
            ['role' => 'assistant', 'content' => 'Explore IT careers.'],
        ]);

    $chat->call('sendMessage');
    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors()->assertSet('message', '')->assertSee('Try building a small application.');
    Exceptions::assertReported(RuntimeException::class);
    Http::assertSentCount(3);
})->with([
    'invalid credentials' => ['provider-only-debug-text', 401, 'application/json'],
    'rate limited' => ['provider-only-debug-text', 429, 'application/json'],
    'server error' => ['provider-only-debug-text', 503, 'application/json'],
    'invalid content type' => ['provider-only-debug-text', 200, 'application/json'],
    'invalid JSON event' => ["data: provider-only-debug-text\n\n", 200, 'text/event-stream'],
    'provider stream error' => ["data: {\"error\":{\"message\":\"provider-only-debug-text\"}}\n\n", 200, 'text/event-stream'],
    'empty reply' => ["data: {\"candidates\":[{\"finishReason\":\"STOP\"}]}\n\n", 200, 'text/event-stream'],
    'blank reply' => ["data: {\"candidates\":[{\"content\":{\"parts\":[{\"text\":\"   \"}]},\"finishReason\":\"STOP\"}]}\n\n", 200, 'text/event-stream'],
]);

test('a Gemini connection failure leaves the message ready to retry', function () {
    Exceptions::fake();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::failedConnection(),
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'Help me explore IT careers.')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasErrors('chat')->assertSee('The assistant could not respond in time.')
        ->assertSet('message', 'Help me explore IT careers.')->assertSet('messages', [])->assertSet('isGenerating', false);
    Exceptions::assertReported(ConnectionException::class);
    Http::assertSentCount(1);
});

test('Gemini requests enable streaming and stay below the PHP execution limit', function () {
    $requestOptions = [];
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => function (Request $request, array $options) use (&$requestOptions): PromiseInterface {
            $requestOptions = $options;

            return Http::response(geminiStreamBody([geminiReplyEvent('Try a small IT project.')]), 200, ['Content-Type' => 'text/event-stream']);
        },
    ]);

    expect(app(GeminiService::class)->chat('Where do I begin?'))->toBe('Try a small IT project.');

    expect($requestOptions)->toMatchArray(['connect_timeout' => 3, 'read_timeout' => 5, 'stream' => true]);
    expect($requestOptions['timeout'])->toBeGreaterThan(0)->toBeLessThanOrEqual(20);
    Http::assertSentCount(1);
});

test('a missing Gemini key shows feedback without sending a request', function () {
    config(['services.gemini.key' => null]);
    Exceptions::fake();
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'My question')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasErrors('chat')->assertSet('message', 'My question')->assertSet('messages', [])->assertSet('isGenerating', false);
    Exceptions::assertReported(RuntimeException::class);
    Http::assertNothingSent();
});

test('slow answers stream in order with different SSE line endings', function (string $lineEnding) {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([geminiReplyEvent('First ', null), geminiReplyEvent('second')], $lineEnding), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'My question')->call('sendMessage');

    $frames = receiveStreamedChatReply($chat);

    expect(array_column($frames, 'content'))->toBe(['', 'First ', 'second']);
    $chat->assertHasNoErrors()->assertSee('First second')->assertSet('isGenerating', false)->assertDontSee('wire:poll', false);
    Http::assertSentCount(1);
})->with(["\n", "\r\n"]);

test('a pending reply prevents duplicate submissions and suggested prompts', function () {
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot');

    $chat->set('message', 'My first question')->call('sendMessage')->set('message', 'A duplicate request')
        ->call('sendMessage')->call('usePrompt', 0)
        ->assertSet('pendingMessage', 'My first question')
        ->assertSet('messages', [['role' => 'user', 'content' => 'My first question']]);

    Http::assertNothingSent();
});

test('an interrupted stream preserves the visible partial answer and enables follow up', function () {
    Exceptions::fake();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([geminiReplyEvent('Start with a small project.', null)]), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'How do I begin?')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasErrors('chat')->assertSee('The reply stopped early. You can ask the assistant to continue.')
        ->assertSet('messages', [
            ['role' => 'user', 'content' => 'How do I begin?'],
            ['role' => 'assistant', 'content' => 'Start with a small project.'],
        ])->assertSet('isGenerating', false)->assertSet('pendingMessage', null);
    Exceptions::assertReported(RuntimeException::class);
    Http::assertSentCount(1);
});

test('failed streamed replies restore the question and stop generation', function (array $event) {
    Exceptions::fake();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([$event]), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'My question')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasErrors('chat')->assertSet('message', 'My question')->assertSet('messages', [])
        ->assertSet('isGenerating', false)->assertSet('pendingMessage', null);
    Exceptions::assertReported(RuntimeException::class);
    Http::assertSentCount(1);
})->with([
    'blocked prompt' => [['promptFeedback' => ['blockReason' => 'SAFETY']]],
    'blocked answer' => [['candidates' => [['finishReason' => 'SAFETY']]]],
    'incomplete generation' => [['candidates' => [['finishReason' => 'OTHER']]]],
    'no answer within token budget' => [['candidates' => [['finishReason' => 'MAX_TOKENS']]]],
    'malformed content' => [['candidates' => [['content' => ['parts' => 'invalid'], 'finishReason' => 'STOP']]]],
]);

test('generation without a submitted question does not contact Gemini', function () {
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot');

    expect(receiveStreamedChatReply($chat))->toBe([]);
    $chat->assertSet('messages', [])->assertSet('isGenerating', false);
    Http::assertNothingSent();
});

test('starting a new chat clears the pending question and prevents delayed generation', function () {
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')
        ->set('message', 'My old question')->call('sendMessage')->call('newChat');

    expect(receiveStreamedChatReply($chat))->toBe([]);
    $chat->assertHasNoErrors()->assertSet('isGenerating', false)->assertSet('pendingMessage', null)
        ->assertSet('messages', [])->assertSet('message', '')->assertDontSee('Receiving a reply');
    Http::assertNothingSent();
});

test('pending request details cannot be changed from the browser', function (string $property, string|bool $value) {
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot');

    expect(fn () => $chat->set($property, $value))->toThrow(CannotUpdateLockedPropertyException::class);

    Http::assertNothingSent();
})->with([
    ['isGenerating', true],
    ['pendingMessage', 'A forged question'],
    ['streamedReply', 'A forged reply'],
    ['replyWasTruncated', true],
]);

test('signed out users cannot generate a reply from a previously opened chat', function () {
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'My question')->call('sendMessage');
    auth()->logout();

    $chat->call('generateResponse')->assertForbidden();

    Http::assertNothingSent();
});

test('replies reaching the token limit keep their text and show a continuation hint', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([geminiReplyEvent('Here are the first steps.', 'MAX_TOKENS')]), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'Explain my next steps.')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors()->assertSee('Here are the first steps.')->assertSet('replyWasTruncated', true)
        ->assertSee('This reply reached its length limit.');
    Http::assertSentCount(1);
});

test('the synchronous Gemini service method collects the streaming response', function () {
    fakeGeminiReply('RIASEC describes career interests.');

    expect(app(GeminiService::class)->chat('What is RIASEC?'))->toBe('RIASEC describes career interests.');

    Http::assertSentCount(1);
});

test('Gemini replies stream progressively to the chat page', function () {
    $first = geminiStreamBody([geminiReplyEvent('First ', null)]);
    $body = Utils::streamFor($first.geminiStreamBody([geminiReplyEvent(str_repeat('Last.', 500))]));
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response($body, 200, ['Content-Type' => 'text/event-stream']),
    ]);

    $chunks = app(GeminiService::class)->streamChat('My question');
    expect($chunks->current())->toBe('First ');
    expect($body->eof())->toBeFalse();
    $chunks->next();
    expect($chunks->current())->toBe(str_repeat('Last.', 500));
    $chunks->next();
    expect($chunks->getReturn())->toBe('STOP');
    expect($body->isReadable())->toBeFalse();

    Http::assertSentCount(1);
});

test('the final stream event is read without a trailing blank line', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response(
            rtrim(geminiStreamBody([geminiReplyEvent('Final answer.')])), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);

    expect(app(GeminiService::class)->chat('My question'))->toBe('Final answer.');

    Http::assertSentCount(1);
});

test('stream events may contain comments and multiple data lines', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response(
            ": heartbeat\nevent: message\ndata: {\"candidates\":\ndata: [{\"content\":{\"parts\":[{\"text\":\"Hello\"}]},\"finishReason\":\"STOP\"}]}\n\n",
            200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);

    expect(app(GeminiService::class)->chat('My question'))->toBe('Hello');

    Http::assertSentCount(1);
});

test('completed streams accept a done marker without generating extra messages', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([geminiReplyEvent('Hello')])."data: [DONE]\n\n", 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);

    expect(app(GeminiService::class)->chat('My question'))->toBe('Hello');

    Http::assertSentCount(1);
});

test('stream resources close when a provider sends an error event', function () {
    $body = Utils::streamFor("data: {\"error\":{\"message\":\"private provider details\"}}\n\n");
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response($body, 200, ['Content-Type' => 'text/event-stream']),
    ]);

    expect(fn () => app(GeminiService::class)->chat('My question'))->toThrow(RuntimeException::class, 'Gemini could not answer this message.');
    expect($body->isReadable())->toBeFalse();
    Http::assertSentCount(1);
});

test('Gemini receives the signed in students six saved scores and high point code', function () {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($attempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    fakeGeminiReply('Your scores show your career interests.');
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'What are my RIASEC scores?')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors();
    Http::assertSent(fn (Request $request): bool => json_decode($request['systemInstruction']['parts'][1]['text'] ?? 'null', true) === [
        'student_assessment' => [
            'attempt_id' => $attempt->id,
            'max_score_per_category' => 40,
            'scores' => ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30],
            'high_point_code' => 'RAC',
            'recommendations' => [],
        ],
    ]);
});

test('chat uses the latest completed result rather than a newer draft or an attempt without scores', function () {
    $this->seed(SFIP60Seeder::class);
    $this->freezeTime();
    $user = User::factory()->create();
    $latestCompletion = Attempt::factory()->for($user)->create();
    $higherId = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($higherId, ['R' => 40, 'I' => 40, 'A' => 40, 'S' => 40, 'E' => 40, 'C' => 40]);
    $this->travel(1)->minutes();
    submitChatbotAssessment($latestCompletion, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    $this->travel(1)->minutes();
    $draft = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($draft, ['R' => 40, 'I' => 40, 'A' => 40, 'S' => 40, 'E' => 40, 'C' => 40]);
    $draft->refresh()->update(['status' => 'in_progress']);
    Attempt::factory()->for($user)->create(['status' => 'completed', 'completed_at' => now()->addHour()]);
    fakeGeminiReply('I can explain your latest scores.');
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'What is my latest result?')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors();
    Http::assertSent(fn (Request $request): bool => json_decode($request['systemInstruction']['parts'][1]['text'], true)['student_assessment'] === [
        'attempt_id' => $latestCompletion->id,
        'max_score_per_category' => 40,
        'scores' => ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30],
        'high_point_code' => 'RAC',
        'recommendations' => [],
    ]);
});

test('equally recent results use the higher attempt id and zero scores remain available', function () {
    $this->seed(SFIP60Seeder::class);
    $this->freezeTime();
    $user = User::factory()->create();
    $firstAttempt = Attempt::factory()->for($user)->create();
    $secondAttempt = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($firstAttempt, ['R' => 40, 'I' => 40, 'A' => 40, 'S' => 40, 'E' => 40, 'C' => 40]);
    submitChatbotAssessment($secondAttempt, ['R' => 0, 'I' => 0, 'A' => 0, 'S' => 0, 'E' => 0, 'C' => 0]);
    fakeGeminiReply('Your saved scores are all zero.');
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'Are my results available?')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors();
    Http::assertSent(fn (Request $request): bool => json_decode($request['systemInstruction']['parts'][1]['text'], true)['student_assessment'] === [
        'attempt_id' => $secondAttempt->id,
        'max_score_per_category' => 40,
        'scores' => ['R' => 0, 'I' => 0, 'A' => 0, 'S' => 0, 'E' => 0, 'C' => 0],
        'high_point_code' => 'RIA',
        'recommendations' => [],
    ]);
});

test('a newer result belonging to another student is never included in the chat request', function () {
    $this->seed(SFIP60Seeder::class);
    $this->freezeTime();
    $user = User::factory()->create();
    $ownAttempt = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($ownAttempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    $this->travel(1)->minutes();
    $otherAttempt = Attempt::factory()->create();
    submitChatbotAssessment($otherAttempt, ['R' => 40, 'I' => 40, 'A' => 40, 'S' => 40, 'E' => 40, 'C' => 40]);
    fakeGeminiReply('I can explain your saved scores.');
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'What are my scores?')->call('sendMessage');

    receiveStreamedChatReply($chat);

    Http::assertSent(fn (Request $request): bool => json_decode($request['systemInstruction']['parts'][1]['text'], true)['student_assessment']['attempt_id'] === $ownAttempt->id);
    Http::assertNotSent(fn (Request $request): bool => json_decode($request['systemInstruction']['parts'][1]['text'], true)['student_assessment']['attempt_id'] === $otherAttempt->id);
});

test('students without completed results receive no profile even when another student has scores', function () {
    $this->seed([SFIP60Seeder::class, CareerSeeder::class, OIPSeeder::class]);
    $otherAttempt = Attempt::factory()->create();
    submitChatbotAssessment($otherAttempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    $user = User::factory()->create();
    Attempt::factory()->for($user)->create();
    fakeGeminiReply('Complete an assessment to get your saved profile.');
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'What are my scores?')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors();
    Http::assertSent(fn (Request $request): bool => json_decode($request['systemInstruction']['parts'][1]['text'], true) === ['student_assessment' => null]);
});

test('assessment context refreshes after the chat opens and between follow up questions', function () {
    $this->seed(SFIP60Seeder::class);
    $this->freezeTime();
    $user = User::factory()->create();
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'What are my scores?')->call('sendMessage');
    $firstAttempt = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($firstAttempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    fakeGeminiReply('I can explain your current profile.');
    receiveStreamedChatReply($chat);
    $this->travel(1)->minutes();
    $secondAttempt = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($secondAttempt, ['R' => 20, 'I' => 20, 'A' => 20, 'S' => 20, 'E' => 20, 'C' => 20]);

    $chat->set('message', 'Check my latest assessment again.')->call('sendMessage');
    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors();
    expect(Http::recorded()->map(fn (array $pair): int => json_decode($pair[0]['systemInstruction']['parts'][1]['text'], true)['student_assessment']['attempt_id'])->all())
        ->toBe([$firstAttempt->id, $secondAttempt->id]);
    Http::assertSentCount(2);
});

test('transient primary model failures stream a reply from the fallback', function (int $status) {
    config(['services.gemini.fallback_model' => 'gemini-test-fallback']);
    Sleep::fake();
    $optionsByModel = [];
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => function (Request $request, array $options) use (&$optionsByModel, $status): PromiseInterface {
            $optionsByModel['primary'] = $options;

            return Http::response(['error' => ['message' => 'Temporary provider error']], $status);
        },
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-fallback:streamGenerateContent?alt=sse' => function (Request $request, array $options) use (&$optionsByModel): PromiseInterface {
            $optionsByModel['fallback'] = $options;

            return Http::response(geminiStreamBody([geminiReplyEvent('Here is your answer.')]), 200, ['Content-Type' => 'text/event-stream']);
        },
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'My question')->call('sendMessage');

    $frames = receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors()->assertSee('Here is your answer.')->assertSet('isGenerating', false);
    expect(array_column($frames, 'content'))->toBe(['', 'Here is your answer.']);
    expect($optionsByModel['primary']['timeout'])->toBeGreaterThan(0)->toBeLessThanOrEqual(8);
    expect($optionsByModel['fallback']['timeout'])->toBeGreaterThan(0)->toBeLessThanOrEqual(20);
    Http::assertSentCount(2);
    Sleep::assertSleptTimes(1);
})->with([500, 502, 503, 504]);

test('a connection failure before output can recover through the fallback', function () {
    config(['services.gemini.fallback_model' => 'gemini-test-fallback']);
    Sleep::fake();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::failedConnection(),
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-fallback:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([geminiReplyEvent('A recovered answer.')]), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);

    expect(app(GeminiService::class)->chat('My question'))->toBe('A recovered answer.');

    Http::assertSentCount(2);
    Sleep::assertSleptTimes(1);
});

test('a socket read timeout before the first text chunk can use the fallback', function () {
    config(['services.gemini.fallback_model' => 'gemini-test-fallback']);
    Sleep::fake();
    $body = FnStream::decorate(Utils::streamFor('pending'), [
        'read' => fn (int $length): string => throw new RuntimeException('Unable to read from stream'),
        'getMetadata' => fn (?string $key = null): mixed => $key === 'timed_out' ? true : [],
    ]);
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response($body, 200, ['Content-Type' => 'text/event-stream']),
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-fallback:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([geminiReplyEvent('The fallback answered.')]), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);

    expect(app(GeminiService::class)->chat('My question'))->toBe('The fallback answered.');

    Http::assertSentCount(2);
    Sleep::assertSleptTimes(1);
});

test('client and quota errors do not trigger additional model requests', function (int $status) {
    config(['services.gemini.fallback_model' => 'gemini-test-fallback']);
    Exceptions::fake();
    Sleep::fake();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response(['error' => ['message' => 'private provider details']], $status),
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'My question')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasErrors('chat')->assertSet('message', 'My question')->assertSet('messages', [])->assertDontSee('private provider details');

    if ($status === 429) {
        $chat->assertSee('The assistant has reached its usage limit. Please try again later.');
    }

    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getCode() === $status);
    Http::assertSentCount(1);
    Sleep::assertNeverSlept();
})->with([400, 401, 403, 429]);

test('an outage affecting both models shows a busy message and preserves the draft', function () {
    config(['services.gemini.fallback_model' => 'gemini-test-fallback']);
    Exceptions::fake();
    Sleep::fake();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response([], 503),
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-fallback:streamGenerateContent?alt=sse' => Http::response([], 503),
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'My question')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasErrors('chat')->assertSee('The AI service is busy right now. Please try again shortly.')
        ->assertSet('message', 'My question')->assertSet('messages', [])->assertSet('isGenerating', false);
    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getCode() === 503);
    Http::assertSentCount(2);
    Sleep::assertSleptTimes(1);
});

test('an error after visible text never restarts the reply on another model', function () {
    config(['services.gemini.fallback_model' => 'gemini-test-fallback']);
    Exceptions::fake();
    Sleep::fake();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([geminiReplyEvent('The visible partial answer.', null), ['error' => ['code' => 503]]]), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);
    $chat = Livewire::actingAs(User::factory()->create())->test('chatbot')->set('message', 'My question')->call('sendMessage');

    $frames = receiveStreamedChatReply($chat);

    expect(array_column($frames, 'content'))->toBe(['', 'The visible partial answer.']);
    $chat->assertHasErrors('chat')->assertSee('The reply stopped early.')
        ->assertSet('messages', [
            ['role' => 'user', 'content' => 'My question'],
            ['role' => 'assistant', 'content' => 'The visible partial answer.'],
        ]);
    Http::assertSentCount(1);
    Sleep::assertNeverSlept();
});

test('a transient stream error before any answer can recover through the fallback', function () {
    config(['services.gemini.fallback_model' => 'gemini-test-fallback']);
    Sleep::fake();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([['error' => ['code' => 503]]]), 200, ['Content-Type' => 'text/event-stream'],
        ),
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-fallback:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([geminiReplyEvent('A complete answer.')]), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);

    expect(app(GeminiService::class)->chat('My question'))->toBe('A complete answer.');

    Http::assertSentCount(2);
    Sleep::assertSleptTimes(1);
});

test('an empty or identical fallback does not cause a request loop', function (string $fallback) {
    config(['services.gemini.fallback_model' => $fallback]);
    Sleep::fake();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response([], 503),
    ]);

    expect(fn () => app(GeminiService::class)->chat('My question'))->toThrow(RuntimeException::class);

    Http::assertSentCount(1);
    Sleep::assertNeverSlept();
})->with(['', 'gemini-test-model']);

test('fallback requests retain the same verified student profile and chat history', function () {
    $this->seed([SFIP60Seeder::class, CareerSeeder::class, OIPSeeder::class]);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($attempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    config(['services.gemini.fallback_model' => 'gemini-test-fallback']);
    Sleep::fake();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:streamGenerateContent?alt=sse' => Http::response([], 503),
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-fallback:streamGenerateContent?alt=sse' => Http::response(
            geminiStreamBody([geminiReplyEvent('Your saved code is RAC.')]), 200, ['Content-Type' => 'text/event-stream'],
        ),
    ]);
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'What is my code?')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors()->assertSee('Your saved code is RAC.');
    $requests = Http::recorded()->map(fn (array $pair): array => $pair[0]->data())->all();
    expect($requests[1])->toBe($requests[0]);
    $assessment = json_decode($requests[1]['systemInstruction']['parts'][1]['text'], true)['student_assessment'];
    expect($assessment)->toMatchArray([
        'attempt_id' => $attempt->id,
        'max_score_per_category' => 40,
        'scores' => ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30],
        'high_point_code' => 'RAC',
    ]);
    expect(array_column($assessment['recommendations'], 'career_name'))
        ->toBe(['Video Game Designers', 'Web and Digital Interface Designers', 'Computer Programmers']);
    Http::assertSentCount(2);
    Sleep::assertSleptTimes(1);
});

test('the chatbot receives the same three ranked careers and saved fit data shown on the result page', function () {
    $this->seed([SFIP60Seeder::class, CareerSeeder::class, OIPSeeder::class, MapSeeder::class]);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($attempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    fakeGeminiReply('Your saved recommendations are Video Game Designers, Web and Digital Interface Designers, and Computer Programmers.');
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'Which careers does my result recommend?')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors();
    Http::assertSentCount(1);
    $assessment = json_decode(Http::recorded()[0][0]['systemInstruction']['parts'][1]['text'], true)['student_assessment'];
    expect(array_column($assessment['recommendations'], 'career_name'))
        ->toBe(['Video Game Designers', 'Web and Digital Interface Designers', 'Computer Programmers']);
    expect(array_column($assessment['recommendations'], 'rank'))->toBe([1, 2, 3]);
    expect($assessment['recommendations'][0])->toBe([
        'rank' => 1,
        'career_name' => 'Video Game Designers',
        'correlation_score' => (float) Recommendation::where('attempt_id', $attempt->id)->where('rank', 1)->value('correlation_score'),
        'fit_category' => 'Good Fit',
        'onet_soc_code' => '15-1255.01',
        'emasco_code' => '2542-01',
        'emasco_title' => 'Game Designer (Digital)',
        'career_interest_profile' => ['R' => 2.77, 'I' => 4.15, 'A' => 6.38, 'S' => 2.30, 'E' => 3.92, 'C' => 3.85],
    ]);
    $this->get(route('assessment.result', $attempt))
        ->assertSeeInOrder(['Video Game Designers', 'Web and Digital Interface Designers', 'Computer Programmers']);
});

test('a latest result without matches never receives recommendations from older attempts or another student', function () {
    $this->seed([SFIP60Seeder::class, CareerSeeder::class, OIPSeeder::class]);
    $this->freezeTime();
    $user = User::factory()->create();
    $olderAttempt = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($olderAttempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    fakeGeminiReply('I can explain the recommendations saved with your current result.');
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'What are my recommended careers?')->call('sendMessage');
    receiveStreamedChatReply($chat);
    $this->travel(1)->minutes();
    $latestAttempt = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($latestAttempt, ['R' => 20, 'I' => 20, 'A' => 20, 'S' => 20, 'E' => 20, 'C' => 20]);
    $this->travel(1)->minutes();
    $otherAttempt = Attempt::factory()->create();
    submitChatbotAssessment($otherAttempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    $this->actingAs($user);

    $chat->set('message', 'Check my recommendations again.')->call('sendMessage');
    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors();
    Http::assertSentCount(2);
    $assessments = Http::recorded()->map(fn (array $pair): array => json_decode($pair[0]['systemInstruction']['parts'][1]['text'], true)['student_assessment'])->all();
    expect(array_column($assessments[0]['recommendations'], 'career_name'))
        ->toBe(['Video Game Designers', 'Web and Digital Interface Designers', 'Computer Programmers']);
    expect($assessments[1]['attempt_id'])->toBe($latestAttempt->id);
    expect($assessments[1]['recommendations'])->toBe([]);
});

test('saved recommendations remain available when supplementary career profiles and mappings are missing', function () {
    $this->seed([SFIP60Seeder::class, CareerSeeder::class, OIPSeeder::class]);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($attempt, ['R' => 29, 'I' => 27, 'A' => 32, 'S' => 24, 'E' => 22, 'C' => 30]);
    OIP::query()->delete();
    fakeGeminiReply('Your saved recommendations are still available.');
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'Explain my saved recommendations.')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors();
    Http::assertSentCount(1);
    $recommendations = json_decode(Http::recorded()[0][0]['systemInstruction']['parts'][1]['text'], true)['student_assessment']['recommendations'];
    expect(array_column($recommendations, 'career_name'))
        ->toBe(['Video Game Designers', 'Web and Digital Interface Designers', 'Computer Programmers']);
    expect(array_column($recommendations, 'career_interest_profile'))->toBe([null, null, null]);
    expect(array_column($recommendations, 'emasco_code'))->toBe([null, null, null]);
    expect(array_column($recommendations, 'emasco_title'))->toBe([null, null, null]);
    $this->assertDatabaseCount('recommendations', 23);
});

test('an ASE profile with only negative career correlations sends no suitable recommendations to the chatbot', function () {
    $this->seed([SFIP60Seeder::class, CareerSeeder::class, OIPSeeder::class]);
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for($user)->create();
    submitChatbotAssessment($attempt, ['R' => 0, 'I' => 0, 'A' => 10, 'S' => 40, 'E' => 20, 'C' => 0]);
    fakeGeminiReply('No suitable career recommendations are available for your saved result.');
    $chat = Livewire::actingAs($user)->test('chatbot')->set('message', 'Which careers does my ASE result recommend?')->call('sendMessage');

    receiveStreamedChatReply($chat);

    $chat->assertHasNoErrors();
    Http::assertSent(fn (Request $request): bool => json_decode($request['systemInstruction']['parts'][1]['text'], true)['student_assessment'] === [
        'attempt_id' => $attempt->id,
        'max_score_per_category' => 40,
        'scores' => ['R' => 0, 'I' => 0, 'A' => 10, 'S' => 40, 'E' => 20, 'C' => 0],
        'high_point_code' => 'ASE',
        'recommendations' => [],
    ]);
    Http::assertSentCount(1);
    $this->assertDatabaseCount('recommendations', 23);
    expect(Recommendation::where('attempt_id', $attempt->id)->pluck('fit_category')->unique()->all())->toBe(['Not Recommended']);
    $this->get(route('assessment.result', $attempt))->assertSee('No suitable career recommendations are available.');
});

it('passes the chatbot smoke test after a complete Gemini reply', function () {
    fakeGeminiReply('Software developer');

    $this->artisan('chatbot:smoke-test')->assertSuccessful();

    Http::assertSentCount(1);
});

it('fails the chatbot smoke test when the API key is missing', function () {
    config(['services.gemini.key' => null]);

    $this->artisan('chatbot:smoke-test')
        ->expectsOutput('The Gemini API key is not configured.')
        ->assertFailed();

    Http::assertNothingSent();
});

it('fails the chatbot smoke test when Gemini is unreachable', function () {
    Sleep::fake();
    Http::fake(['*' => Http::failedConnection()]);

    $this->artisan('chatbot:smoke-test')
        ->expectsOutput('Could not connect to Gemini. Check network access and try again.')
        ->assertFailed();
});
