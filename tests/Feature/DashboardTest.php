<?php

use App\Models\ChargingPort;
use App\Models\ChargingStation;
use App\Models\User;
use App\Models\Vehicle;

test('authenticated driver dashboard loads database data', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::create([
        'user_id' => $user->id,
        'name' => 'Hyundai Ioniq 5',
        'plate_number' => 'AB 1234 XX',
        'compatible_port' => 'CCS2 Fast Charging',
    ]);
    $station = ChargingStation::create([
        'name' => 'Stasiun Uji',
        'address' => 'Yogyakarta',
        'latitude' => -7.7956,
        'longitude' => 110.3695,
        'rating' => 4.8,
        'price_per_kwh' => 2467,
    ]);
    ChargingPort::create([
        'charging_station_id' => $station->id,
        'name' => 'Port #01',
        'type' => 'CCS2 (DC)',
        'power' => '50 kW',
        'status' => 'available',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertViewIs('dashboard')
        ->assertViewHas('vehicle', fn ($value) => $value->is($vehicle))
        ->assertViewHas('stations', fn ($value) => $value->contains($station));
});

test('guest cannot access driver dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});
