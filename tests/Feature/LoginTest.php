<?php

namespace Tests\Feature;
use App\Models\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
// use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class LoginTest extends TestCase
{
 use RefreshDatabase;
 // Jika langsung mencoba di DB utama yang sudah ada datanya, ganti
baris di atas menjadi:
 // use DatabaseTransactions;
 private function createUser(array $overrides = []): UserModel
 {
 return UserModel::create(array_merge([
 'email' => 'pengguna@example.com',
 'password' => Hash::make('password123'),
 'first_name' => 'Andi',
 'last_name' => 'Pratama',
 'gender' => 'male',
 'birth_date' => '2000-01-15',
 'status' => 'active',
 'role' => 'user',
 ], $overrides));
 }
 public function test_login_gagal_jika_validasi_tidak_memenuhi(): void
 {
 $response = $this->post(route('login'), [
 'email' => 'format-salah',
 'password' => '123',
 ]);
 $response->assertRedirect(route('homepage'));
 $response->assertSessionHasErrors(['email', 'password']);
 $this->assertGuest('user');
 }
 public function test_login_gagal_jika_email_tidak_ditemukan(): void 
 {
 $response = $this->post(route('login'), [
 'email' => 'tidakada@example.com',
 'password' => 'password123',
 ]);
 $response->assertRedirect(route('homepage'));
 $response->assertSessionHas('error', 'Email not found');
 $this->assertGuest('user');
 }
 public function test_login_gagal_jika_password_salah(): void
 {
 $this->createUser([
 'email' => 'user1@example.com',
 'password' => Hash::make('password123'),
 ]);
 $response = $this->post(route('login'), [
 'email' => 'user1@example.com',
 'password' => 'salahbanget',
 ]);
 $response->assertRedirect(route('homepage'));
 $response->assertSessionHas('error', 'Invalid credentials');
 $this->assertGuest('user');
 }
 public function test_login_berhasil_sebagai_user(): void
 {
 $user = $this->createUser([
 'email' => 'user2@example.com',
 'role' => 'user',
 'last_name' => 'Wijaya',
 ]);
 $response = $this->post(route('login'), [
 'email' => 'user2@example.com',
 'password' => 'password123',
 ]);
 $response->assertRedirect(route('homepage'));
 $response->assertSessionHas('success', 'Welcome back, Wijaya');
 $this->assertAuthenticatedAs($user, 'user');
 $this->assertGuest('dosen');
 $this->assertGuest('admin');
 }
 public function test_login_berhasil_sebagai_dosen(): void
 {
 $dosen = $this->createUser([
 'email' => 'dosen@example.com',
 'role' => 'dosen',
 'last_name' => 'Hartono',
 ]);
 $response = $this->post(route('login'), [
 'email' => 'dosen@example.com',
 'password' => 'password123',
 ]);
 $response->assertRedirect(route('homepage'));
 $response->assertSessionHas('success', 'Welcome back, Hartono');
 $this->assertAuthenticatedAs($dosen, 'dosen');
 $this->assertGuest('user');
 $this->assertGuest('admin');
 }
 public function test_login_berhasil_sebagai_admin(): void
 {
 $admin = $this->createUser([
 'email' => 'admin@example.com',
 'role' => 'admin',
 'last_name' => 'Siregar',
 ]);
 $response = $this->post(route('login'), [
 'email' => 'admin@example.com',
 'password' => 'password123',
 ]);
 $response->assertRedirect(route('homepage'));
 $response->assertSessionHas('success', 'Welcome back, Siregar');
 $this->assertAuthenticatedAs($admin, 'admin');
 $this->assertGuest('user');
 $this->assertGuest('dosen');
 }
}

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
