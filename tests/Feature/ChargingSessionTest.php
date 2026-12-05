<?php

use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Location;
use App\Models\Payment;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Vehicle;

function makeChargingDriverFixture(array $overrides = []): array
{
    $user = User::factory()->create();
    $vehicle = Vehicle::create(array_merge([
        'id_user' => $user->id_user,
        'merek' => 'Test',
        'model' => 'EV',
        'nomor_polisi' => 'AB 1111 XX',
        'tipe_konektor' => 'CCS2',
    ], $overrides['vehicle'] ?? []));
    $location = Location::create([
        'nama_lokasi' => 'Stasiun Pengujian',
        'alamat' => 'Yogyakarta',
        'latitude' => -7.7956,
        'longitude' => 110.3695,
        'jam_operasional' => '24 Jam',
        'status' => 'buka',
    ]);
    $charger = Charger::create(array_merge([
        'id_locations' => $location->id_locations,
        'kode_perangkat' => 'TEST-CCS2',
        'tipe_konektor' => 'CCS2',
        'daya_kw' => 50,
        'status' => 'tersedia',
    ], $overrides['charger'] ?? []));
    $tariff = Tariff::create([
        'id_locations' => $location->id_locations,
        'harga_per_kwh' => 2500,
        'biaya_minimum' => 0,
        'biaya_parkir' => 0,
        'periode_berlaku' => today()->toDateString(),
    ]);

    return compact('user', 'vehicle', 'location', 'charger', 'tariff');
}

test('charging session relationships resolve the latest portal foreign keys', function () {
    $fixture = makeChargingDriverFixture();
    $session = ChargingSession::create([
        'id_user' => $fixture['user']->id_user,
        'id_charger' => $fixture['charger']->id_charger,
        'id_vehicle' => $fixture['vehicle']->id_vehicle,
        'id_tariff' => $fixture['tariff']->id_tariff,
        'waktu_mulai' => now()->subMinutes(20),
        'waktu_selesai' => now(),
        'energi_kwh' => 10,
        'total_biaya' => 25000,
        'status' => 'selesai',
    ]);
    $payment = Payment::create([
        'id_session' => $session->id_session,
        'metode' => 'QRIS',
        'jumlah' => 25000,
        'status' => 'berhasil',
        'waktu_pembayaran' => now(),
    ]);

    expect($fixture['user']->chargingSessions()->first()->is($session))->toBeTrue()
        ->and($fixture['vehicle']->chargingSessions()->first()->is($session))->toBeTrue()
        ->and($session->charger->is($fixture['charger']))->toBeTrue()
        ->and($session->vehicle->is($fixture['vehicle']))->toBeTrue()
        ->and($session->tariff->is($fixture['tariff']))->toBeTrue()
        ->and($session->payment->is($payment))->toBeTrue()
        ->and($payment->session->is($session))->toBeTrue();
});

test('driver cannot start a session when a managed charger is unavailable', function () {
    $fixture = makeChargingDriverFixture([
        'charger' => ['status' => 'digunakan'],
    ]);

    $this->actingAs($fixture['user'])
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 10,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('charger_id');

    expect(ChargingSession::query()->exists())->toBeFalse()
        ->and(Payment::query()->exists())->toBeFalse();
});

test('faulted chargers remain visible but cannot start new sessions', function () {
    $fixture = makeChargingDriverFixture();
    $fixture['charger']->update(['status' => 'rusak']);
    $maintenanceCharger = Charger::create([
        'id_locations' => $fixture['location']->id_locations,
        'kode_perangkat' => 'TEST-MAINTENANCE',
        'tipe_konektor' => 'CCS2',
        'daya_kw' => 50,
        'status' => 'maintenance',
    ]);

    $dashboard = $this->actingAs($fixture['user'])
        ->get(route('pengemudi.dashboard'))
        ->assertOk();

    $dashboard->assertViewHas('stations', function (array $stations) use ($fixture, $maintenanceCharger): bool {
        $ports = collect($stations)->flatMap(fn (array $station): array => $station['ports']);

        return $ports->contains(fn (array $port): bool => $port['id'] === $fixture['charger']->id_charger && $port['status'] === 'rusak')
            && $ports->contains(fn (array $port): bool => $port['id'] === $maintenanceCharger->id_charger && $port['status'] === 'maintenance');
    });

    foreach ([$fixture['charger'], $maintenanceCharger] as $charger) {
        $this->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $charger->id_charger,
            'target_energy_kwh' => 10,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('charger_id');
    }

    expect(ChargingSession::query()->exists())->toBeFalse()
        ->and(Payment::query()->exists())->toBeFalse();
});

test('driver cannot start a session using an incompatible managed charger', function () {
    $fixture = makeChargingDriverFixture([
        'charger' => ['tipe_konektor' => 'CHAdeMO'],
    ]);

    $this->actingAs($fixture['user'])
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 10,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('charger_id');

    expect(ChargingSession::query()->exists())->toBeFalse()
        ->and(Payment::query()->exists())->toBeFalse();
});

test('payment cannot be completed without a checkout in the drivers session', function () {
    $fixture = makeChargingDriverFixture();

    $this->actingAs($fixture['user'])
        ->post(route('pengemudi.payment.complete'), ['method' => 'qris'])
        ->assertRedirect(route('pengemudi.dashboard'))
        ->assertSessionHas('status', 'Sesi pembayaran tidak ditemukan. Silakan mulai dari dashboard.');

    expect(ChargingSession::query()->exists())->toBeFalse()
        ->and(Payment::query()->exists())->toBeFalse();
});

test('driver can persist simulated charging progress and record a failed payment', function () {
    $fixture = makeChargingDriverFixture();
    $operator = User::factory()->create([
        'peran' => 'operator',
        'email' => 'charging.operator@operator.com',
    ]);
    $fixture['location']->operators()->attach($operator->id_user);
    $this->travelTo(now()->startOfMinute());

    $start = $this->actingAs($fixture['user'])
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 10,
        ])
        ->assertCreated()
        ->assertJsonPath('station', 'Stasiun Pengujian');

    $sessionId = $start->json('session_id');
    expect($operator->notifications()->exists())->toBeTrue();

    $this->travel(120)->seconds();

    $this->getJson(route('pengemudi.charging.progress', $sessionId))
        ->assertOk()
        ->assertJsonPath('energy_kwh', 1.67)
        ->assertJsonPath('simulation', true);

    $this->post(route('pengemudi.charging.stop', $sessionId))
        ->assertRedirect(route('pengemudi.payment'));

    $session = ChargingSession::query()->findOrFail($sessionId);
    $payment = Payment::query()->where('id_session', $sessionId)->firstOrFail();

    expect($session->status)->toBe('selesai')
        ->and($session->energi_kwh)->toBe(1.67)
        ->and($payment->status)->toBe('pending')
        ->and($fixture['charger']->fresh()->status)->toBe('tersedia');

    $this->get(route('pengemudi.payment'))
        ->assertOk()
        ->assertSee('Simulasi lokal untuk demonstrasi');

    $this->post(route('pengemudi.payment.complete'), [
        'method' => 'va',
        'provider' => 'BRI',
        'outcome' => 'failure',
    ])->assertRedirect(route('pengemudi.riwayat'));

    expect($payment->fresh()->status)->toBe('gagal')
        ->and($payment->fresh()->metode)->toBe('va:BRI');

    $this->get(route('pengemudi.riwayat'))
        ->assertOk()
        ->assertSee('Gagal (simulasi)')
        ->assertSee('EVCH-');

    $this->actingAs($operator)
        ->get(route('operator.dashboard'))
        ->assertOk()
        ->assertSee('Sesi pengisian baru');

    $notification = $fixture['user']->notifications()->latest()->firstOrFail();
    $this->actingAs($fixture['user'])
        ->from(route('pengemudi.dashboard'))
        ->patch(route('pengemudi.notifications.read', $notification->id))
        ->assertRedirect(route('pengemudi.dashboard'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('driver cannot start another session while one is active or read another drivers progress', function () {
    $fixture = makeChargingDriverFixture();
    $otherDriver = User::factory()->create();
    Vehicle::create([
        'id_user' => $otherDriver->id_user,
        'merek' => 'Other',
        'model' => 'EV',
        'nomor_polisi' => 'AB 2222 XX',
        'tipe_konektor' => 'CCS2',
    ]);

    $start = $this->actingAs($fixture['user'])
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 10,
        ])
        ->assertCreated();

    $sessionId = $start->json('session_id');

    $this->actingAs($otherDriver)
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 10,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('charger_id');

    $this->getJson(route('pengemudi.charging.progress', $sessionId))
        ->assertNotFound();
});

test('driver can mark a persistent demo payment as successful', function () {
    $fixture = makeChargingDriverFixture();

    $start = $this->actingAs($fixture['user'])
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 1,
        ])
        ->assertCreated();

    $sessionId = $start->json('session_id');
    $this->travel(72)->seconds();
    $this->post(route('pengemudi.charging.stop', $sessionId))
        ->assertRedirect(route('pengemudi.payment'));

    $payment = Payment::query()->where('id_session', $sessionId)->firstOrFail();
    expect($payment->status)->toBe('pending');

    $this->post(route('pengemudi.payment.complete'), [
        'method' => 'qris',
        'outcome' => 'success',
    ])->assertRedirect(route('pengemudi.riwayat'));

    expect($payment->fresh()->status)->toBe('berhasil');
    $this->get(route('pengemudi.riwayat'))
        ->assertOk()
        ->assertSee('Berhasil (simulasi)');
});

test('driver cannot settle another drivers pending payment', function () {
    $fixture = makeChargingDriverFixture();
    $start = $this->actingAs($fixture['user'])
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 1,
        ])
        ->assertCreated();

    $sessionId = $start->json('session_id');
    $this->post(route('pengemudi.charging.stop', $sessionId))
        ->assertRedirect(route('pengemudi.payment'));
    $payment = Payment::query()->where('id_session', $sessionId)->firstOrFail();

    $otherDriver = User::factory()->create();
    $this->actingAs($otherDriver)
        ->withSession([
            'pengemudi.checkout' => [
                'payment_id' => $payment->id_payment,
                'invoice' => 'EVCH-FOREIGN',
            ],
        ])
        ->post(route('pengemudi.payment.complete'), [
            'method' => 'qris',
            'outcome' => 'success',
        ])
        ->assertNotFound();

    expect($payment->fresh()->status)->toBe('pending');
});
