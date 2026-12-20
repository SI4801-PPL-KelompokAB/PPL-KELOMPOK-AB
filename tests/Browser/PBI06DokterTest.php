<?php

namespace Tests\Browser;

use App\Models\Doctor;
use App\Models\KlinikCabang;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI06 – Mengelola Data Dokter
 *
 * Skenario yang diuji:
 *   Normal   : Admin membuat akun dokter baru lewat form (admin.akun.create)
 *   Exception: Admin tidak bisa membuat akun dokter dengan email yang sudah dipakai
 *   Exception: Pasien tidak dapat mengakses halaman manajemen akun (403)
 */
class PBI06DokterTest extends DuskTestCase
{
    //use DatabaseMigrations;

    private User $admin;
    private User $pasien;

    protected function setUp(): void
    {
        parent::setUp();

        User::where('email', 'like', '%pbi06%')->delete();
        // Bersihkan juga data yang dibuat di dalam skenario exception (tanpa DatabaseMigrations).
        User::where('email', 'dokter.sudah.ada@bonamu.test')->delete();
        User::where('email', 'dr.budi.pbi06@bonamu.test')->delete();

        $this->admin = User::create([
            'name'      => 'Admin PBI06',
            'email'     => 'admin.pbi06@bonamu.test',
            'no_hp'     => '081300000001',
            'role'      => 'admin',
            'password'  => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->pasien = User::create([
            'name'      => 'Pasien PBI06',
            'email'     => 'pasien.pbi06@bonamu.test',
            'no_hp'     => '081300000002',
            'role'      => 'pasien',
            'password'  => bcrypt('password'),
            'is_active' => true,
        ]);
    }

    // ──────────────────────────────────────────
    // Skenario Normal
    // ──────────────────────────────────────────

    /**
     * Normal: Admin dapat melihat daftar akun dokter & admin.
     */
    public function test_normal_admin_dapat_melihat_halaman_daftar_akun(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visitRoute('admin.akun.index')
                ->assertSee('Daftar Akun')
                ->assertSee('Buat Akun Baru');
        });
    }

    /**
     * Normal: Admin berhasil membuat akun dokter baru.
     */
    public function test_normal_admin_berhasil_membuat_akun_dokter_baru(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visitRoute('admin.akun.index')
                ->click('@tombol-buat-akun')
                ->assertRouteIs('admin.akun.create')
                ->assertSee('Buat Akun Staf Baru')
                ->select('@role', 'dokter')
                ->type('@nama', 'dr. Budi Santosa')
                ->type('@email', 'dr.budi.pbi06@bonamu.test')
                ->type('@no_hp', '081300000099')
                ->type('@password', 'password123')
                ->type('@password_confirmation', 'password123')
                ->click('@tombol-submit')
                ->assertRouteIs('admin.akun.index')
                ->assertSee('dr. Budi Santosa');
        });
    }

    // ──────────────────────────────────────────
    // Skenario Exception
    // ──────────────────────────────────────────

    /**
     * Exception: Email yang sudah dipakai ditolak saat membuat akun dokter.
     */
    public function test_exception_email_duplikat_ditolak_saat_membuat_akun_dokter(): void
    {
        // Siapkan user dokter yang sudah ada
        User::create([
            'name'      => 'dr. Sudah Ada',
            'email'     => 'dokter.sudah.ada@bonamu.test',
            'no_hp'     => '081300000010',
            'role'      => 'dokter',
            'password'  => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visitRoute('admin.akun.create')
                ->select('@role', 'dokter')
                ->type('@nama', 'dr. Duplikat')
                ->type('@email', 'dokter.sudah.ada@bonamu.test')   // Email yang sudah dipakai
                ->type('@no_hp', '081300000011')
                ->type('@password', 'password123')
                ->type('@password_confirmation', 'password123')
                ->click('@tombol-submit')
                ->assertSee('Email sudah digunakan');
        });
    }

    /**
     * Exception: Pasien tidak dapat mengakses halaman manajemen akun.
     */
    public function test_exception_pasien_tidak_bisa_akses_halaman_manajemen_akun(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pasien)
                ->visit(route('admin.akun.index'))
                ->assertSee('403');
        });
    }
}
