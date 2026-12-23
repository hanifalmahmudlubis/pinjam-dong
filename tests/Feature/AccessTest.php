<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, int, int, int}> halaman => [pegawai, penyetuju, admin] */
    public static function pages(): array
    {
        return [
            'papan' => ['/', 200, 200, 200],
            'kalender' => ['/kalender', 200, 200, 200],
            'pinjaman' => ['/pinjaman', 200, 200, 200],
            'formulir' => ['/pinjaman/baru', 200, 200, 200],
            'aset' => ['/aset', 200, 200, 200],
            'notifikasi' => ['/notifikasi', 200, 200, 200],
            'profil' => ['/profil', 200, 200, 200],
            'persetujuan' => ['/persetujuan', 403, 200, 200],
            'aset baru' => ['/aset/baru', 403, 403, 200],
            'pengguna' => ['/pengguna', 403, 403, 200],
            'pengguna baru' => ['/pengguna/baru', 403, 403, 200],
            'laporan' => ['/laporan', 403, 403, 200],
            'csv' => ['/laporan/csv', 403, 403, 200],
        ];
    }

    #[DataProvider('pages')]
    public function test_halaman_sesuai_peran(string $url, int $employee, int $approver, int $admin): void
    {
        $this->get($url)->assertRedirect('/masuk');
        $this->actingAs(User::factory()->create())->get($url)->assertStatus($employee);
        $this->actingAs(User::factory()->approver()->create())->get($url)->assertStatus($approver);
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertStatus($admin);
    }

    public function test_masuk_dan_keluar(): void
    {
        $user = User::factory()->create();

        $this->post('/masuk', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/masuk', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post('/keluar')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_masuk_dibatasi_setelah_lima_kali_gagal(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 5) as $_) {
            $this->post('/masuk', ['email' => $user->email, 'password' => 'salah']);
        }

        $this->post('/masuk', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/masuk', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_menonaktifkan_akun_memutus_sesi_yang_berjalan(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertOk();
        $user->update(['is_active' => false]);

        $this->get('/')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_admin_membuat_pengguna_yang_bisa_masuk(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post('/pengguna', [
            'name' => 'Sari', 'email' => 'sari@contoh.test', 'role' => 'approver', 'unit' => 'Umum',
            'password' => 'rahasia-123', 'is_active' => '1',
        ])->assertRedirect('/pengguna');
        $this->post('/keluar');

        $this->post('/masuk', ['email' => 'sari@contoh.test', 'password' => 'rahasia-123'])->assertRedirect('/');
        $this->get('/persetujuan')->assertOk();
    }

    public function test_mengubah_pengguna_tanpa_kata_sandi_tidak_mengganti_kata_sandi(): void
    {
        $user = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create())->put("/pengguna/{$user->id}", [
            'name' => 'Nama Baru', 'email' => $user->email, 'role' => 'employee', 'password' => '', 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $user->fresh()->name);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_admin_tidak_bisa_mencabut_aksesnya_sendiri(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->put("/pengguna/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'employee',
        ])->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->isAdmin());
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_pegawai_tidak_bisa_mengubah_pengguna_atau_aset(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->put("/pengguna/{$user->id}", ['role' => 'admin'])->assertForbidden();
        $this->post('/aset', [])->assertForbidden();
        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_mengganti_kata_sandi_butuh_kata_sandi_lama(): void
    {
        $user = User::factory()->create();
        $new = ['password' => 'sandi-baru-1', 'password_confirmation' => 'sandi-baru-1'];
        $this->actingAs($user);

        $this->put('/profil/sandi', $new + ['current_password' => 'salah'])->assertSessionHasErrors('current_password');
        $this->put('/profil/sandi', $new + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('sandi-baru-1', $user->fresh()->password));
    }
}
