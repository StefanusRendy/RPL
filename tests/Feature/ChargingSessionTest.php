<?php

use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\EwalletBalance;
use App\Models\Location;
use App\Models\Payment;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\ChargingStatusNotification;

function chargingSessionFixture(): array
{
    $driver = User::factory()->create();
    $operator = User::factory()->create([
        'peran' => 'operator',
        'status_akun' => 'aktif',
    ]);
    $location = Location::create([
        'nama_lokasi' => 'Stasiun Pengujian',
        'alamat' => 'Alamat pengujian',
        'jam_operasional' => '24 Jam',
        'status' => 'buka',
    ]);
    $operator->assignedLocations()->attach($location->id_locations);

    $charger = Charger::create([
        'id_locations' => $location->id_locations,
        'kode_perangkat' => 'TEST-CCS2-01',
        'tipe_konektor' => 'CCS2',
        'daya_kw' => 50,
        'status' => 'tersedia',
    ]);
    $tariff = Tariff::create([
        'id_locations' => $location->id_locations,
        'harga_per_kwh' => 3000,
        'biaya_minimum' => 35000,
        'biaya_parkir' => 2000,
        'periode_berlaku' => today(),
    ]);
    $vehicle = Vehicle::create([
        'id_user' => $driver->id_user,
        'merek' => 'Mobil',
        'model' => 'Listrik',
        'nomor_polisi' => 'TEST-'.str_pad((string) $driver->id_user, 4, '0', STR_PAD_LEFT),
        'tipe_konektor' => 'CCS2',
    ]);

    return compact('driver', 'operator', 'location', 'charger', 'tariff', 'vehicle');
}

test('driver can stop a simulated charging session at partial progress', function () {
    $fixture = chargingSessionFixture();
    $this->travelTo(now()->startOfMinute());

    $start = $this->actingAs($fixture['driver'])
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 10,
        ])
        ->assertCreated()
        ->assertJsonPath('station', 'Stasiun Pengujian')
        ->assertJsonPath('target_energy_kwh', 10)
        ->assertJsonPath('simulation', true);

    $sessionId = $start->json('session_id');
    expect($fixture['charger']->fresh()->status)->toBe('digunakan')
        ->and($fixture['operator']->unreadNotifications()->count())->toBe(1)
        ->and($fixture['driver']->unreadNotifications()->count())->toBe(1);
    expect($fixture['driver']->notifications()->where('data->event', 'charging.started')->firstOrFail()->data['message'])
        ->not->toContain('simulasi');

    $this->travel(12)->seconds();

    $this->getJson(route('pengemudi.charging.progress', $sessionId))
        ->assertOk()
        ->assertJsonPath('energy_kwh', 6)
        ->assertJsonPath('progress_percent', 60)
        ->assertJsonPath('estimated_seconds_remaining', 8)
        ->assertJsonPath('amount', 37000);

    $this->postJson(route('pengemudi.charging.stop', $sessionId))
        ->assertOk()
        ->assertJsonPath('redirect_url', route('pengemudi.payment'));

    $session = ChargingSession::query()->findOrFail($sessionId);
    expect($session->status)->toBe('selesai')
        ->and((float) $session->energi_kwh)->toBe(6.0)
        ->and((float) $session->target_energi_kwh)->toBe(10.0)
        ->and((float) $session->total_biaya)->toBe(37000.0)
        ->and($fixture['charger']->fresh()->status)->toBe('tersedia')
        ->and($fixture['driver']->unreadNotifications()->count())->toBe(2);
    expect($fixture['driver']->notifications()->where('data->event', 'charging.completed')->firstOrFail()->data['message'])
        ->not->toContain('simulasi');
});

test('simulated charging reaches the selected target in twenty seconds', function () {
    $fixture = chargingSessionFixture();
    $this->travelTo(now()->startOfMinute());

    $sessionId = $this->actingAs($fixture['driver'])
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 10,
        ])
        ->assertCreated()
        ->json('session_id');

    $this->travel(20)->seconds();

    $this->getJson(route('pengemudi.charging.progress', $sessionId))
        ->assertOk()
        ->assertJsonPath('energy_kwh', 10)
        ->assertJsonPath('progress_percent', 100)
        ->assertJsonPath('estimated_seconds_remaining', 0);
});

test('driver cannot start a second session or read another drivers progress', function () {
    $fixture = chargingSessionFixture();
    $this->travelTo(now()->startOfMinute());

    $start = $this->actingAs($fixture['driver'])
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 10,
        ])
        ->assertCreated();

    $sessionId = $start->json('session_id');

    $this->postJson(route('pengemudi.charging.start'), [
        'charger_id' => $fixture['charger']->id_charger,
        'target_energy_kwh' => 5,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('charger_id');

    $otherDriver = User::factory()->create();
    $this->actingAs($otherDriver)
        ->getJson(route('pengemudi.charging.progress', $sessionId))
        ->assertNotFound();
});

test('ewallet payment fails when balance is insufficient and succeeds after balance is enough', function () {
    $fixture = chargingSessionFixture();
    $this->travelTo(now()->startOfMinute());

    $sessionId = $this->actingAs($fixture['driver'])
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 10,
        ])
        ->assertCreated()
        ->json('session_id');

    $this->travel(120)->seconds();
    $this->postJson(route('pengemudi.charging.stop', $sessionId))->assertOk();

    EwalletBalance::create([
        'id_user' => $fixture['driver']->id_user,
        'provider' => 'GoPay',
        'saldo' => 10000,
    ]);

    $this->post(route('pengemudi.payment.complete'), [
        'method' => 'ewallet',
        'provider' => 'GoPay',
    ])->assertRedirect(route('pengemudi.payment'))
        ->assertSessionHas('payment_failed', 'Saldo e-wallet tidak mencukupi.');

    $failedPayment = Payment::query()->where('id_session', $sessionId)->firstOrFail();
    expect($failedPayment->status)->toBe('gagal')
        ->and(session('pengemudi.checkout.session_id'))->toBe($sessionId)
        ->and((float) EwalletBalance::query()->where('id_user', $fixture['driver']->id_user)->where('provider', 'GoPay')->value('saldo'))->toBe(10000.0)
        ->and($fixture['driver']->unreadNotifications()->where('data->event', 'payment.gagal')->exists())->toBeTrue();

    EwalletBalance::query()
        ->where('id_user', $fixture['driver']->id_user)
        ->where('provider', 'GoPay')
        ->update(['saldo' => 50000]);

    $this->post(route('pengemudi.payment.complete'), [
        'method' => 'ewallet',
        'provider' => 'GoPay',
    ])->assertRedirect(route('pengemudi.riwayat'))
        ->assertSessionHas('payment_recorded');

    expect(Payment::query()->where('id_session', $sessionId)->where('status', 'berhasil')->exists())->toBeTrue()
        ->and((float) EwalletBalance::query()->where('id_user', $fixture['driver']->id_user)->where('provider', 'GoPay')->value('saldo'))->toBe(13000.0)
        ->and(session()->has('pengemudi.checkout'))->toBeFalse();

    $this->withSession(['pengemudi.payment_history' => []])
        ->get(route('pengemudi.riwayat'))
        ->assertOk()
        ->assertSee('Gagal')
        ->assertSee('Tercatat');
});

test('charger fault notification goes to assigned operator and active driver only once', function () {
    $fixture = chargingSessionFixture();
    $this->travelTo(now()->startOfMinute());

    $this->actingAs($fixture['driver'])
        ->postJson(route('pengemudi.charging.start'), [
            'charger_id' => $fixture['charger']->id_charger,
            'target_energy_kwh' => 10,
        ])
        ->assertCreated();

    $fixture['charger']->fresh()->update(['status' => 'rusak']);

    expect($fixture['operator']->unreadNotifications()->where('data->event', 'charger.fault')->count())->toBe(1)
        ->and($fixture['driver']->unreadNotifications()->where('data->event', 'charger.fault')->count())->toBe(1);

    $fixture['charger']->fresh()->update(['status' => 'maintenance']);

    expect($fixture['operator']->unreadNotifications()->where('data->event', 'charger.fault')->count())->toBe(1)
        ->and($fixture['driver']->unreadNotifications()->where('data->event', 'charger.fault')->count())->toBe(1);
});

test('users can only mark their own notifications as read', function () {
    $driver = User::factory()->create();
    $otherDriver = User::factory()->create();
    $notification = new ChargingStatusNotification(
        'payment.berhasil',
        'Pembayaran tercatat',
        'Pembayaran berhasil dicatat.',
        route('pengemudi.riwayat'),
    );
    $driver->notify($notification);
    $notificationId = $driver->notifications()->firstOrFail()->id;

    $this->actingAs($otherDriver)
        ->patch(route('notifications.read', $notificationId))
        ->assertNotFound();

    $this->actingAs($driver)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Pembayaran tercatat')
        ->assertSee('Baru');

    $this->patch(route('notifications.read', $notificationId))
        ->assertRedirect(route('notifications.index'));

    expect($driver->notifications()->firstOrFail()->read_at)->not->toBeNull();
});
