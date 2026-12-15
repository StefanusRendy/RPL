<?php

use App\Models\AuditLog;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function adminUser(): User
{
    return User::factory()->create([
        'peran' => 'admin',
        'email' => 'admin@admin.com',
    ]);
}

test('admin dashboard summarizes operator and charging operations', function () {
    $operator = User::factory()->create([
        'peran' => 'operator',
        'email' => 'operator@operator.com',
    ]);
    User::factory()->create([
        'peran' => 'operator',
        'email' => 'inactive@operator.com',
        'status_akun' => 'nonaktif',
    ]);

    $this->actingAs(adminUser())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-notification-button', false)
        ->assertSee('Beranda sistem')
        ->assertDontSee('Ringkasan sistem')
        ->assertSee('Akun operator')
        ->assertSee('>2</p>', false)
        ->assertSee('1 akun aktif')
        ->assertSee($operator->email);
});

test('admin can create an operator account with restricted operator access', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->get(route('admin.operators.create'))
        ->assertOk()
        ->assertSee('placeholder="Contoh: Budi Santoso"', false)
        ->assertSee('placeholder="Minimal 8 karakter"', false);

    $this->actingAs($admin)
        ->post(route('admin.operators.store'), [
            'nama' => 'Operator Baru',
            'email' => 'operator.baru@operator.com',
            'nomor_telepon' => '081234567801',
            'status_akun' => 'aktif',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ])
        ->assertRedirect(route('admin.operators.index'))
        ->assertSessionHas('status');

    $operator = User::query()->where('email', 'operator.baru@operator.com')->firstOrFail();
    $auditLog = AuditLog::query()->where('action', 'operator.created')->firstOrFail();
    expect($operator->peran)->toBe('operator')
        ->and($operator->status_akun)->toBe('aktif')
        ->and(Hash::check('SecurePassword123!', $operator->password))->toBeTrue()
        ->and($auditLog->actor_id)->toBe($admin->id_user)
        ->and(json_encode($auditLog->new_values))->not->toContain('password');

    $this->actingAs($operator)
        ->get(route('operator.dashboard'))
        ->assertOk();

    $this->get(route('admin.dashboard'))->assertForbidden();
});

test('admin can assign and update operator locations', function () {
    $admin = adminUser();
    $firstLocation = Location::create([
        'nama_lokasi' => 'Lokasi Pertama',
        'alamat' => 'Alamat pertama',
        'jam_operasional' => '24 Jam',
        'status' => 'buka',
    ]);
    $secondLocation = Location::create([
        'nama_lokasi' => 'Lokasi Kedua',
        'alamat' => 'Alamat kedua',
        'jam_operasional' => '24 Jam',
        'status' => 'buka',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.operators.store'), [
            'nama' => 'Operator Bertugas',
            'email' => 'assigned@operator.com',
            'status_akun' => 'aktif',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
            'assigned_locations' => [$firstLocation->id_locations],
        ])
        ->assertRedirect(route('admin.operators.index'));

    $operator = User::query()->where('email', 'assigned@operator.com')->firstOrFail();
    expect($operator->assignedLocations()->pluck('locations.id_locations')->all())
        ->toBe([$firstLocation->id_locations]);

    $this->put(route('admin.operators.update', $operator->id_user), [
        'nama' => $operator->nama,
        'email' => $operator->email,
        'status_akun' => 'aktif',
        'password' => '',
        'password_confirmation' => '',
        'assigned_locations' => [$secondLocation->id_locations],
    ])->assertRedirect(route('admin.operators.edit', $operator->id_user));

    expect($operator->fresh()->assignedLocations()->pluck('locations.id_locations')->all())
        ->toBe([$secondLocation->id_locations]);
});

test('admin can update operator details and status without changing the role', function () {
    $operator = User::factory()->create([
        'peran' => 'operator',
        'email' => 'old@operator.com',
    ]);

    $this->actingAs(adminUser())
        ->put(route('admin.operators.update', $operator->id_user), [
            'nama' => 'Operator Diperbarui',
            'email' => 'updated@operator.com',
            'nomor_telepon' => '081234567802',
            'status_akun' => 'suspended',
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertRedirect(route('admin.operators.edit', $operator->id_user));

    expect($operator->fresh()->nama)->toBe('Operator Diperbarui')
        ->and($operator->fresh()->peran)->toBe('operator')
        ->and($operator->fresh()->status_akun)->toBe('suspended');
});

test('admin can assign managed locations to an operator account', function () {
    $location = Location::create([
        'nama_lokasi' => 'SPKLU Penugasan',
        'alamat' => 'Yogyakarta',
        'jam_operasional' => '24 Jam',
        'status' => 'buka',
    ]);

    $this->actingAs(adminUser())
        ->post(route('admin.operators.store'), [
            'nama' => 'Operator Terarah',
            'email' => 'operator.terarah@operator.com',
            'nomor_telepon' => '081234567803',
            'status_akun' => 'aktif',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
            'location_ids' => [$location->id_locations],
        ])
        ->assertRedirect(route('admin.operators.index'));

    $operator = User::query()->where('email', 'operator.terarah@operator.com')->firstOrFail();

    expect($operator->locations()->whereKey($location->id_locations)->exists())->toBeTrue();

    $secondLocation = Location::create([
        'nama_lokasi' => 'SPKLU Penugasan Kedua',
        'alamat' => 'Sleman',
        'jam_operasional' => '24 Jam',
        'status' => 'buka',
    ]);

    $this->put(route('admin.operators.update', $operator->id_user), [
        'nama' => $operator->nama,
        'email' => $operator->email,
        'nomor_telepon' => $operator->nomor_telepon,
        'status_akun' => $operator->status_akun,
        'password' => '',
        'password_confirmation' => '',
        'location_ids' => [$secondLocation->id_locations],
    ])->assertRedirect(route('admin.operators.edit', $operator->id_user));

    expect($operator->fresh()->locations()->pluck('locations.id_locations')->all())
        ->toBe([$secondLocation->id_locations]);

    $this->get(route('admin.operators.index'))
        ->assertOk()
        ->assertSee('SPKLU Penugasan Kedua');
});

test('admin cannot create another role through operator account management', function () {
    $this->actingAs(adminUser())
        ->post(route('admin.operators.store'), [
            'nama' => 'Akun Tidak Valid',
            'email' => 'not-admin@admin.com',
            'status_akun' => 'aktif',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ])
        ->assertSessionHasErrors('email');

    expect(User::query()->where('nama', 'Akun Tidak Valid')->exists())->toBeFalse();
});

test('operator accounts can be deactivated without deleting account records', function () {
    $operator = User::factory()->create([
        'peran' => 'operator',
        'email' => 'disable@operator.com',
    ]);

    $this->actingAs(adminUser())
        ->delete(route('admin.operators.destroy', $operator->id_user))
        ->assertRedirect(route('admin.operators.index'))
        ->assertSessionHas('status');

    expect(User::query()->whereKey($operator->id_user)->exists())->toBeTrue()
        ->and($operator->fresh()->status_akun)->toBe('nonaktif');
});

test('operators with inactive or suspended accounts cannot keep accessing their portal', function () {
    foreach (['nonaktif', 'suspended'] as $status) {
        $operator = User::factory()->create([
            'peran' => 'operator',
            'email' => $status.'@operator.com',
            'status_akun' => $status,
        ]);

        $this->actingAs($operator)
            ->get(route('operator.dashboard'))
            ->assertForbidden();
    }
});

test('admin operator management is role protected and scoped to operator records', function () {
    $driver = User::factory()->create();
    $otherAdmin = User::factory()->create([
        'peran' => 'admin',
        'email' => 'other@admin.com',
    ]);

    $this->actingAs($driver)
        ->get(route('admin.operators.index'))
        ->assertForbidden();

    $this->actingAs(adminUser())
        ->get(route('admin.operators.edit', $driver->id_user))
        ->assertNotFound();

    $this->get(route('admin.operators.edit', $otherAdmin->id_user))
        ->assertNotFound();
});
