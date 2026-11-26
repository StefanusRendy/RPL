<?php

use App\Models\User;
use App\Models\Vehicle;

test('driver can register and update vehicle details', function () {
    $driver = User::factory()->create();

    $this->actingAs($driver)
        ->get(route('pengemudi.vehicle.edit'))
        ->assertOk()
        ->assertSee('Tambahkan kendaraan')
        ->assertSee('Merek mobil')
        ->assertSee('Port / tipe konektor');

    $details = [
        'merek' => 'Hyundai',
        'model' => 'Ioniq 5',
        'nomor_polisi' => 'B 1234 EV',
        'tipe_konektor' => 'CCS2',
    ];

    $this->put(route('pengemudi.vehicle.update'), $details)
        ->assertRedirect(route('pengemudi.vehicle.edit'))
        ->assertSessionHas('status');

    $vehicle = Vehicle::query()->where('id_user', $driver->id_user)->firstOrFail();
    expect($vehicle->merek)->toBe('Hyundai')
        ->and($vehicle->model)->toBe('Ioniq 5')
        ->and($vehicle->tipe_konektor)->toBe('CCS2');

    $this->get(route('pengemudi.dashboard'))
        ->assertOk()
        ->assertSee('Hyundai Ioniq 5')
        ->assertSee('B 1234 EV')
        ->assertSee('CCS2');

    $this->put(route('pengemudi.vehicle.update'), [
        ...$details,
        'model' => 'Kona Electric',
    ])->assertRedirect(route('pengemudi.vehicle.edit'));

    expect(Vehicle::query()->where('id_user', $driver->id_user)->count())->toBe(1)
        ->and($vehicle->fresh()->model)->toBe('Kona Electric');
});

test('driver cannot update another drivers vehicle and must select a supported connector', function () {
    $owner = User::factory()->create();
    $otherDriver = User::factory()->create();
    $vehicle = Vehicle::create([
        'id_user' => $owner->id_user,
        'merek' => 'Hyundai',
        'model' => 'Ioniq 5',
        'nomor_polisi' => 'B 5678 EV',
        'tipe_konektor' => 'CCS2',
    ]);

    $this->actingAs($otherDriver)
        ->put(route('pengemudi.vehicle.update'), [
            'merek' => 'BYD',
            'model' => 'Atto 3',
            'nomor_polisi' => 'B 9876 EV',
            'tipe_konektor' => 'Unsupported',
        ])
        ->assertSessionHasErrors('tipe_konektor');

    expect($vehicle->fresh()->merek)->toBe('Hyundai')
        ->and(Vehicle::query()->where('id_user', $otherDriver->id_user)->exists())->toBeFalse();
});
