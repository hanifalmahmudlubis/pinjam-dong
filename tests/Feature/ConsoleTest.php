<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_admin_pertama(): void
    {
        $this->artisan('pinjam:admin', ['email' => 'kepala@kantor.test', 'name' => 'Kepala'])
            ->expectsQuestion('Kata sandi (paling sedikit 8 karakter)', 'pendek')->assertFailed();
        $this->assertSame(0, User::count());

        $this->artisan('pinjam:admin', ['email' => 'kepala@kantor.test', 'name' => 'Kepala'])
            ->expectsQuestion('Kata sandi (paling sedikit 8 karakter)', 'cukup-panjang')->assertSuccessful();
        $this->assertTrue(User::sole()->isAdmin());
    }

    public function test_data_contoh_bisa_dibuat_dan_halamannya_tampil(): void
    {
        $this->seed();

        $this->actingAs(User::firstWhere('email', 'admin@pinjamdong.test'));
        foreach (['/', '/persetujuan', '/laporan', '/aset', '/pinjaman', '/pengguna'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
