<?php

use App\Models\AuditLog;
use App\Models\Charger;
use App\Models\Payment;
use App\Models\PaymentHistory;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function createAdminReportFixture(User $driver, string $suffix, string $chargerStatus = 'tersedia'): array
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
        'kode_perangkat' => 'CH-'.$suffix,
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
        'nomor_polisi' => 'B-'.$suffix,
        'tipe_konektor' => 'CCS2',
        'created_at' => $now,
        'updated_at' => $now,
    ], 'id_vehicle');
    $sessionId = DB::table('charging_sessions')->insertGetId([
        'id_user' => $driver->id_user,
        'id_charger' => $chargerId,
        'id_vehicle' => $vehicleId,
        'id_tariff' => $tariffId,
        'waktu_mulai' => $now->copy()->subDays(2),
        'waktu_selesai' => $now->copy()->subDays(2)->addMinutes(30),
        'energi_kwh' => 20,
        'total_biaya' => 50000,
        'status' => 'selesai',
        'created_at' => $now,
        'updated_at' => $now,
    ], 'id_session');
    $paymentId = DB::table('payments')->insertGetId([
        'id_session' => $sessionId,
        'metode' => 'kartu',
        'jumlah' => 50000,
        'status' => 'berhasil',
        'waktu_pembayaran' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ], 'id_payment');

    return compact('locationId', 'chargerId', 'sessionId', 'paymentId');
}

test('admin report filters charging usage and exports CSV', function () {
    $admin = User::factory()->create(['peran' => 'admin', 'email' => 'report@admin.com']);
    $driver = User::factory()->create();
    $first = createAdminReportFixture($driver, 'REPORT-1', 'rusak');
    createAdminReportFixture($driver, 'REPORT-2');

    $query = [
        'from' => now()->subDays(4)->toDateString(),
        'until' => now()->toDateString(),
        'location_id' => $first['locationId'],
        'charger_id' => $first['chargerId'],
    ];

    $reportResponse = $this->actingAs($admin)
        ->get(route('admin.reports.index', $query))
        ->assertOk()
        ->assertSee('CH-REPORT-1')
        ->assertSee('20,00')
        ->assertSee('Rp 50.000')
        ->assertSee('Perangkat rusak atau dalam perawatan')
        ->assertSee('Laporan operasional');
    expect(substr_count($reportResponse->getContent(), 'CH-REPORT-2'))->toBe(1);

    $response = $this->get(route('admin.reports.export', $query));
    $response->assertOk()
        ->assertDownload('laporan-spklu-'.str_replace('-', '', $query['from']).'-'.str_replace('-', '', $query['until']).'.csv');
    expect($response->streamedContent())
        ->toContain('CH-REPORT-1')
        ->toContain('Perangkat rusak atau dalam perawatan')
        ->not->toContain('CH-REPORT-2');
});

test('admin can save settings and the change is audited', function () {
    $admin = User::factory()->create(['peran' => 'admin', 'email' => 'settings@admin.com']);

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'site_name' => 'EVCharge Nusantara',
            'support_email' => 'bantuan@evcharge.test',
            'support_phone' => '08001234567',
            'operating_hours' => 'Setiap hari, 06.00-22.00',
        ])
        ->assertRedirect(route('admin.settings.edit'))
        ->assertSessionHas('status');

    expect(SystemSetting::values()['site_name'])->toBe('EVCharge Nusantara')
        ->and(AuditLog::query()->where('action', 'system.settings_updated')->value('actor_id'))->toBe($admin->id_user);
});

test('operational changes are audited and payment history records its actor', function () {
    $admin = User::factory()->create(['peran' => 'admin', 'email' => 'audit@admin.com']);
    $driver = User::factory()->create();
    $fixture = createAdminReportFixture($driver, 'AUDIT');

    $this->actingAs($admin);

    $charger = Charger::query()->findOrFail($fixture['chargerId']);
    $charger->status = 'rusak';
    $charger->save();

    $payment = Payment::query()->findOrFail($fixture['paymentId']);
    $payment->status = 'gagal';
    $payment->save();
    $paymentAudit = AuditLog::query()->where('action', 'pembayaran.updated')->firstOrFail();

    expect(AuditLog::query()->where('action', 'charger.updated')->exists())->toBeTrue()
        ->and($paymentAudit->old_values['status'])->toBe('berhasil')
        ->and($paymentAudit->new_values['status'])->toBe('gagal')
        ->and(PaymentHistory::query()->where('id_payment', $payment->id_payment)->value('id_user'))->toBe($admin->id_user);
});
