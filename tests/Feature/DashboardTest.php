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

test('driver can find own vehicle status by plate while ignoring letter case and separators', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::create([
        'user_id' => $user->id,
        'name' => 'Hyundai Ioniq 5',
        'plate_number' => 'AB 1234 XX',
        'compatible_port' => 'CCS2 Fast Charging',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard', ['plate_number' => 'ab-1234xx']))
        ->assertOk()
        ->assertViewHas('trackingVehicle', fn ($value) => $value?->is($vehicle))
        ->assertSee('Hyundai Ioniq 5')
        ->assertSee('Status sesi, bukan lokasi GPS kendaraan');
});

test('driver cannot track a vehicle registered to another account', function () {
    $owner = User::factory()->create();
    Vehicle::create([
        'user_id' => $owner->id,
        'name' => 'Private EV',
        'plate_number' => 'AB 9876 ZZ',
        'compatible_port' => 'CCS2 Fast Charging',
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard', ['plate_number' => 'AB 9876 ZZ']))
        ->assertOk()
        ->assertViewHas('trackingVehicle', null)
        ->assertSee('Kendaraan dengan nomor polisi tersebut tidak ditemukan di akunmu.')
        ->assertDontSee('Private EV');
});
