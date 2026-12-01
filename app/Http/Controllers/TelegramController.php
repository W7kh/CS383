<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\Telegram\TelegramBot;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Bonus feature: Telegram bot.
 *   link / unlink - "Connect Telegram" card in the dashboard side menu (logged-in users)
 *   webhook       - Telegram sends every message here (production; locally use rentify:telegram-poll)
 */
class TelegramController extends Controller
{
    // POST /telegram/link -> opens t.me/<bot>?start=<one-time code>; the bot then links the chat.
    public function link(Request $request)
    {
        $username = config('services.telegram.username');
        if (blank($username) || blank(config('services.telegram.token'))) {
            return back()->with('error', __('messages.telegram.not_configured'));
        }

        $token = Str::random(40);
        $request->user()->forceFill(['telegram_link_token' => $token])->save();

        return redirect()->away("https://t.me/{$username}?start={$token}");
    }

    // POST /telegram/unlink
    public function unlink(Request $request)
    {
        $request->user()->forceFill(['telegram_chat_id' => null, 'telegram_link_token' => null])->save();
        ActivityLog::record('telegram.unlinked', "Telegram disconnected for {$request->user()->email}");

        return back()->with('success', __('messages.telegram.unlinked'));
    }

    // POST /api/telegram/webhook  (registered with: php artisan rentify:telegram-webhook)
    public function webhook(Request $request, TelegramBot $bot)
    {
        // Telegram repeats the secret from setWebhook in this header; reject anyone else.
        $secret = config('services.telegram.webhook_secret');
        if (filled($secret) && ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))) {
            abort(403);
        }

        $bot->handle($request->all());

        // Always 200, otherwise Telegram keeps re-sending the same update.
        return response()->json(['ok' => true]);
    }
}
