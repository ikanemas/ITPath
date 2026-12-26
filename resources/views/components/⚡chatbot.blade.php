<?php

use App\Services\ChatSafetyService;
use App\Services\GeminiService;
use Illuminate\Http\Client\ConnectionException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('ITPath Chatbot')] class extends Component
{
    private const SUGGESTED_PROMPTS = [
        ['label' => 'Understand RIASEC', 'message' => 'What do the RIASEC categories mean?'],
        ['label' => 'Explore IT careers', 'message' => 'Help me compare different IT careers.'],
        ['label' => 'Plan my next steps', 'message' => 'How can I start building my IT skills?'],
    ];

    public string $message = '';

    /** @var list<array{role: 'user'|'assistant', content: string, safety_category?: string}> */
    #[Locked]
    public array $messages = [];

    #[Locked]
    public bool $isGenerating = false;

    #[Locked]
    public ?string $pendingMessage = null;

    #[Locked]
    public string $streamedReply = '';

    #[Locked]
    public bool $replyWasTruncated = false;

    public function mount(): void
    {
        abort_unless(auth()->check(), 403);
    }

    public function sendMessage(ChatSafetyService $safety): void
    {
        abort_unless(auth()->check(), 403);

        if ($this->isGenerating) {
            return;
        }

        $this->resetValidation();
        $this->message = trim($this->message);

        $this->validate([
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'message.required' => 'Type a message before sending.',
            'message.max' => 'Keep your message within 2,000 characters.',
        ]);

        $this->messages[] = ['role' => 'user', 'content' => $this->message];

        $dangerCategory = $safety->detect($this->message);

        if ($dangerCategory !== null) {
            $this->messages[] = [
                'role' => 'assistant',
                'content' => $safety->reply($dangerCategory),
                'safety_category' => $dangerCategory,
            ];
            $this->reset('message', 'streamedReply', 'replyWasTruncated');
            $this->dispatch('chat-updated');

            return;
        }

        $this->pendingMessage = $this->message;
        $this->isGenerating = true;
        $this->reset('message', 'streamedReply', 'replyWasTruncated');

        $this->dispatch('chat-updated');
        $this->js('$wire.generateResponse()');
    }

    public function generateResponse(GeminiService $gemini): void
    {
        abort_unless(auth()->check(), 403);

        if (! $this->isGenerating || $this->pendingMessage === null) {
            return;
        }

        try {
            $this->stream(content: '', replace: true, name: 'chat-reply');
            $latestAttempt = auth()->user()->attempts()
                ->where('status', 'completed')
                ->whereHas('result')
                ->with('result')
                ->orderByDesc('completed_at')
                ->orderByDesc('id')
                ->first();

            $chunks = $gemini->streamChat(
                $this->pendingMessage,
                array_slice($this->messages, 0, -1),
                $latestAttempt?->result,
            );

            foreach ($chunks as $chunk) {
                $this->streamedReply .= $chunk;

                $this->stream(content: e($chunk), name: 'chat-reply');
            }

            $this->replyWasTruncated = $chunks->getReturn() === 'MAX_TOKENS';
        } catch (ConnectionException|RuntimeException $exception) {
            report($exception);

            $feedback = match (true) {
                trim($this->streamedReply) !== '' => 'The reply stopped early. You can ask the assistant to continue.',
                $exception instanceof ConnectionException => 'The assistant could not respond in time. Please try sending your message again.',
                in_array($exception->getCode(), [500, 502, 503, 504], true) => 'The AI service is busy right now. Please try again shortly.',
                $exception->getCode() === 429 => 'The assistant has reached its usage limit. Please try again later.',
                default => 'The assistant is temporarily unavailable. Please try sending your message again.',
            };

            $this->addError('chat', $feedback);
        } finally {
            if (trim($this->streamedReply) !== '') {
                $this->messages[] = ['role' => 'assistant', 'content' => trim($this->streamedReply)];
            } else {
                array_pop($this->messages);
                $this->message = $this->pendingMessage;
            }

            $this->reset('isGenerating', 'pendingMessage', 'streamedReply');
            $this->dispatch('chat-updated');
        }
    }

    public function usePrompt(int $index): void
    {
        abort_unless(auth()->check(), 403);
        abort_unless(array_key_exists($index, self::SUGGESTED_PROMPTS), 404);

        if ($this->isGenerating) {
            return;
        }

        $this->message = self::SUGGESTED_PROMPTS[$index]['message'];

        $this->resetValidation();
        $this->dispatch('chat-updated');
    }

    public function newChat(): void
    {
        abort_unless(auth()->check(), 403);

        $this->reset('messages', 'message', 'isGenerating', 'pendingMessage', 'streamedReply', 'replyWasTruncated');
        $this->resetValidation();
        $this->dispatch('chat-updated');
    }

    /**
     * @return array{prompts: list<array{label: string, message: string}>, safetyResources: list<array{name: string, description: string, phone: string, phone_url: string, website: string}>}
     */
    public function with(): array
    {
        return [
            'prompts' => self::SUGGESTED_PROMPTS,
            'safetyResources' => app(ChatSafetyService::class)->resources(),
        ];
    }
};
?>

<div
    class="min-h-screen bg-slate-50 text-slate-900"
    x-data="{
        scrollObserver: null,
        init() {
            this.$nextTick(() => {
                this.scrollObserver = new MutationObserver(() => {
                    this.$refs.conversation.scrollTop = this.$refs.conversation.scrollHeight;
                });
                this.scrollObserver.observe(this.$refs.conversation, { childList: true, subtree: true, characterData: true });
            });
        },
        destroy() {
            this.scrollObserver?.disconnect();
        }
    }"
    x-on:chat-updated.window="$nextTick(() => {
        $refs.conversation.scrollTop = $refs.conversation.scrollHeight;
        $refs.composer.focus();
    })"
>
    <div class="max-w-4xl mx-auto px-4 py-6 sm:px-6 sm:py-8">
        <header class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <a class="text-sm text-slate-600 hover:text-indigo-700 focus-visible:outline-2 focus-visible:outline-indigo-600" href="{{ route('dashboard') }}">
                    &larr; Back to dashboard
                </a>

                <h1 class="text-2xl font-bold mt-2">ITPath Chatbot</h1>
                <p class="text-sm text-slate-600 mt-1">A space for your career questions.</p>
            </div>

            <button
                type="button"
                wire:click="newChat"
                wire:loading.attr="disabled"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:opacity-50"
            >
                + New chat
            </button>
        </header>

        <main class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden" aria-label="Chat conversation">
            <div class="flex items-center gap-3 border-b border-slate-200 px-5 py-4 sm:px-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5M5 4h14a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-6 3V6a2 2 0 0 1 2-2Z" />
                    </svg>
                </span>
                <div>
                    <h2 class="font-semibold">ITPath assistant</h2>
                    <p class="text-xs text-slate-500">Explore interests, careers, and skills</p>
                </div>
            </div>

            <div
                x-ref="conversation"
                role="log"
                aria-label="Messages"
                aria-live="polite"
                aria-relevant="additions text"
                tabindex="0"
                class="h-[45vh] min-h-72 overflow-y-auto p-5 sm:p-8 focus-visible:outline-2 focus-visible:outline-indigo-600"
            >
                @if ($messages === [])
                    <div class="flex h-full flex-col items-center justify-center text-center">
                        <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-2xl font-semibold text-indigo-600" aria-hidden="true">?</span>

                        <h2 class="text-xl font-semibold">What would you like to explore?</h2>
                        <p class="max-w-md mt-2 text-sm text-slate-500">Start with a career question, or choose a suggestion to fill in your message.</p>

                        <div class="grid w-full grid-cols-1 gap-3 mt-6 sm:grid-cols-3">
                            @foreach ($prompts as $index => $prompt)
                                <button
                                    type="button"
                                    wire:key="chat-prompt-{{ $index }}"
                                    wire:click="usePrompt({{ $index }})"
                                    wire:loading.attr="disabled"
                                    class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium hover:border-indigo-300 hover:bg-indigo-50 focus-visible:outline-2 focus-visible:outline-indigo-600 disabled:opacity-50"
                                >
                                    {{ $prompt['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="space-y-5">
                        @foreach ($messages as $index => $entry)
                            <div wire:key="chat-message-{{ $index }}" @class(['flex', 'justify-end' => $entry['role'] === 'user', 'justify-start' => $entry['role'] === 'assistant'])>
                                <div @class([
                                    'max-w-[85%] rounded-2xl px-4 py-3',
                                    'rounded-br-md bg-indigo-600 text-white' => $entry['role'] === 'user',
                                    'rounded-bl-md bg-slate-100 text-slate-900' => $entry['role'] === 'assistant',
                                ])>
                                    <p class="text-xs font-semibold mb-1">{{ $entry['role'] === 'user' ? 'You' : 'ITPath assistant' }}</p>
                                    <p class="whitespace-pre-wrap [overflow-wrap:anywhere] text-sm leading-relaxed">{{ $entry['content'] }}</p>

                                    @if (isset($entry['safety_category']))
                                        <aside class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4" aria-label="Safety support">
                                            <h3 class="text-sm font-semibold text-slate-900">Support in Malaysia</h3>
                                            <p class="mt-1 text-xs text-slate-700">If you are outside Malaysia, contact your local emergency services or a local crisis service.</p>

                                            <ul class="mt-3 space-y-3">
                                                @foreach ($safetyResources as $resource)
                                                    <li class="text-sm text-slate-900">
                                                        <p class="font-semibold">{{ $resource['name'] }}</p>
                                                        <p class="mt-1 text-xs text-slate-700">{{ $resource['description'] }}</p>
                                                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-2">
                                                            <a href="{{ $resource['phone_url'] }}" class="font-semibold underline focus-visible:outline-2 focus-visible:outline-indigo-600">{{ $resource['phone'] }}</a>
                                                            <a href="{{ $resource['website'] }}" target="_blank" rel="noopener noreferrer" class="underline focus-visible:outline-2 focus-visible:outline-indigo-600">Official website<span class="sr-only"> for {{ $resource['name'] }} (opens in a new tab)</span></a>
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </aside>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($isGenerating)
                    <div wire:key="chat-stream" class="flex justify-start mt-5">
                        <div class="max-w-[85%] rounded-2xl rounded-bl-md bg-slate-100 px-4 py-3 text-slate-900">
                            <p class="text-xs font-semibold mb-1">ITPath assistant</p>
                            <p wire:stream="chat-reply" class="whitespace-pre-wrap [overflow-wrap:anywhere] text-sm leading-relaxed">{{ $streamedReply }}</p>
                        </div>
                    </div>
                @endif
            </div>

            @if ($isGenerating)
                <div role="status" class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500 sm:px-6">
                    Receiving a reply from ITPath assistant...
                </div>
            @elseif ($replyWasTruncated)
                <div role="status" class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500 sm:px-6">
                    This reply reached its length limit. Ask the assistant to continue if you need more detail.
                </div>
            @endif

            <div wire:loading.block wire:target="sendMessage" role="status" class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500 sm:px-6">
                ITPath assistant is thinking...
            </div>

            <form
                wire:submit="sendMessage"
                class="border-t border-slate-200 bg-slate-50 p-4 sm:p-5"
                x-on:keydown.enter="if ($event.target === $refs.composer && !$event.shiftKey && !$event.isComposing) {
                    $event.preventDefault();
                    $el.requestSubmit();
                }"
            >
                <label for="chat-message" class="block text-sm font-medium mb-2">Message</label>

                <div class="flex items-end gap-3">
                    <textarea
                        id="chat-message"
                        x-ref="composer"
                        wire:model="message"
                        wire:loading.attr="readonly"
                        wire:target="sendMessage,generateResponse"
                        @readonly($isGenerating)
                        rows="3"
                        maxlength="2000"
                        aria-describedby="chat-message-hint{{ $errors->has('message') ? ' chat-message-error' : '' }}"
                        aria-invalid="{{ $errors->has('message') ? 'true' : 'false' }}"
                        placeholder="Type your message..."
                        class="min-w-0 flex-1 resize-y rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"
                    ></textarea>

                    <button
                        type="submit"
                        @disabled($isGenerating)
                        wire:loading.attr="disabled"
                        class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:cursor-wait disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="sendMessage,generateResponse">Send</span>
                        <span wire:loading wire:target="sendMessage,generateResponse">Sending...</span>
                    </button>
                </div>

                @error('message')
                    <p id="chat-message-error" role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror

                @error('chat')
                    <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <p id="chat-message-hint" class="mt-3 text-xs text-slate-500">Enter to send. Shift + Enter for a new line. Maximum 2,000 characters.</p>
            </form>
        </main>

        <p class="mt-4 text-center text-xs text-slate-500">Reloading this page starts a new conversation.</p>
    </div>
</div>
