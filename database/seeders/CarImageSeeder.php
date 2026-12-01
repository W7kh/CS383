<?php

namespace Database\Seeders;

use App\Models\Car;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Gives every seeded car its photo.
 *
 * The photos live in database/seeders/images/cars/<brand-model>.jpg (tracked by git, because
 * storage/app/public is git-ignored). This seeder copies each one to the public disk
 * (storage/app/public/cars) and saves the path on the car, exactly like an admin upload.
 *
 * Cars that already have a photo (e.g. uploaded by the admin) are not changed.
 * Run alone with:  php artisan db:seed --class=CarImageSeeder
 *
 * Photos: Wikimedia Commons, CC BY / CC BY-SA, background removed.
 * Authors and licenses: docs/image-credits.md
 */
class CarImageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Car::whereNull('image')->get() as $car) {
            $file = Str::slug("{$car->brand} {$car->model}").'.jpg';
            $source = database_path("seeders/images/cars/{$file}");

            if (! is_file($source)) {
                continue;   // no photo for this car -> placeholder image stays
            }

            Storage::disk('public')->put("cars/{$file}", file_get_contents($source));
            $car->update(['image' => "cars/{$file}"]);
        }
    }
}
