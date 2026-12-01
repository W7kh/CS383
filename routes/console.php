<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| SOAP client demo [Course: Lecture 07 - SoapClient]
| Usage:  php artisan rentify:soap-demo
|         php artisan rentify:soap-demo http://localhost:8000/soap
| Calls the Rentify SOAP service over HTTP exactly like an external system would,
| and prints the raw XML request and response envelopes.
*/
Artisan::command('rentify:soap-demo {endpoint?}', function (?string $endpoint = null) {
    $endpoint ??= rtrim(config('app.url'), '/').'/soap';

    $client = new SoapClient(public_path('wsdl/rentify.wsdl'), [
        'location' => $endpoint,           // override the address written in the WSDL
        'soap_version' => SOAP_1_1,
        'trace' => true,                   // keep the raw XML so we can print it
        'exceptions' => true,
        'cache_wsdl' => WSDL_CACHE_NONE,
    ]);

    try {
        $result = $client->GetAvailableCars(['CategoryId' => 1]);
        $this->info('GetAvailableCars (CategoryId=1):');
        foreach ((array) ($result->Car ?? []) as $car) {
            $this->line("  #{$car->Id} {$car->Brand} {$car->Model} - {$car->DailyPrice} SAR/day");
        }

        $check = $client->CheckCarAvailability([
            'CarId' => 1,
            'PickupDate' => now()->addDays(7)->toDateString(),
            'ReturnDate' => now()->addDays(10)->toDateString(),
        ]);
        $this->info("CheckCarAvailability: available=".var_export($check->Available, true)." days={$check->Days} total={$check->TotalPrice}");

        $this->newLine();
        $this->comment('Last request envelope:');
        $this->line($client->__getLastRequest());
        $this->comment('Last response envelope:');
        $this->line($client->__getLastResponse());
    } catch (SoapFault $fault) {
        $this->error("SOAP Fault [{$fault->faultcode}]: {$fault->getMessage()}");
    }
})->purpose('Call the Rentify SOAP web service with PHP SoapClient');

/*
| Telegram bot [Bonus feature]
|
| Local development (Laragon): Telegram cannot reach http://rental-management-system.test,
| so we ask Telegram for new messages ourselves ("long polling"). Keep this running:
|     php artisan rentify:telegram-poll
|
| Production (public HTTPS address): Telegram pushes messages to /api/telegram/webhook.
|     php artisan rentify:telegram-webhook                 (uses APP_URL)
|     php artisan rentify:telegram-webhook --delete        (back to polling)
*/
Artisan::command('rentify:telegram-poll {--once : Handle one batch of messages and stop}', function (
    \App\Services\Telegram\TelegramClient $telegram,
) {
    if (! $telegram->enabled()) {
        $this->error('TELEGRAM_BOT_TOKEN is empty in .env. Create a bot with @BotFather first.');

        return 1;
    }

    $bot = $telegram->getMe();
    if (empty($bot['username'])) {
        $this->error('Telegram rejected the token. Check TELEGRAM_BOT_TOKEN in .env.');

        return 1;
    }

    $telegram->deleteWebhook();   // polling and a webhook cannot be used at the same time
    registerTelegramCommands($telegram);
    $this->info("@{$bot['username']} is running. Open https://t.me/{$bot['username']} and send /start. Press Ctrl+C to stop.");

    $offset = 0;
    do {
        foreach ($telegram->getUpdates($offset, $this->option('once') ? 0 : 25) as $update) {
            $offset = $update['update_id'] + 1;   // tells Telegram this update was handled
            $text = $update['message']['text'] ?? ('[button] '.($update['callback_query']['data'] ?? '?'));
            $this->line(now()->format('H:i:s').'  '.($update['message']['from']['first_name'] ?? $update['callback_query']['from']['first_name'] ?? '?').': '.$text);

            try {
                app(\App\Services\Telegram\TelegramBot::class)->handle($update);
            } catch (\Throwable $e) {
                report($e);
                $this->error('  '.$e->getMessage());
            }
        }
    } while (! $this->option('once'));

    return 0;
})->purpose('Run the Telegram bot locally (long polling)');

Artisan::command('rentify:telegram-webhook {url? : Public HTTPS base URL, default APP_URL} {--delete}', function (
    \App\Services\Telegram\TelegramClient $telegram,
    ?string $url = null,
) {
    if (! $telegram->enabled()) {
        $this->error('TELEGRAM_BOT_TOKEN is empty in .env.');

        return 1;
    }

    if ($this->option('delete')) {
        $this->line(json_encode($telegram->deleteWebhook()));

        return 0;
    }

    $endpoint = rtrim($url ?? config('app.url'), '/').'/api/telegram/webhook';
    if (! str_starts_with($endpoint, 'https://')) {
        $this->error("Telegram only calls HTTPS addresses. {$endpoint} is not HTTPS; use rentify:telegram-poll locally.");

        return 1;
    }

    registerTelegramCommands($telegram);
    $this->line(json_encode($telegram->setWebhook($endpoint, config('services.telegram.webhook_secret'))));
    $this->info("Webhook set to {$endpoint}");

    return 0;
})->purpose('Register the Telegram webhook (production)');

// The "/" menu inside Telegram, in English and Arabic.
if (! function_exists('registerTelegramCommands')) {
    function registerTelegramCommands(\App\Services\Telegram\TelegramClient $telegram): void
    {
        foreach (['en' => null, 'ar' => 'ar'] as $locale => $languageCode) {
            $commands = collect(__('messages.telegram.menu', [], $locale))
                ->map(fn ($description, $command) => ['command' => $command, 'description' => $description])
                ->values()->all();
            $telegram->setMyCommands($commands, $languageCode);
        }
    }
}
