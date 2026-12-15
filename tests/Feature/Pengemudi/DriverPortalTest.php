<?php

use App\Models\EwalletBalance;
use App\Models\User;
use App\Models\Vehicle;

test('driver can record a payment selection in payment history', function () {
    $user = User::factory()->create();
    EwalletBalance::create([
        'id_user' => $user->id_user,
        'provider' => 'DANA',
        'saldo' => 100000,
    ]);

    $this->actingAs($user);

    $this->get(route('pengemudi.dashboard'))
        ->assertOk()
        ->assertSee('Beranda')
        ->assertDontSee('FR-')
        ->assertDontSee('NFR-')
        ->assertSee('Belum ada kendaraan');
    $this->get(route('pengemudi.riwayat'))->assertOk();
    $this->get(route('pengemudi.profile.edit'))->assertOk();

    $this->post(route('pengemudi.charging.finish'), [
        'station' => 'SPKLU PLN UGM Bulaksumur',
        'charger' => 'UGM-CCS2-01',
        'energy_kwh' => 14.2,
    ])
        ->assertRedirect(route('pengemudi.payment'));

    $this->get(route('pengemudi.payment'))
        ->assertOk()
        ->assertSee('Pilih metode pembayaran')
        ->assertSee('Konfirmasi pembayaran')
        ->assertSee('Saldo tersedia')
        ->assertDontSee('Hasil simulasi')
        ->assertDontSee('Instruksi')
        ->assertDontSee('name="outcome"', false)
        ->assertDontSee('simulasi')
        ->assertDontSee('8808 1234 5678 9012')
        ->assertDontSee('DEMO')
        ->assertSee('SPKLU PLN UGM Bulaksumur')
        ->assertSee('14,2 kWh');

    $this->post(route('pengemudi.payment.complete'), [
        'method' => 'va',
        'provider' => 'BRI',
        'outcome' => 'success',
    ])->assertRedirect(route('pengemudi.riwayat'))
        ->assertSessionHas('payment_recorded');

    $this->get(route('pengemudi.riwayat'))
        ->assertOk()
        ->assertSee('BRI')
        ->assertSee('Tercatat')
        ->assertSee('EVCH-')
        ->assertDontSee('berhasil (simulasi)')
        ->assertDontSee('DEMO-');
});

test('payment history rejects a provider that does not match the selected method', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('pengemudi.charging.finish'), [
            'station' => 'SPKLU PLN Malioboro Utama',
            'charger' => 'MAL-CCS2-01',
            'energy_kwh' => 13,
        ]);

    $this->get(route('pengemudi.payment'))->assertOk();

    $this->post(route('pengemudi.payment.complete'), [
        'method' => 'va',
        'provider' => 'GoPay',
    ])->assertSessionHasErrors('provider');
});

test('driver can record QRIS and e-wallet selections in history', function () {
    $user = User::factory()->create();
    EwalletBalance::create([
        'id_user' => $user->id_user,
        'provider' => 'DANA',
        'saldo' => 100000,
    ]);
    $this->actingAs($user);

    foreach ([
        ['method' => 'qris', 'outcome' => 'success'],
        ['method' => 'ewallet', 'provider' => 'DANA', 'outcome' => 'success'],
    ] as $payment) {
        $this->post(route('pengemudi.charging.finish'), [
            'station' => 'SPKLU PLN UGM Bulaksumur',
            'charger' => 'UGM-CCS2-01',
            'energy_kwh' => 13.5,
        ])->assertRedirect(route('pengemudi.payment'));

        $this->post(route('pengemudi.payment.complete'), $payment)
            ->assertRedirect(route('pengemudi.riwayat'));
    }

    $this->get(route('pengemudi.riwayat'))
        ->assertOk()
        ->assertSee('QRIS')
        ->assertSee('DANA')
        ->assertSee('Tercatat');

    expect((float) EwalletBalance::query()->where('id_user', $user->id_user)->where('provider', 'DANA')->value('saldo'))->toBe(66695.0);
});

test('dashboard shows the authenticated driver vehicle', function () {
    $user = User::factory()->create();

    Vehicle::create([
        'id_user' => $user->id_user,
        'merek' => 'Hyundai',
        'model' => 'Ioniq 5',
        'nomor_polisi' => 'AB 1234 XX',
        'tipe_konektor' => 'CCS2',
    ]);

    $this->actingAs($user)
        ->get(route('pengemudi.dashboard'))
        ->assertOk()
        ->assertSee('Hyundai Ioniq 5')
        ->assertSee('AB 1234 XX')
        ->assertSee('CCS2')
        ->assertDontSee('350 kW DC');
});

test('legacy simulated payment history is not presented as verified', function () {
    $driver = User::factory()->create();

    $this->actingAs($driver)->withSession([
        'pengemudi.payment_history' => [[
            'invoice' => 'DEMO-20261117-ABCD',
            'station' => 'SPKLU PLN UGM Bulaksumur',
            'charger' => 'Port 1 · CCS2 Fast',
            'paid_at' => now()->toIso8601String(),
            'energy_kwh' => 10,
            'amount' => 24670,
            'method' => 'va',
            'provider' => 'BRI',
            'status' => 'berhasil (simulasi)',
        ]],
    ])->get(route('pengemudi.riwayat'))
        ->assertOk()
        ->assertSee('EVCH-20261117-ABCD')
        ->assertSee('Tercatat')
        ->assertDontSee('DEMO')
        ->assertDontSee('simulasi');
});

test('driver cannot start charging through a connector unsupported by their vehicle', function () {
    $driver = User::factory()->create();
    Vehicle::create([
        'id_user' => $driver->id_user,
        'merek' => 'Hyundai',
        'model' => 'Ioniq 5',
        'nomor_polisi' => 'AB 1234 EV',
        'tipe_konektor' => 'CCS2',
    ]);

    $this->actingAs($driver)
        ->post(route('pengemudi.charging.finish'), [
            'station' => 'SPKLU Area Gejayan',
            'charger' => 'GJY-CHD-02',
            'energy_kwh' => 10,
        ])
        ->assertSessionHasErrors('charger');
});

test('CCS2 vehicle cannot use a Type 2 port', function () {
    $driver = User::factory()->create();
    Vehicle::create([
        'id_user' => $driver->id_user,
        'merek' => 'Hyundai',
        'model' => 'Ioniq 5',
        'nomor_polisi' => 'AB 1234 EV',
        'tipe_konektor' => 'CCS2',
    ]);

    $this->actingAs($driver)
        ->post(route('pengemudi.charging.finish'), [
            'station' => 'SPKLU Area Kotabaru',
            'charger' => 'KTB-T2-02',
            'energy_kwh' => 10,
        ])
        ->assertSessionHasErrors('charger');
});

test('dashboard includes the expanded connector-aware station list', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('pengemudi.dashboard'))
        ->assertOk()
        ->assertSee('SPKLU Area Godean')
        ->assertSee('CHAdeMO')
        ->assertSee('Gunakan lokasi saya')
        ->assertSee('Jarak maksimum');
});

test('driver dashboard exposes station coordinates for distance calculation', function () {
    $driver = User::factory()->create();
    Location::create([
        'nama_lokasi' => 'Stasiun Berkoordinat',
        'alamat' => 'Yogyakarta',
        'latitude' => -7.7956,
        'longitude' => 110.3695,
        'jam_operasional' => '24 Jam',
        'status' => 'buka',
    ]);

    $this->actingAs($driver)
        ->get(route('pengemudi.dashboard'))
        ->assertOk()
        ->assertSee('Stasiun Berkoordinat')
        ->assertSee('-7.7956,110.3695', false)
        ->assertSee('Aktifkan lokasi');
});

test('driver portal pages render consistent sidebar navigation and geolocation distance support', function () {
    $driver = User::factory()->create();

    foreach ([
        route('pengemudi.dashboard'),
        route('pengemudi.vehicle.edit'),
        route('pengemudi.riwayat'),
        route('pengemudi.support.index'),
        route('pengemudi.profile.edit'),
    ] as $url) {
        $response = $this->actingAs($driver)
            ->get($url);

        $response
            ->assertOk()
            ->assertSee(route('pengemudi.dashboard'), false)
            ->assertSee(route('pengemudi.vehicle.edit'), false)
            ->assertSee(route('pengemudi.riwayat'), false)
            ->assertSee(route('notifications.index'), false)
            ->assertSee('data-notification-button', false)
            ->assertSee(route('pengemudi.support.index'), false)
            ->assertSee(route('pengemudi.profile.edit'), false)
            ->assertSee('Keluar');

        expect(substr_count($response->getContent(), route('notifications.index')))->toBe(1);
    }

    $this->actingAs($driver)
        ->get(route('pengemudi.dashboard'))
        ->assertOk()
        ->assertSee('stationDistanceKm', false)
        ->assertSee('requestUserLocation', false)
        ->assertSee('placeholder="Contoh: 20"', false)
        ->assertSee('Ada port cocok tersedia')
        ->assertSee('portIsCompatible(port)', false)
        ->assertSee('stationAvailabilityLabel(station)', false)
        ->assertSee('Ada port rusak/maintenance', false)
        ->assertSee('faultLabel', false)
        ->assertSee('Tidak sesuai', false)
        ->assertDontSee('L.polyline', false)
        ->assertDontSee('map.fitBounds', false)
        ->assertDontSee('Garis menunjukkan perkiraan jarak langsung')
        ->assertSee('Hentikan Charging')
        ->assertDontSee('Bisa dihentikan kapan saja')
        ->assertDontSee('Lokasi terdaftar');
});

test('operator without assigned locations sees friendly guidance instead of broken create links', function () {
    $operator = User::factory()->create([
        'peran' => 'operator',
        'email' => 'unassigned@operator.com',
    ]);

    $this->actingAs($operator)
        ->get(route('operator.locations.index'))
        ->assertOk()
        ->assertDontSee(route('operator.locations.create'), false);

    $this->actingAs($operator)
        ->get(route('operator.chargers.index'))
        ->assertOk()
        ->assertDontSee(route('operator.chargers.create'), false);

    $this->actingAs($operator)
        ->get(route('operator.tariffs.index'))
        ->assertOk()
        ->assertDontSee(route('operator.tariffs.create'), false);
});
