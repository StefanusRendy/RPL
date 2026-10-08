<?php

use App\Models\ChargingPort;
use App\Models\ChargingSession;
use App\Models\ChargingStation;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;

function makeChargingDriverFixture(array $overrides = []): array
{
    $user = User::factory()->create();
    $vehicle = Vehicle::create(array_merge([
        'user_id' => $user->id,
        'name' => 'Test EV',
        'plate_number' => 'AB 1111 XX',
        'compatible_port' => 'CCS2 Fast Charging',
        'battery_percent' => 30,
        'battery_capacity_kwh' => 60,
        'range_km' => 180,
    ], $overrides['vehicle'] ?? []));
    $station = ChargingStation::create([
        'name' => 'Stasiun Pengujian',
        'address' => 'Yogyakarta',
        'latitude' => -7.7956,
        'longitude' => 110.3695,
        'rating' => 4.8,
        'price_per_kwh' => 2500,
    ]);
    $port = ChargingPort::create(array_merge([
        'charging_station_id' => $station->id,
        'name' => 'Port CCS2',
        'type' => 'CCS2 (DC)',
        'power' => '50 kW',
        'status' => 'available',
    ], $overrides['port'] ?? []));

    return compact('user', 'vehicle', 'station', 'port');
}

test('driver can start a session and reserve an available compatible port', function () {
    $fixture = makeChargingDriverFixture();

    $this->actingAs($fixture['user'])
        ->from(route('dashboard'))
        ->post(route('charging-sessions.start'), ['charging_port_id' => $fixture['port']->id])
        ->assertRedirect(route('dashboard'));

    expect(ChargingSession::where('user_id', $fixture['user']->id)->where('status', 'active')->exists())->toBeTrue()
        ->and($fixture['port']->fresh()->status)->toBe('occupied');
});

test('driver cannot start charging on an occupied or incompatible port', function () {
    $fixture = makeChargingDriverFixture(['port' => ['status' => 'occupied']]);

    $this->actingAs($fixture['user'])
        ->from(route('dashboard'))
        ->post(route('charging-sessions.start'), ['charging_port_id' => $fixture['port']->id])
        ->assertSessionHasErrors('charging_port_id');

    $fixture = makeChargingDriverFixture(['port' => ['type' => 'Type 2 (AC)']]);
    $this->actingAs($fixture['user'])
        ->from(route('dashboard'))
        ->post(route('charging-sessions.start'), ['charging_port_id' => $fixture['port']->id])
        ->assertSessionHasErrors('charging_port_id');
});

test('driver can stop own session and server saves energy cost battery and released port', function () {
    $fixture = makeChargingDriverFixture(['port' => ['status' => 'occupied']]);
    $session = ChargingSession::create([
        'user_id' => $fixture['user']->id,
        'vehicle_id' => $fixture['vehicle']->id,
        'charging_station_id' => $fixture['station']->id,
        'charging_port_id' => $fixture['port']->id,
        'started_at' => now()->subMinutes(2),
        'energy_kwh' => 0,
        'total_cost' => 0,
        'status' => 'active',
    ]);

    $this->actingAs($fixture['user'])
        ->post(route('charging-sessions.stop', $session))
        ->assertRedirect(route('dashboard'));

    expect($session->fresh()->status)->toBe('completed')
        ->and($session->fresh()->energy_kwh)->toBeGreaterThan(0)
        ->and($session->fresh()->total_cost)->toBeGreaterThan(2500)
        ->and($fixture['port']->fresh()->status)->toBe('available')
        ->and($fixture['vehicle']->fresh()->battery_percent)->toBeGreaterThan(30);
});

test('driver cannot stop or pay another driver session', function () {
    $fixture = makeChargingDriverFixture();
    $otherDriver = User::factory()->create();
    $session = ChargingSession::create([
        'user_id' => $fixture['user']->id,
        'vehicle_id' => $fixture['vehicle']->id,
        'charging_station_id' => $fixture['station']->id,
        'charging_port_id' => $fixture['port']->id,
        'started_at' => now(),
        'ended_at' => now(),
        'energy_kwh' => 1,
        'total_cost' => 5000,
        'status' => 'completed',
    ]);

    $this->actingAs($otherDriver)->post(route('charging-sessions.stop', $session))->assertNotFound();
    $this->actingAs($otherDriver)->post(route('charging-sessions.pay', $session), ['method' => 'qris'])->assertNotFound();
});

test('completed session payment is stored as a local demo payment', function () {
    $fixture = makeChargingDriverFixture();
    $session = ChargingSession::create([
        'user_id' => $fixture['user']->id,
        'vehicle_id' => $fixture['vehicle']->id,
        'charging_station_id' => $fixture['station']->id,
        'charging_port_id' => $fixture['port']->id,
        'started_at' => now()->subMinute(),
        'ended_at' => now(),
        'energy_kwh' => 1.5,
        'total_cost' => 6250,
        'status' => 'completed',
    ]);

    $this->actingAs($fixture['user'])
        ->post(route('charging-sessions.pay', $session), ['method' => 'qris'])
        ->assertRedirect(route('dashboard'));

    $payment = Payment::where('charging_session_id', $session->id)->firstOrFail();
    expect($payment->status)->toBe('paid')
        ->and($payment->method)->toBe('qris')
        ->and($payment->amount)->toBe(6250);
});
