<?php

namespace App\Soap;

use App\Models\Booking;
use App\Models\Car;
use App\Services\BookingService;
use Carbon\Carbon;
use SoapFault;

/**
 * The object behind PHP's SoapServer. Each public method is one WSDL operation
 * (public/wsdl/rentify.wsdl). SoapServer turns the XML request into a stdClass
 * ($params) and turns the returned array back into XML.
 *
 * Errors are reported as a SOAP Fault: <soap:Fault><faultcode>soap:Client</faultcode>...
 *   faultcode "Client" = the request was wrong, "Server" = the service failed.
 */
class RentifySoapService
{
    public function __construct(private BookingService $bookingService)
    {
    }

    public function GetAvailableCars($params = null): array
    {
        $query = Car::with('category')->where('status', 'available')->orderBy('daily_price');

        if (! empty($params->CategoryId)) {
            $query->where('category_id', (int) $params->CategoryId);
        }

        return ['Car' => $query->get()->map(fn (Car $car) => $this->carToArray($car))->all()];
    }

    public function GetCarDetails($params): array
    {
        return ['Car' => $this->carToArray($this->findCar($params->CarId ?? null))];
    }

    public function CheckCarAvailability($params): array
    {
        $car = $this->findCar($params->CarId ?? null);
        [$pickup, $return] = $this->parseDates($params->PickupDate ?? null, $params->ReturnDate ?? null);

        $available = $this->bookingService->isAvailable($car, $pickup->toDateString(), $return->toDateString());
        $days = (int) $pickup->diffInDays($return);

        return [
            'CarId' => $car->id,
            'Available' => $available,
            'Days' => $days,
            'TotalPrice' => round($days * (float) $car->daily_price, 2),
            'Message' => $available ? 'The car is available for the requested dates.' : 'The car is not available for the requested dates.',
        ];
    }

    public function GetBookingStatus($params): array
    {
        $booking = Booking::with(['car', 'user'])->find((int) ($params->BookingId ?? 0));

        // Same message for "no such booking" and "wrong e-mail" so ids cannot be guessed.
        if (! $booking || strcasecmp($booking->user->email, (string) ($params->CustomerEmail ?? '')) !== 0) {
            throw new SoapFault('Client', 'Booking not found for this customer e-mail.');
        }

        return [
            'BookingId' => $booking->id,
            'Status' => $booking->status,
            'CarId' => $booking->car_id,
            'Car' => $booking->car->brand.' '.$booking->car->model,
            'PickupDate' => $booking->pickup_date->toDateString(),
            'ReturnDate' => $booking->return_date->toDateString(),
            'TotalPrice' => (float) $booking->total_price,
        ];
    }

    // ---------- helpers ----------

    private function findCar($id): Car
    {
        $car = Car::with('category')->find((int) $id);

        if (! $car) {
            throw new SoapFault('Client', "Car {$id} not found.");
        }

        return $car;
    }

    private function parseDates($pickup, $return): array
    {
        try {
            $pickupDate = Carbon::createFromFormat('!Y-m-d', (string) $pickup);
            $returnDate = Carbon::createFromFormat('!Y-m-d', (string) $return);
        } catch (\Throwable) {
            throw new SoapFault('Client', 'PickupDate and ReturnDate must be dates in the format YYYY-MM-DD.');
        }

        if ($pickupDate->lt(today())) {
            throw new SoapFault('Client', 'PickupDate cannot be in the past.');
        }
        if ($returnDate->lte($pickupDate)) {
            throw new SoapFault('Client', 'ReturnDate must be after PickupDate.');
        }

        return [$pickupDate, $returnDate];
    }

    private function carToArray(Car $car): array
    {
        return [
            'Id' => $car->id,
            'Brand' => $car->brand,
            'Model' => $car->model,
            'Year' => $car->manufacturing_year,
            'Category' => $car->category->name,
            'DailyPrice' => (float) $car->daily_price,
            'Transmission' => $car->transmission_type,
            'Fuel' => $car->fuel_type,
            'Seats' => $car->seats,
            'Status' => $car->status,
        ];
    }
}
