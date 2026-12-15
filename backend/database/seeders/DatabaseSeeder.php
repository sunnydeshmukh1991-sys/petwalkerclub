<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\PetType;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Base catalog data. Safe to run more than once. */
    public function run(): void
    {
        foreach ([['Dog', '🐕', 0, 1], ['Cat', '🐈', 0, 2], ['Puppy', '🐶', 50, 3], ['Rabbit', '🐇', 0, 4], ['Other', '🐾', 0, 9]] as [$n, $e, $x, $s]) {
            PetType::firstOrCreate(['name' => $n], ['emoji' => $e, 'extra_per_hour' => $x, 'sort' => $s]);
        }
        if (Area::count() === 0) {
            Area::create(['name' => 'Andheri West', 'city' => 'Mumbai', 'pincode' => '400053', 'lat' => 19.1364, 'lng' => 72.8296, 'radius_km' => 5]);
            Area::create(['name' => 'Bandra West', 'city' => 'Mumbai', 'pincode' => '400050', 'lat' => 19.0596, 'lng' => 72.8295, 'radius_km' => 4]);
        }
    }
}
