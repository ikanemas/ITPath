<?php

namespace App\Console\Commands;

use App\Services\GeminiService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;

class ChatbotSmokeTest extends Command
{
    protected $signature = 'chatbot:smoke-test';

    protected $description = 'Check that the chatbot can receive a live Gemini reply';

    public function handle(GeminiService $gemini): int
    {
        try {
            $gemini->chat('Name one IT career in a few words.');
        } catch (ConnectionException) {
            $this->error('Could not connect to Gemini. Check network access and try again.');

            return self::FAILURE;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Chatbot smoke test passed. Gemini returned a complete reply.');

        return self::SUCCESS;
    }
}
