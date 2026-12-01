<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON shape of a car in the REST API [Course: Lecture 08 API Resources].
 * Only these fields are exposed - internal columns (deleted_at, etc.) are never leaked.
 */
class CarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'brand' => $this->brand,
            'model' => $this->model,
            'manufacturing_year' => $this->manufacturing_year,
            'registration_number' => $this->registration_number,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'daily_price' => (float) $this->daily_price,
            'transmission_type' => $this->transmission_type,
            'fuel_type' => $this->fuel_type,
            'seats' => $this->seats,
            'status' => $this->status,
            'description' => $this->description,
            'image_url' => $this->imageUrl(),
        ];
    }
}
