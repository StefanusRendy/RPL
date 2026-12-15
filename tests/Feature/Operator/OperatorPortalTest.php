<?php

use App\Models\AuditLog;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Location;
use App\Models\Payment;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

function operatorPortalUser(): User
{
    $operator = User::factory()->create([
        'peran' => 'operator',
        'email' => 'portal.operator@operator.com',
    ]);

    $location = Location::create([
        'nama_lokasi' => 'Lokasi Tugas Operator',
        'alamat' => 'Alamat lokasi tugas',
        'jam_operasional' => '24 Jam',
        'status' => 'buka',
    ]);
    $operator->assignedLocations()->attach($location->id_locations);

    return $operator;
}

function createOperatorReportFixture(
    User $driver,
    string $suffix,
    string $sessionStatus = 'selesai',
    string $chargerStatus = 'rusak',
    ?User $operator = null,
): array {
    $now = now();
    $locationId = DB::table('locations')->insertGetId([
        'nama_lokasi' => 'Lokasi '.$suffix,
        'alamat' => 'Alamat '.$suffix,
        'jam_operasional' => '24 Jam',
        'status' => 'buka',
        'created_at' => $now,
        'updated_at' => $now,
    ], 'id_locations');
    $operator?->assignedLocations()->attach($locationId);
    $chargerId = DB::table('chargers')->insertGetId([
        'id_locations' => $locationId,
        'kode_perangkat' => 'OP-'.$suffix,
        'tipe_konektor' => 'CCS2',
        'daya_kw' => 50,
        'status' => $chargerStatus,
        'created_at' => $now,
        'updated_at' => $now,
    ], 'id_charger');
    $tariffId = DB::table('tariffs')->insertGetId([
        'id_locations' => $locationId,
        'harga_per_kwh' => 2500,
        'biaya_minimum' => 0,
        'biaya_parkir' => 0,
        'periode_berlaku' => $now->toDateString(),
        'created_at' => $now,
        'updated_at' => $now,
    ], 'id_tariff');
    $vehicleId = DB::table('vehicles')->insertGetId([
        'id_user' => $driver->id_user,
        'merek' => 'Mobil',
        'model' => 'Listrik',
        'nomor_polisi' => 'OP-'.$suffix,
        'tipe_konektor' => 'CCS2',
        'created_at' => $now,
        'updated_at' => $now,
    ], 'id_vehicle');
    $sessionId = DB::table('charging_sessions')->insertGetId([
        'id_user' => $driver->id_user,
        'id_charger' => $chargerId,
        'id_vehicle' => $vehicleId,
        'id_tariff' => $tariffId,
        'waktu_mulai' => $now->copy()->subHours(2),
        'waktu_selesai' => $sessionStatus === 'selesai' ? $now->copy()->subHour() : null,
        'energi_kwh' => $sessionStatus === 'selesai' ? 20 : 0,
        'total_biaya' => $sessionStatus === 'selesai' ? 50000 : 0,
        'status' => $sessionStatus,
        'created_at' => $now,
        'updated_at' => $now,
    ], 'id_session');

    $paymentId = null;
    if ($sessionStatus === 'selesai') {
        $paymentId = DB::table('payments')->insertGetId([
            'id_session' => $sessionId,
            'metode' => 'kartu',
            'jumlah' => 50000,
            'status' => 'berhasil',
            'waktu_pembayaran' => $now->copy()->subHour(),
            'created_at' => $now,
            'updated_at' => $now,
        ], 'id_payment');
    }

    return compact('locationId', 'chargerId', 'tariffId', 'sessionId', 'paymentId');
}

test('operator can manage locations chargers and tariffs with audit history', function () {
    $operator = operatorPortalUser();

    $this->actingAs($operator)
        ->get(route('operator.dashboard'))
        ->assertOk()
        ->assertSee('data-notification-button', false)
        ->assertSee('Beranda operasional')
        ->assertDontSee('Ringkasan operasional')
        ->assertDontSee('FR-03')
        ->assertDontSee('FR-09');

    $this->actingAs($operator)
        ->get(route('operator.locations.create'))
        ->assertOk()
        ->assertSee('id="location-picker"', false)
        ->assertSee('Pilih titik lokasi pada peta')
        ->assertSee('placeholder="Contoh: SPKLU Area Sagan"', false)
        ->assertSee('placeholder="Contoh: -7.7956"', false)
        ->assertSee('L.map', false)
        ->assertSee('map.on', false);

    $this->actingAs($operator)
        ->post(route('operator.locations.store'), [
            'nama_lokasi' => 'SPKLU Operator',
            'alamat' => 'Jl. Merdeka No. 10',
            'latitude' => '-6.20000000',
            'longitude' => '106.81666600',
            'jam_operasional' => '24 Jam',
            'status' => 'buka',
        ])
        ->assertRedirect(route('operator.locations.index'));

    $location = Location::query()->where('nama_lokasi', 'SPKLU Operator')->firstOrFail();

    $this->post(route('operator.chargers.store'), [
        'id_locations' => $location->id_locations,
        'kode_perangkat' => 'OP-CHARGER-1',
        'tipe_konektor' => 'CCS2',
        'daya_kw' => '50.00',
        'status' => 'tersedia',
    ])->assertRedirect(route('operator.chargers.index'));

    $this->post(route('operator.tariffs.store'), [
        'id_locations' => $location->id_locations,
        'harga_per_kwh' => '2500.00',
        'biaya_minimum' => '0.00',
        'biaya_parkir' => '0.00',
        'periode_berlaku' => today()->toDateString(),
    ])->assertRedirect(route('operator.tariffs.index'));

    expect(AuditLog::query()->where('action', 'lokasi.created')->value('actor_id'))->toBe($operator->id_user)
        ->and(AuditLog::query()->where('action', 'charger.created')->value('actor_id'))->toBe($operator->id_user)
        ->and(AuditLog::query()->where('action', 'tarif.created')->value('actor_id'))->toBe($operator->id_user);
});

test('operator can review failed payments and the dashboard alert disappears', function () {
    $operator = operatorPortalUser();
    $driver = User::factory()->create();
    $fixture = createOperatorReportFixture($driver, 'FAILED', 'selesai', 'tersedia', $operator);

    DB::table('payments')
        ->where('id_payment', $fixture['paymentId'])
        ->update(['status' => 'gagal']);

    $this->actingAs($operator)
        ->get(route('operator.dashboard'))
        ->assertOk()
        ->assertSee('1 pembayaran gagal atau kedaluwarsa')
        ->assertSee('Tinjau')
        ->assertDontSee('Buka laporan');

    $this->get(route('operator.reports.index', [
        'from' => today()->toDateString(),
        'until' => today()->toDateString(),
    ]))->assertOk();

    $this->get(route('operator.dashboard'))
        ->assertOk()
        ->assertDontSee('pembayaran gagal atau kedaluwarsa')
        ->assertDontSee('Tinjau');
});

test('operator can review usage transactions and device faults with filters and CSV export', function () {
    $operator = operatorPortalUser();
    $driver = User::factory()->create(['nama' => 'Pengemudi Laporan']);
    $fixture = createOperatorReportFixture($driver, 'REPORT', operator: $operator);

    $filters = [
        'from' => now()->subDays(3)->toDateString(),
        'until' => now()->toDateString(),
        'location_id' => $fixture['locationId'],
        'charger_id' => $fixture['chargerId'],
    ];

    $this->actingAs($operator)
        ->get(route('operator.reports.index', $filters))
        ->assertOk()
        ->assertSee('Pengemudi Laporan')
        ->assertSee('SPKLU')
        ->assertSee('50.000')
        ->assertSee('Rusak');

    $response = $this->get(route('operator.reports.export', $filters));
    $response->assertOk()->assertDownload();
    expect($response->streamedContent())
        ->toContain('Pengemudi Laporan')
        ->toContain('Perangkat rusak atau dalam perawatan');
});

test('operator cannot mark a charger available while a charging session is active', function () {
    $operator = operatorPortalUser();
    $driver = User::factory()->create();
    $fixture = createOperatorReportFixture($driver, 'ACTIVE', 'berlangsung', 'digunakan', $operator);

    $this->actingAs($operator)
        ->put(route('operator.chargers.update', $fixture['chargerId']), [
            'id_locations' => $fixture['locationId'],
            'kode_perangkat' => 'OP-ACTIVE',
            'tipe_konektor' => 'CCS2',
            'daya_kw' => '50.00',
            'status' => 'tersedia',
        ])
        ->assertSessionHasErrors('status');

    expect(DB::table('chargers')->where('id_charger', $fixture['chargerId'])->value('status'))->toBe('digunakan');
});

test('charger fault updates notify assigned operators and drivers with active sessions', function () {
    foreach (['rusak', 'maintenance'] as $faultStatus) {
        $operator = User::factory()->create([
            'peran' => 'operator',
            'email' => 'fault-'.$faultStatus.'@operator.com',
        ]);
        $inactiveOperator = User::factory()->create([
            'peran' => 'operator',
            'status_akun' => 'nonaktif',
            'email' => 'inactive-fault-'.$faultStatus.'@operator.com',
        ]);
        $unassignedOperator = User::factory()->create([
            'peran' => 'operator',
            'email' => 'unassigned-fault-'.$faultStatus.'@operator.com',
        ]);
        $driver = User::factory()->create();
        $unrelatedDriver = User::factory()->create();
        $fixture = createOperatorReportFixture(
            $driver,
            'FAULT-'.strtoupper($faultStatus),
            'berlangsung',
            'digunakan',
        );
        Location::query()->findOrFail($fixture['locationId'])
            ->operators()
            ->attach([$operator->id_user, $inactiveOperator->id_user]);

        $this->actingAs($operator)
            ->put(route('operator.chargers.update', $fixture['chargerId']), [
                'id_locations' => $fixture['locationId'],
                'kode_perangkat' => 'OP-FAULT-'.strtoupper($faultStatus),
                'tipe_konektor' => 'CCS2',
                'daya_kw' => '50.00',
                'status' => $faultStatus,
            ])
            ->assertRedirect(route('operator.chargers.index'));

        $operatorNotification = $operator->notifications()->firstOrFail();
        $driverNotification = $driver->notifications()->firstOrFail();

        expect($operatorNotification->data['title'])->toBe('Charger bermasalah')
            ->and($operatorNotification->data['message'])->toContain('OP-FAULT-'.strtoupper($faultStatus))
            ->and($driverNotification->data['message'])->toContain('Hubungi operator terkait.')
            ->and($inactiveOperator->notifications()->exists())->toBeFalse()
            ->and($unassignedOperator->notifications()->exists())->toBeFalse()
            ->and($unrelatedDriver->notifications()->exists())->toBeFalse();

        $this->put(route('operator.chargers.update', $fixture['chargerId']), [
            'id_locations' => $fixture['locationId'],
            'kode_perangkat' => 'OP-FAULT-'.strtoupper($faultStatus),
            'tipe_konektor' => 'CCS2',
            'daya_kw' => '50.00',
            'status' => $faultStatus === 'rusak' ? 'maintenance' : 'rusak',
        ])->assertRedirect(route('operator.chargers.index'));

        expect($operator->notifications()->count())->toBe(1)
            ->and($driver->notifications()->count())->toBe(1);
    }
});

test('completed sessions are automatically recorded with operator actor and transaction values', function () {
    $operator = operatorPortalUser();
    $driver = User::factory()->create();
    $fixture = createOperatorReportFixture($driver, 'COMPLETE', 'berlangsung', 'digunakan', $operator);

    $this->actingAs($operator);

    $session = ChargingSession::query()->findOrFail($fixture['sessionId']);
    $session->fill([
        'waktu_selesai' => now(),
        'energi_kwh' => 32.5,
        'total_biaya' => 81250,
        'status' => 'selesai',
    ])->save();

    $log = AuditLog::query()->where('action', 'sesi.transaksi_selesai')->firstOrFail();

    expect($log->actor_id)->toBe($operator->id_user)
        ->and((float) $log->new_values['energi_kwh'])->toBe(32.5)
        ->and((float) $log->new_values['total_biaya'])->toBe(81250.0);
});

test('operator-managed locations and tariffs feed driver checkout and operator reports', function () {
    $operator = operatorPortalUser();

    $this->actingAs($operator)
        ->post(route('operator.locations.store'), [
            'nama_lokasi' => 'SPKLU Terhubung',
            'alamat' => 'Jl. Sudirman No. 8',
            'latitude' => '-6.20000000',
            'longitude' => '106.81666600',
            'jam_operasional' => '24 Jam',
            'status' => 'buka',
        ])->assertRedirect(route('operator.locations.index'));

    $location = Location::query()->where('nama_lokasi', 'SPKLU Terhubung')->firstOrFail();
    $this->post(route('operator.chargers.store'), [
        'id_locations' => $location->id_locations,
        'kode_perangkat' => 'OP-PERSIST',
        'tipe_konektor' => 'CCS2',
        'daya_kw' => '50.00',
        'status' => 'tersedia',
    ])->assertRedirect(route('operator.chargers.index'));

    $this->post(route('operator.tariffs.store'), [
        'id_locations' => $location->id_locations,
        'harga_per_kwh' => '3000.00',
        'biaya_minimum' => '35000.00',
        'biaya_parkir' => '2000.00',
        'periode_berlaku' => today()->toDateString(),
    ])->assertRedirect(route('operator.tariffs.index'));

    $driver = User::factory()->create(['nama' => 'Pengemudi Operator']);
    $vehicle = Vehicle::create([
        'id_user' => $driver->id_user,
        'merek' => 'Mobil',
        'model' => 'Listrik',
        'nomor_polisi' => 'OP-PERSIST',
        'tipe_konektor' => 'CCS2',
    ]);

    $this->actingAs($driver)
        ->get(route('pengemudi.dashboard'))
        ->assertOk()
        ->assertSee('SPKLU Terhubung')
        ->assertDontSee('SPKLU PLN UGM Bulaksumur');

    $this->travelTo(now()->startOfMinute());
    $chargerId = DB::table('chargers')->where('kode_perangkat', 'OP-PERSIST')->value('id_charger');
    $start = $this->actingAs($driver)
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $chargerId,
            'target_energy_kwh' => 10,
        ])
        ->assertCreated();

    $this->travel(12)->seconds();
    $sessionId = $start->json('session_id');
    $this->postJson(route('pengemudi.charging.stop', $sessionId))
        ->assertOk()
        ->assertJsonPath('redirect_url', route('pengemudi.payment'));

    $this->get(route('pengemudi.payment'))
        ->assertOk()
        ->assertSee('Rp 37.000')
        ->assertSee('Rp 18.000');

    $this->post(route('pengemudi.payment.complete'), [
        'method' => 'qris',
        'outcome' => 'success',
    ])
        ->assertRedirect(route('pengemudi.riwayat'));

    $session = ChargingSession::query()->where('id_user', $driver->id_user)->firstOrFail();
    $payment = Payment::query()->where('id_session', $session->id_session)->firstOrFail();

    expect($session->id_vehicle)->toBe($vehicle->id_vehicle)
        ->and($session->status)->toBe('selesai')
        ->and((float) $session->total_biaya)->toBe(37000.0)
        ->and($payment->status)->toBe('berhasil')
        ->and(AuditLog::query()->where('action', 'sesi.transaksi_selesai')->where('actor_id', $driver->id_user)->exists())->toBeTrue();

    $this->actingAs($operator)
        ->get(route('operator.reports.index', [
            'from' => today()->toDateString(),
            'until' => today()->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('Pengemudi Operator')
        ->assertSee('OP-PERSIST')
        ->assertSee('37.000');
});

test('operator routes are not accessible to drivers or administrators', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('operator.locations.index'))
        ->assertForbidden();

    $this->actingAs(User::factory()->create(['peran' => 'admin']))
        ->get(route('operator.tariffs.index'))
        ->assertForbidden();
});

test('operator can only access locations assigned by an administrator', function () {
    $operator = operatorPortalUser();
    $otherLocation = Location::create([
        'nama_lokasi' => 'Lokasi Operator Lain',
        'alamat' => 'Alamat operator lain',
        'jam_operasional' => '24 Jam',
        'status' => 'buka',
    ]);
    $otherCharger = DB::table('chargers')->insertGetId([
        'id_locations' => $otherLocation->id_locations,
        'kode_perangkat' => 'OTHER-CHARGER',
        'tipe_konektor' => 'CCS2',
        'daya_kw' => 50,
        'status' => 'tersedia',
        'created_at' => now(),
        'updated_at' => now(),
    ], 'id_charger');
    $otherTariff = DB::table('tariffs')->insertGetId([
        'id_locations' => $otherLocation->id_locations,
        'harga_per_kwh' => 2500,
        'biaya_minimum' => 0,
        'biaya_parkir' => 0,
        'periode_berlaku' => today()->toDateString(),
        'created_at' => now(),
        'updated_at' => now(),
    ], 'id_tariff');

    $this->actingAs($operator)
        ->get(route('operator.locations.index'))
        ->assertOk()
        ->assertDontSee('Lokasi Operator Lain');

    $this->get(route('operator.locations.edit', $otherLocation->id_locations))->assertNotFound();
    $this->get(route('operator.chargers.edit', $otherCharger))->assertNotFound();
    $this->get(route('operator.tariffs.edit', $otherTariff))->assertNotFound();
    $this->get(route('operator.reports.index', ['location_id' => $otherLocation->id_locations]))->assertNotFound();
});

test('operator without a location assignment cannot manage operational records', function () {
    $operator = User::factory()->create([
        'peran' => 'operator',
        'email' => 'unassigned@operator.com',
    ]);

    $this->actingAs($operator)
        ->get(route('operator.locations.create'))
        ->assertForbidden();

    $this->get(route('operator.chargers.create'))->assertForbidden();
    $this->get(route('operator.tariffs.create'))->assertForbidden();
});
