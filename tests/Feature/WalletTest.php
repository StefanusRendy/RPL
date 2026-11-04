<?php

use App\Models\ChargingSession;
use App\Models\ChargingStation;
use App\Models\ChargingPort;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WalletTransaction;

function makeWalletChargingSession(User $user, int $cost = 25000): ChargingSession
{
    $vehicle = Vehicle::create([
        'user_id' => $user->id,
        'name' => 'Wallet Test EV',
        'plate_number' => 'AB 9876 WX',
        'compatible_port' => 'CCS2 Fast Charging',
        'battery_percent' => 40,
        'battery_capacity_kwh' => 60,
        'range_km' => 240,
    ]);
    $station = ChargingStation::create([
        'name' => 'Stasiun Wallet Test',
        'address' => 'Yogyakarta',
        'latitude' => -7.7956,
        'longitude' => 110.3695,
        'rating' => 4.8,
        'price_per_kwh' => 2500,
    ]);
    $port = ChargingPort::create([
        'charging_station_id' => $station->id,
        'name' => 'Port Wallet Test',
        'type' => 'CCS2 (DC)',
        'power' => '50 kW',
        'status' => 'available',
    ]);

    return ChargingSession::create([
        'user_id' => $user->id,
        'vehicle_id' => $vehicle->id,
        'charging_station_id' => $station->id,
        'charging_port_id' => $port->id,
        'started_at' => now()->subMinutes(5),
        'ended_at' => now(),
        'energy_kwh' => 4.5,
        'total_cost' => $cost,
        'status' => 'completed',
    ]);
}

test('driver can view wallet page and top up a local demo balance', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('wallet.index'))
        ->assertOk()
        ->assertSee('Dompet Pengemudi')
        ->assertSee('Rp 0');

    $this->actingAs($user)->post(route('wallet.top-up'), ['amount' => 50000])
        ->assertRedirect(route('wallet.index'));

    expect($user->wallet->balance)->toBe(50000)
        ->and($user->wallet->transactions()->first()->type)->toBe('top_up')
        ->and($user->wallet->transactions()->first()->balance_after)->toBe(50000);
});

test('wallet top up validates the permitted amount', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('wallet.index'))
        ->post(route('wallet.top-up'), ['amount' => 1000])
        ->assertRedirect(route('wallet.index'))
        ->assertSessionHasErrors('amount');

    expect($user->wallet)->toBeNull();
});

test('charging payment by wallet deducts balance and records a ledger entry atomically', function () {
    $user = User::factory()->create();
    $session = makeWalletChargingSession($user, 25000);
    $wallet = $user->wallet()->create(['balance' => 40000]);

    $this->actingAs($user)
        ->post(route('charging-sessions.pay', $session), ['method' => 'wallet'])
        ->assertRedirect(route('dashboard'));

    expect($wallet->fresh()->balance)->toBe(15000)
        ->and(Payment::where('charging_session_id', $session->id)->firstOrFail()->status)->toBe('paid')
        ->and(Payment::where('charging_session_id', $session->id)->firstOrFail()->method)->toBe('wallet')
        ->and(WalletTransaction::where('charging_session_id', $session->id)->firstOrFail()->type)->toBe('charging_payment')
        ->and(WalletTransaction::where('charging_session_id', $session->id)->firstOrFail()->balance_after)->toBe(15000);
});

test('wallet payment fails without enough balance and creates no paid payment', function () {
    $user = User::factory()->create();
    $session = makeWalletChargingSession($user, 25000);
    $wallet = $user->wallet()->create(['balance' => 10000]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('charging-sessions.pay', $session), ['method' => 'wallet'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error');

    expect($wallet->fresh()->balance)->toBe(10000)
        ->and(Payment::where('charging_session_id', $session->id)->exists())->toBeFalse()
        ->and(WalletTransaction::where('charging_session_id', $session->id)->exists())->toBeFalse();
});

test('driver cannot pay another drivers charging session from their wallet', function () {
    $owner = User::factory()->create();
    $otherDriver = User::factory()->create();
    $session = makeWalletChargingSession($owner);
    $wallet = $otherDriver->wallet()->create(['balance' => 50000]);

    $this->actingAs($otherDriver)
        ->post(route('charging-sessions.pay', $session), ['method' => 'wallet'])
        ->assertNotFound();

    expect($wallet->fresh()->balance)->toBe(50000)
        ->and(Payment::where('charging_session_id', $session->id)->exists())->toBeFalse();
});
