<?php

use App\Models\AuditLog;
use App\Models\ChargingSession;
use App\Models\Location;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

function operatorPortalUser(): User
{
    return User::factory()->create([
        'peran' => 'operator',
        'email' => 'portal.operator@operator.com',
    ]);
}

function createOperatorReportFixture(User $driver, string $suffix, string $sessionStatus = 'selesai', string $chargerStatus = 'rusak'): array
{
    $now = now();
    $locationId = DB::table('locations')->insertGetId([
        'nama_lokasi' => 'Lokasi '.$suffix,
        'alamat' => 'Alamat '.$suffix,
        'jam_operasional' => '24 Jam',
        'status' => 'buka',
        'created_at' => $now,
        'updated_at' => $now,
    ], 'id_locations');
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

test('operator can review usage transactions and device faults with filters and CSV export', function () {
    $operator = operatorPortalUser();
    $driver = User::factory()->create(['nama' => 'Pengemudi Laporan']);
    $fixture = createOperatorReportFixture($driver, 'REPORT');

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
    $fixture = createOperatorReportFixture($driver, 'ACTIVE', 'berlangsung', 'digunakan');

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

test('completed sessions are automatically recorded with operator actor and transaction values', function () {
    $operator = operatorPortalUser();
    $driver = User::factory()->create();
    $fixture = createOperatorReportFixture($driver, 'COMPLETE', 'berlangsung', 'digunakan');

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

    $this->post(route('pengemudi.charging.finish'), [
        'station' => 'SPKLU Terhubung',
        'location_id' => $location->id_locations,
        'charger' => DB::table('chargers')->where('kode_perangkat', 'OP-PERSIST')->value('id_charger'),
        'energy_kwh' => '10',
    ])->assertRedirect(route('pengemudi.payment'));

    $this->get(route('pengemudi.payment'))
        ->assertOk()
        ->assertSee('Rp 37.000')
        ->assertSee('Rp 5.000');

    $this->post(route('pengemudi.payment.complete'), ['method' => 'qris'])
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
