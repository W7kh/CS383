<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankTransferTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $agent;
    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->agent = User::factory()->create(['role' => 'agent']);
        $this->booking = Booking::factory()->create([
            'user_id' => $this->customer->id, 'status' => 'confirmed', 'total_price' => 600,
        ]);
    }

    private function submit(User $user, Booking $booking, array $overrides = [])
    {
        return $this->actingAs($user)->post("/bookings/{$booking->id}/transfer", array_merge([
            'amount' => 600,
            'payment_date' => now()->toDateString(),
            'reference' => 'TRX-2026-0042',
        ], $overrides));
    }

    public function test_customer_submits_a_transfer_which_stays_pending(): void
    {
        // A malicious form trying to mark itself as paid / cash is ignored.
        $this->submit($this->customer, $this->booking, ['payment_status' => 'paid', 'payment_method' => 'cash'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $payment = Payment::first();
        $this->assertSame('pending', $payment->payment_status);
        $this->assertSame('bank_transfer', $payment->payment_method);
        $this->assertSame('TRX-2026-0042', $payment->reference);
        $this->assertSame($this->customer->id, $payment->recorded_by);

        // Not counted as paid until verified.
        $this->assertEquals(0, $this->booking->paidAmount());
        $this->assertEquals(600, $this->booking->balance());
    }

    public function test_customer_cannot_report_more_than_is_still_open(): void
    {
        $this->submit($this->customer, $this->booking, ['amount' => 400]);

        // 600 total - 400 already waiting = 200 left
        $this->submit($this->customer, $this->booking, ['amount' => 250])->assertSessionHasErrors('amount');
        $this->submit($this->customer, $this->booking, ['amount' => 200])->assertSessionHasNoErrors();

        // Fully covered by pending transfers -> no more submissions (policy)
        $this->submit($this->customer, $this->booking, ['amount' => 1])->assertForbidden();
    }

    public function test_reference_and_date_are_validated(): void
    {
        $this->submit($this->customer, $this->booking, ['reference' => '', 'payment_date' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors(['reference', 'payment_date']);

        $this->assertSame(0, Payment::count());
    }

    public function test_only_the_owner_can_pay_and_only_a_confirmed_booking(): void
    {
        $stranger = User::factory()->create(['role' => 'customer']);
        $this->submit($stranger, $this->booking)->assertForbidden();

        $pending = Booking::factory()->create(['user_id' => $this->customer->id, 'status' => 'pending']);
        $this->submit($this->customer, $pending)->assertForbidden();

        // Staff record payments through the payments module, not this form.
        $this->submit($this->agent, $this->booking)->assertForbidden();

        $this->assertSame(0, Payment::count());
    }

    public function test_agent_verifies_a_transfer(): void
    {
        $this->submit($this->customer, $this->booking);
        $payment = Payment::first();

        $this->actingAs($this->agent)->patch("/payments/{$payment->id}/verify")->assertSessionHas('success');

        $this->assertSame('paid', $payment->fresh()->payment_status);
        $this->assertEquals(0, $this->booking->balance());
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.verified']);
    }

    public function test_agent_rejects_a_transfer(): void
    {
        $this->submit($this->customer, $this->booking);
        $payment = Payment::first();

        $this->actingAs($this->agent)->patch("/payments/{$payment->id}/reject");

        $this->assertSame('rejected', $payment->fresh()->payment_status);
        $this->assertEquals(600, $this->booking->balance());

        // A rejected transfer cannot be verified later.
        $this->actingAs($this->agent)->patch("/payments/{$payment->id}/verify")->assertSessionHas('error');

        // The customer can submit a corrected transfer.
        $this->submit($this->customer, $this->booking, ['reference' => 'TRX-CORRECT'])->assertSessionHasNoErrors();
    }

    public function test_customer_cannot_verify_their_own_transfer(): void
    {
        $this->submit($this->customer, $this->booking);
        $payment = Payment::first();

        $this->actingAs($this->customer)->patch("/payments/{$payment->id}/verify")->assertForbidden();
        $this->assertSame('pending', $payment->fresh()->payment_status);
    }

    public function test_pages_show_the_form_and_the_verify_buttons(): void
    {
        $this->actingAs($this->customer)->get("/bookings/{$this->booking->id}")
            ->assertOk()
            ->assertSee('name="reference"', false);

        $this->submit($this->customer, $this->booking);

        $this->actingAs($this->agent)->get("/bookings/{$this->booking->id}")
            ->assertOk()
            ->assertSee('TRX-2026-0042')
            ->assertSee('/verify', false);

        $this->actingAs($this->agent)->get('/agent/dashboard')
            ->assertViewHas('stats', fn ($s) => $s['transfers_to_verify'] === 1);
    }
}
