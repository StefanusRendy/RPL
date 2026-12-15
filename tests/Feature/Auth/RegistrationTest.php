<?php

use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertOk()
        ->assertSee('placeholder="Contoh: Budi Santoso"', false)
        ->assertSee('placeholder="Contoh: budi@example.com"', false)
        ->assertSee('placeholder="Minimal 8 karakter"', false);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'nama' => 'Test User',
        'email' => 'test@example.com',
        'nomor_telepon' => '081234567890',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('pengemudi.dashboard', absolute: false));
    $this->assertDatabaseHas('users', [
        'nama' => 'Test User',
        'nomor_telepon' => '081234567890',
        'peran' => 'pengemudi',
        'status_akun' => 'aktif',
    ]);

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    foreach (['GoPay', 'OVO', 'DANA', 'ShopeePay'] as $provider) {
        $this->assertDatabaseHas('ewallet_balances', [
            'id_user' => $user->id_user,
            'provider' => $provider,
            'saldo' => 100000,
        ]);
    }
});

test('public registration requires phone number', function () {
    $this->post('/register', [
        'nama' => 'Tanpa HP',
        'email' => 'tanpahp@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('nomor_telepon');

    $this->assertGuest();
});

test('public registration rejects stakeholder email domains', function () {
    foreach (['baru@operator.com', 'baru@admin.com'] as $email) {
        $this->post('/register', [
            'nama' => 'Akun Baru',
            'email' => $email,
            'nomor_telepon' => '081299990001',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
});
