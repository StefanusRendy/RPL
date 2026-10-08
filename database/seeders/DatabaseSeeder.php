<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\ChargingPort;
use App\Models\ChargingStation;
use App\Models\Vehicle;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        Vehicle::create([
            'user_id' => $user->id, 'name' => 'Hyundai Ioniq 5', 'plate_number' => 'AB 1234 XX',
            'compatible_port' => 'CCS2 Fast Charging', 'battery_percent' => 30, 'battery_capacity_kwh' => 77.4, 'range_km' => 144,
        ]);

        $stations = [
            ['name' => 'EV Station Malioboro Utama', 'address' => 'Jl. Malioboro No. 12, Sosromenduran, Yogyakarta', 'latitude' => -7.7956, 'longitude' => 110.3695, 'rating' => 4.8, 'price_per_kwh' => 2467, 'ports' => 4],
            ['name' => 'Charging Hub Sleman City Hall', 'address' => 'Jl. Magelang Km 9, Sleman, Yogyakarta', 'latitude' => -7.7212, 'longitude' => 110.3600, 'rating' => 4.6, 'price_per_kwh' => 2200, 'ports' => 2],
            ['name' => 'SPKLU UGM Kampus Terpadu', 'address' => 'Bulaksumur, Caturtunggal, Sleman, Yogyakarta', 'latitude' => -7.7705, 'longitude' => 110.3775, 'rating' => 4.9, 'price_per_kwh' => 2467, 'ports' => 2],
        ];
        foreach ($stations as $data) {
            $count = $data['ports']; unset($data['ports']);
            $station = ChargingStation::create($data);
            for ($i = 1; $i <= $count; $i++) {
                ChargingPort::create(['charging_station_id' => $station->id, 'name' => "Port #0{$i}", 'type' => 'CCS2 (DC)', 'power' => '50 kW', 'status' => $station->id === 3 ? 'occupied' : 'available']);
            }
        }
    }
}
