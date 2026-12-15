<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('pengemudi.dashboard', absolute: false));
});

test('drivers can authenticate using their phone number', function () {
    $user = User::factory()->create([
        'nomor_telepon' => '081234567890',
    ]);

    $response = $this->post('/login', [
        'email' => '081234567890',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('pengemudi.dashboard', absolute: false));
});

test('operator accounts are redirected to the operator portal', function () {
    $user = User::factory()->create([
        'peran' => 'operator',
        'email' => 'operator@operator.com',
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('operator.dashboard', absolute: false));
    $this->get(route('operator.dashboard'))->assertOk()->assertSee('Portal Operator');
});

test('administrator accounts are redirected to the administrator portal', function () {
    $user = User::factory()->create([
        'peran' => 'admin',
        'email' => 'admin@admin.com',
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('admin.dashboard', absolute: false));
    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Portal Administrator');
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('inactive accounts cannot authenticate', function () {
    $user = User::factory()->create([
        'status_akun' => 'nonaktif',
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
});

test('only pengemudi can access the pengemudi dashboard', function () {
    $user = User::factory()->create([
        'peran' => 'operator',
    ]);

    $this->actingAs($user)
        ->get('/pengemudi/dashboard')
        ->assertForbidden();
});

test('admin and operator dashboards reject accounts with a different role', function () {
    $driver = User::factory()->create(['peran' => 'pengemudi']);

    $this->actingAs($driver)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->get(route('operator.dashboard'))
        ->assertForbidden();
});

test('stakeholder email domains must match the account role', function () {
    User::factory()->create([
        'peran' => 'pengemudi',
        'email' => 'driver@admin.com',
    ]);
    User::factory()->create([
        'peran' => 'operator',
        'email' => 'operator@admin.com',
    ]);
    User::factory()->create([
        'peran' => 'admin',
        'email' => 'admin@operator.com',
    ]);

    foreach (['driver@admin.com', 'operator@admin.com', 'admin@operator.com'] as $identifier) {
        $this->post('/login', [
            'email' => $identifier,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
});

test('users can logout', function () {
    foreach (['admin', 'operator', 'pengemudi'] as $role) {
        $user = User::factory()->create(['peran' => $role]);

        $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect(route('login', absolute: false));
});

test('shared dashboard route redirects each role to its own portal', function () {
    $admin = User::factory()->create(['peran' => 'admin', 'email' => 'route-admin@admin.com']);
    $operator = User::factory()->create(['peran' => 'operator', 'email' => 'route-operator@operator.com']);
    $driver = User::factory()->create(['peran' => 'pengemudi']);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs($operator)
        ->get(route('dashboard'))
        ->assertRedirect(route('operator.dashboard'));

    $this->actingAs($driver)
        ->get(route('dashboard'))
        ->assertRedirect(route('pengemudi.dashboard'));
});

test('home page dashboard link points to the role-aware dashboard route', function () {
    $admin = User::factory()->create(['peran' => 'admin', 'email' => 'home-admin@admin.com']);

    $this->actingAs($admin)
        ->get('/')
        ->assertOk()
        ->assertSee(route('dashboard'), false);
});
