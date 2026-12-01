<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Bonus feature: Telegram bot. Telegram itself is replaced by Http::fake(),
 * and messages are sent to the webhook exactly as Telegram would send them.
 */
class TelegramTest extends TestCase
{
    use RefreshDatabase;

    private const CHAT = '555001';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.telegram.token' => 'test-token',
            'services.telegram.username' => 'RentifyTestBot',
            'services.telegram.webhook_secret' => 'top-secret',
        ]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
    }

    private function day(int $offset): string
    {
        return now()->addDays($offset)->toDateString();
    }

    // Sends a text message to the bot like Telegram does.
    private function say(string $text, string $chatId = self::CHAT, string $language = 'en')
    {
        return $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'top-secret')->postJson('/api/telegram/webhook', [
            'update_id' => random_int(1, 999999),
            'message' => [
                'message_id' => 1,
                'from' => ['id' => (int) $chatId, 'first_name' => 'Test', 'language_code' => $language],
                'chat' => ['id' => (int) $chatId, 'type' => 'private'],
                'text' => $text,
            ],
        ])->assertOk();
    }

    // Presses an inline button like Telegram does.
    private function press(string $data, string $chatId = self::CHAT)
    {
        return $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'top-secret')->postJson('/api/telegram/webhook', [
            'update_id' => random_int(1, 999999),
            'callback_query' => [
                'id' => 'cb1',
                'from' => ['id' => (int) $chatId, 'first_name' => 'Test', 'language_code' => 'en'],
                'message' => ['message_id' => 2, 'chat' => ['id' => (int) $chatId, 'type' => 'private']],
                'data' => $data,
            ],
        ])->assertOk();
    }

    private function assertReplied(string $contains, string $chatId = self::CHAT): void
    {
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/sendMessage')
            && (string) $request['chat_id'] === $chatId
            && str_contains($request['text'], $contains));
    }

    private function linkedUser(string $role = 'customer', string $chatId = self::CHAT): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->forceFill(['telegram_chat_id' => $chatId])->save();

        return $user;
    }

    // ---- linking ----

    public function test_connect_button_links_the_telegram_chat_to_the_account(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'name' => 'Sara']);

        $response = $this->actingAs($user)->post('/telegram/link');
        $token = $user->fresh()->telegram_link_token;
        $this->assertNotNull($token);
        $response->assertRedirect("https://t.me/RentifyTestBot?start={$token}");

        $this->say("/start {$token}");

        $user->refresh();
        $this->assertSame(self::CHAT, $user->telegram_chat_id);
        $this->assertNull($user->telegram_link_token);   // one-time code
        $this->assertReplied('Sara');
        $this->assertDatabaseHas('activity_logs', ['action' => 'telegram.linked', 'user_id' => $user->id]);
    }

    public function test_invalid_connect_code_is_refused(): void
    {
        $this->say('/start not-a-real-code');

        $this->assertReplied('not valid');
        $this->assertDatabaseMissing('users', ['telegram_chat_id' => self::CHAT]);
    }

    public function test_disconnect_from_website(): void
    {
        $user = $this->linkedUser();

        $this->actingAs($user)->post('/telegram/unlink')->assertRedirect();

        $this->assertNull($user->fresh()->telegram_chat_id);
    }

    public function test_connect_shows_an_error_when_the_bot_is_not_configured(): void
    {
        config(['services.telegram.username' => null]);
        $user = User::factory()->create();

        $this->actingAs($user)->from('/dashboard')->post('/telegram/link')
            ->assertRedirect('/dashboard')->assertSessionHas('error');
    }

    // ---- public commands ----

    public function test_cars_lists_available_cars_only(): void
    {
        Car::factory()->create(['brand' => 'Toyota', 'model' => 'Camry']);
        Car::factory()->create(['brand' => 'Kia', 'model' => 'Broken', 'status' => 'maintenance']);

        $this->say('/cars');

        $this->assertReplied('Toyota Camry');
        Http::assertNotSent(fn (Request $request) => str_contains((string) ($request['text'] ?? ''), 'Kia Broken'));
    }

    public function test_available_checks_dates_and_hides_booked_cars(): void
    {
        $free = Car::factory()->create(['brand' => 'Toyota', 'model' => 'Free', 'daily_price' => 100]);
        $booked = Car::factory()->create(['brand' => 'Nissan', 'model' => 'Taken']);
        Booking::factory()->create(['car_id' => $booked->id, 'pickup_date' => $this->day(5), 'return_date' => $this->day(8), 'status' => 'confirmed']);

        $this->say("/available {$this->day(5)} {$this->day(8)}");

        $this->assertReplied('Toyota Free');
        $this->assertReplied('300.00 SAR');   // 3 days x 100
        Http::assertNotSent(fn (Request $request) => str_contains((string) ($request['text'] ?? ''), 'Nissan Taken'));

        $this->say('/available yesterday tomorrow');
        $this->assertReplied('2026-12-20');   // date format hint
    }

    public function test_replies_in_arabic_when_telegram_is_in_arabic(): void
    {
        $this->say('/help', self::CHAT, 'ar');

        $this->assertReplied('ما يمكنني فعله');
    }

    // ---- bookings ----

    public function test_linked_customer_can_book_and_price_is_calculated_on_the_server(): void
    {
        $customer = $this->linkedUser();
        $car = Car::factory()->create(['daily_price' => 150]);

        $this->say("/book {$car->id} {$this->day(3)} {$this->day(6)}");

        $booking = Booking::firstOrFail();
        $this->assertSame($customer->id, $booking->user_id);
        $this->assertSame('pending', $booking->status);
        $this->assertEquals(450, $booking->total_price);
        $this->assertReplied('Booking created');
    }

    public function test_double_booking_is_prevented_in_telegram_too(): void
    {
        $this->linkedUser();
        $car = Car::factory()->create();
        Booking::factory()->create(['car_id' => $car->id, 'pickup_date' => $this->day(3), 'return_date' => $this->day(6), 'status' => 'confirmed']);

        $this->say("/book {$car->id} {$this->day(4)} {$this->day(5)}");

        $this->assertSame(1, Booking::count());
        $this->assertReplied(__('messages.bookings.not_available'));
    }

    public function test_booking_needs_a_linked_account(): void
    {
        $car = Car::factory()->create();

        $this->say("/book {$car->id} {$this->day(3)} {$this->day(6)}");

        $this->assertSame(0, Booking::count());
        $this->assertReplied('Connect your account first');
    }

    public function test_customer_sees_and_cancels_only_own_bookings(): void
    {
        $customer = $this->linkedUser();
        $own = Booking::factory()->create(['user_id' => $customer->id, 'status' => 'pending']);
        $other = Booking::factory()->create(['status' => 'pending']);

        $this->say("/booking {$other->id}");
        $this->assertReplied('Booking not found');

        $this->say("/cancel {$other->id}");
        $this->assertSame('pending', $other->fresh()->status);

        $this->say("/cancel {$own->id}");
        $this->assertSame('cancelled', $own->fresh()->status);
    }

    // ---- staff + notifications ----

    public function test_agent_confirms_with_button_and_customer_is_notified(): void
    {
        $this->linkedUser('agent', '900');
        $customer = $this->linkedUser('customer', '700');
        $booking = Booking::factory()->create(['user_id' => $customer->id, 'status' => 'pending']);

        $this->press("confirm:{$booking->id}", '900');

        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertReplied('confirmed', '900');                          // reply to the agent
        $this->assertReplied("#{$booking->id}</b>", '700');                // notification to the customer
        $this->assertReplied(__('messages.booking_status.confirmed'), '700');
    }

    public function test_customer_cannot_use_staff_commands(): void
    {
        $customer = $this->linkedUser();
        $booking = Booking::factory()->create(['user_id' => $customer->id, 'status' => 'pending']);

        $this->say("/confirm {$booking->id}");

        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertReplied('agents and admins only');
    }

    public function test_staff_are_notified_about_new_website_bookings(): void
    {
        $this->linkedUser('admin', '800');
        $customer = User::factory()->create(['role' => 'customer']);
        $car = Car::factory()->create();

        $this->actingAs($customer)->post('/bookings', [
            'car_id' => $car->id, 'pickup_date' => $this->day(2), 'return_date' => $this->day(4),
        ])->assertRedirect();

        $this->assertReplied('New booking', '800');
    }

    // ---- security / robustness ----

    public function test_webhook_rejects_requests_without_the_secret(): void
    {
        $this->postJson('/api/telegram/webhook', ['message' => ['text' => '/cars']])->assertForbidden();
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'wrong')->postJson('/api/telegram/webhook', [])->assertForbidden();
    }

    public function test_website_works_without_a_bot_token(): void
    {
        config(['services.telegram.token' => null]);
        $this->linkedUser('admin', '800');
        $customer = User::factory()->create(['role' => 'customer']);
        $car = Car::factory()->create();

        $this->actingAs($customer)->post('/bookings', [
            'car_id' => $car->id, 'pickup_date' => $this->day(2), 'return_date' => $this->day(4),
        ])->assertRedirect();

        $this->assertSame(1, Booking::count());
        Http::assertNothingSent();
    }
}
