<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class TelegramAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public string $text) {}

    public function handle(): void
    {
        $token = config('services.telegram.token');
        $chat = config('services.telegram.chat');
        if (! $token || ! $chat) {
            return;
        }
        try {
            $result = Http::timeout(8)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chat, 'text' => $this->text,
            ]);
            if ($result->successful() && $result->json('ok')) {
                return;
            }
        } catch (\Throwable) {
            // Do not copy the bot token from the request URL into queue logs.
        }
        throw new \RuntimeException('Telegram delivery failed.');
    }
}
