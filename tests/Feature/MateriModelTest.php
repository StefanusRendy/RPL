<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MateriModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_example(): void
    {
        $this->get('/')->assertStatus(200);
    }

    private function createUser(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'nama' => 'Andi Pratama',
            'email' => 'pengguna@example.com',
            'password' => 'password123',
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ], $overrides));
    }

    public function test_login_gagal_jika_validasi_tidak_memenuhi(): void
    {
        $response = $this->from(route('login', absolute: false))
            ->post(route('login'), []);

        $response->assertRedirect(route('login', absolute: false));
        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_login_gagal_jika_email_tidak_ditemukan(): void
    {
        $response = $this->from(route('login', absolute: false))
            ->post(route('login'), [
                'email' => 'tidakada@example.com',
                'password' => 'password123',
            ]);

        $response->assertRedirect(route('login', absolute: false));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_gagal_jika_password_salah(): void
    {
        $this->createUser([
            'email' => 'pengemudi@example.com',
        ]);

        $response = $this->from(route('login', absolute: false))
            ->post(route('login'), [
                'email' => 'pengemudi@example.com',
                'password' => 'salahbanget',
            ]);

        $response->assertRedirect(route('login', absolute: false));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_berhasil_sebagai_pengemudi(): void
    {
        $pengemudi = $this->createUser([
            'email' => 'pengemudi@example.com',
            'peran' => 'pengemudi',
        ]);

        $response = $this->post(route('login'), [
            'email' => 'pengemudi@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('pengemudi.dashboard', absolute: false));
        $this->assertAuthenticatedAs($pengemudi);
    }

    public function test_login_berhasil_sebagai_operator(): void
    {
        $operator = $this->createUser([
            'email' => 'operator@operator.com',
            'peran' => 'operator',
        ]);

        $response = $this->post(route('login'), [
            'email' => 'operator@operator.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('operator.dashboard', absolute: false));
        $this->assertAuthenticatedAs($operator);
    }

    public function test_login_berhasil_sebagai_admin(): void
    {
        $admin = $this->createUser([
            'email' => 'admin@admin.com',
            'peran' => 'admin',
        ]);

        $response = $this->post(route('login'), [
            'email' => 'admin@admin.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertAuthenticatedAs($admin);
    }
}
