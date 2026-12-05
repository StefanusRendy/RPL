<?php

use App\Models\User;

test('authenticated users are redirected to the dashboard for their role', function () {
    foreach ([
        'pengemudi' => 'pengemudi.dashboard',
        'operator' => 'operator.dashboard',
        'admin' => 'admin.dashboard',
    ] as $role => $dashboardRoute) {
        $user = User::factory()->create(['peran' => $role]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route($dashboardRoute, absolute: false));
    }
});

test('guest cannot access the dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});
