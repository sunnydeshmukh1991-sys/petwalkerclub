<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\PetType;
use App\Models\User;
use App\Models\WalkerProfile;
use Illuminate\Database\Seeder;

/** Local testing only: php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
        User::firstOrCreate(['email' => 'admin@example.com'], ['name' => 'Admin', 'password' => 'password', 'role' => 'admin']);
        $owner = User::firstOrCreate(['phone' => '9000000001'], ['name' => 'Priya Owner', 'role' => 'owner']);
        $owner->pets()->firstOrCreate(['name' => 'Bruno'], ['pet_type_id' => PetType::where('name', 'Dog')->value('id'), 'breed' => 'Indie', 'size' => 'medium', 'age' => 3, 'notes' => 'Loves squirrels.']);
        foreach (['9000000002' => 'Rahul Walker', '9000000003' => 'Ananya Walker'] as $phone => $name) {
            $w = User::firstOrCreate(['phone' => $phone], ['name' => $name, 'role' => 'walker']);
            WalkerProfile::updateOrCreate(['user_id' => $w->id], ['bio' => 'Dog lover with 3 years of experience.', 'experience_years' => 3, 'kyc_status' => 'approved', 'is_online' => true, 'dob' => '1998-01-01', 'address' => 'Mumbai', 'id_type' => 'aadhaar', 'id_number' => '123412341234']);
            $w->areas()->sync(Area::pluck('id'));
            $w->petTypes()->sync(PetType::pluck('id'));
        }
    }
}
