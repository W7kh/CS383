<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON shape of a booking in the REST API [Course: Lecture 08 API Resources].
 */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'pickup_date' => $this->pickup_date->toDateString(),
            'return_date' => $this->return_date->toDateString(),
            'days' => $this->days,
            'total_price' => (float) $this->total_price,
            'notes' => $this->notes,
            'car' => new CarResource($this->whenLoaded('car')),
            'customer' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'paid_amount' => $this->whenLoaded('payments', fn () => $this->paidAmount()),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
