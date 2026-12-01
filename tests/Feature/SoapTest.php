<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoapTest extends TestCase
{
    use RefreshDatabase;

    // Sends a SOAP 1.1 envelope (text/xml) to /soap - no CSRF token, like a real SOAP client.
    private function soap(string $operation, string $body)
    {
        $xml = <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="urn:rentify">
                <soapenv:Header/>
                <soapenv:Body>
                    <tns:{$operation}>{$body}</tns:{$operation}>
                </soapenv:Body>
            </soapenv:Envelope>
            XML;

        return $this->call('POST', '/soap', [], [], [], [
            'CONTENT_TYPE' => 'text/xml; charset=utf-8',
            'HTTP_SOAPACTION' => "urn:rentify#{$operation}",
        ], $xml);
    }

    public function test_wsdl_is_served(): void
    {
        $this->get('/soap')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/xml; charset=utf-8')
            ->assertSee('<operation name="CheckCarAvailability">', false);
    }

    public function test_get_available_cars(): void
    {
        Car::factory()->create(['brand' => 'Toyota', 'model' => 'Camry']);
        Car::factory()->create(['brand' => 'Hidden', 'status' => 'maintenance']);

        $response = $this->soap('GetAvailableCars', '');

        $response->assertOk()->assertHeader('Content-Type', 'text/xml; charset=utf-8');
        $xml = $response->getContent();
        $this->assertStringContainsString('GetAvailableCarsResponse', $xml);
        $this->assertStringContainsString('<ns1:Brand>Toyota</ns1:Brand>', $xml);
        $this->assertStringNotContainsString('Hidden', $xml);
    }

    public function test_get_car_details_and_fault_for_unknown_car(): void
    {
        $car = Car::factory()->create(['brand' => 'Lexus', 'seats' => 5]);

        $this->assertStringContainsString('<ns1:Brand>Lexus</ns1:Brand>', $this->soap('GetCarDetails', "<tns:CarId>{$car->id}</tns:CarId>")->getContent());

        $fault = $this->soap('GetCarDetails', '<tns:CarId>9999</tns:CarId>');
        $fault->assertStatus(500);   // SOAP 1.1: faults use HTTP 500
        $this->assertStringContainsString('<faultcode>SOAP-ENV:Client</faultcode>', $fault->getContent());
        $this->assertStringContainsString('Car 9999 not found.', $fault->getContent());
    }

    public function test_check_car_availability(): void
    {
        $car = Car::factory()->create(['daily_price' => 100]);
        Booking::factory()->create(['car_id' => $car->id, 'status' => 'confirmed',
            'pickup_date' => now()->addDays(5), 'return_date' => now()->addDays(8)]);

        $free = $this->soap('CheckCarAvailability', "<tns:CarId>{$car->id}</tns:CarId><tns:PickupDate>".now()->addDays(1)->toDateString().'</tns:PickupDate><tns:ReturnDate>'.now()->addDays(3)->toDateString().'</tns:ReturnDate>')->getContent();
        $this->assertStringContainsString('<ns1:Available>true</ns1:Available>', $free);
        $this->assertStringContainsString('<ns1:Days>2</ns1:Days>', $free);
        $this->assertStringContainsString('<ns1:TotalPrice>200</ns1:TotalPrice>', $free);

        $busy = $this->soap('CheckCarAvailability', "<tns:CarId>{$car->id}</tns:CarId><tns:PickupDate>".now()->addDays(6)->toDateString().'</tns:PickupDate><tns:ReturnDate>'.now()->addDays(9)->toDateString().'</tns:ReturnDate>')->getContent();
        $this->assertStringContainsString('<ns1:Available>false</ns1:Available>', $busy);

        $bad = $this->soap('CheckCarAvailability', "<tns:CarId>{$car->id}</tns:CarId><tns:PickupDate>".now()->addDays(6)->toDateString().'</tns:PickupDate><tns:ReturnDate>'.now()->addDays(2)->toDateString().'</tns:ReturnDate>');
        $bad->assertStatus(500);
        $this->assertStringContainsString('ReturnDate must be after PickupDate.', $bad->getContent());
    }

    public function test_get_booking_status_requires_matching_email(): void
    {
        $booking = Booking::factory()->create(['status' => 'confirmed']);
        $email = $booking->user->email;

        $ok = $this->soap('GetBookingStatus', "<tns:BookingId>{$booking->id}</tns:BookingId><tns:CustomerEmail>{$email}</tns:CustomerEmail>")->getContent();
        $this->assertStringContainsString('<ns1:Status>confirmed</ns1:Status>', $ok);

        $wrong = $this->soap('GetBookingStatus', "<tns:BookingId>{$booking->id}</tns:BookingId><tns:CustomerEmail>someone@else.com</tns:CustomerEmail>");
        $wrong->assertStatus(500);
        $this->assertStringContainsString('Booking not found for this customer e-mail.', $wrong->getContent());
    }

    public function test_malformed_xml_returns_a_fault(): void
    {
        $response = $this->call('POST', '/soap', [], [], [], ['CONTENT_TYPE' => 'text/xml'], 'this is not xml');

        $response->assertStatus(500);
        $this->assertStringContainsString('<faultcode>SOAP-ENV:Client</faultcode>', $response->getContent());
    }

    public function test_unknown_operation_returns_a_fault(): void
    {
        $response = $this->soap('DeleteAllCars', '');

        $response->assertStatus(500);
        $this->assertStringContainsString('Unknown operation DeleteAllCars.', $response->getContent());
    }
}
