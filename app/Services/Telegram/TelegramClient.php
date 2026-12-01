<?php

namespace App\Services\Telegram;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Thin wrapper around the Telegram Bot HTTP API (https://core.telegram.org/bots/api).
 * Uses Laravel's Http client, so tests can replace Telegram with Http::fake().
 *
 * If TELEGRAM_BOT_TOKEN is empty every call is skipped, so the website works without a bot.
 * Errors are logged and never thrown: a Telegram outage must not break a booking on the website.
 */
class TelegramClient
{
    public function enabled(): bool
    {
        return filled(config('services.telegram.token'));
    }

    // https://core.telegram.org/bots/api#sendmessage  (text uses HTML formatting: <b>, <i>, <a>)
    public function sendMessage(int|string $chatId, string $text, ?array $replyMarkup = null): void
    {
        $this->call('sendMessage', array_filter([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
            'reply_markup' => $replyMarkup ? json_encode($replyMarkup) : null,
        ], fn ($value) => $value !== null));
    }

    // Removes the "loading" clock on an inline button after it was pressed.
    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): void
    {
        $this->call('answerCallbackQuery', array_filter([
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
        ]));
    }

    // Long polling (local development): waits up to $timeout seconds for new messages.
    public function getUpdates(int $offset, int $timeout = 25): array
    {
        return $this->call('getUpdates', ['offset' => $offset, 'timeout' => $timeout], $timeout + 10)['result'] ?? [];
    }

    public function setWebhook(string $url, ?string $secret = null): array
    {
        return $this->call('setWebhook', array_filter(['url' => $url, 'secret_token' => $secret])) ?? [];
    }

    public function deleteWebhook(): array
    {
        return $this->call('deleteWebhook') ?? [];
    }

    public function getMe(): array
    {
        return $this->call('getMe')['result'] ?? [];
    }

    // Commands shown in Telegram's "/" menu.
    public function setMyCommands(array $commands, ?string $languageCode = null): void
    {
        $this->call('setMyCommands', array_filter([
            'commands' => json_encode($commands),
            'language_code' => $languageCode,
        ]));
    }

    private function call(string $method, array $params = [], int $timeout = 10): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        try {
            $response = Http::asForm()
                ->timeout($timeout)
                ->post('https://api.telegram.org/bot'.config('services.telegram.token').'/'.$method, $params);

            if ($response->failed()) {
                Log::warning("Telegram {$method} failed", ['status' => $response->status(), 'body' => $response->json('description')]);
            }

            return $response->json();
        } catch (Throwable $e) {
            Log::warning("Telegram {$method} error: ".$e->getMessage());

            return null;
        }
    }
}
