<?php

namespace Tests\Browser;

use App\Models\Doctor;
use App\Models\DoctorCertification;
use App\Models\DoctorSchedule;
use App\Models\KlinikCabang;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI08 – Melihat Jadwal Dokter
 *
 * Skenario yang diuji:
 *   Normal   : Pasien dapat melihat halaman jadwal dokter yang berisi data
 *   Normal   : Pasien dapat mencari dokter berdasarkan nama di kolom cari
 *   Normal   : Pasien dapat memfilter jadwal berdasarkan poli (chip filter)
 *   Exception: Ketika tidak ada data dokter, tampil pesan "Belum ada data dokter"
 */
class PBI08JadwalDokterTest extends DuskTestCase
{
    //use DatabaseMigrations;

    private User $pasien;
    private KlinikCabang $cabang;
    private Poli $poli;
    private Doctor $dokter;

    protected function setUp(): void
    {
        parent::setUp();

        User::where('email', 'like', '%pbi08%')->delete();
        KlinikCabang::where('nama_cabang', 'Klinik Bonamu Test')->delete();

        // Buat pasien
        $this->pasien = User::create([
            'name'      => 'Pasien PBI08',
            'email'     => 'pasien.pbi08@bonamu.test',
            'no_hp'     => '081400000001',
            'role'      => 'pasien',
            'password'  => bcrypt('password'),
            'is_active' => true,
        ]);

        // Buat data klinik, poli, dan dokter beserta jadwal
        $this->cabang = KlinikCabang::create([
            'nama_cabang'    => 'Klinik Bonamu Test',
            'alamat'         => 'Jl. Test No. 1',
            'nomor_telepon'  => '0221234567',
            'status'         => true,
        ]);

        $this->poli = Poli::create([
            'klinik_cabang_id' => $this->cabang->id,
            'kode_poli'        => 'PGT',
            'nama_poli'        => 'Poli Gigi',
            'status'           => true,
        ]);

        // Buat akun dokter
        $userDokter = User::create([
            'name'      => 'dr. Contoh PBI08',
            'email'     => 'dr.contoh.pbi08@bonamu.test',
            'no_hp'     => '081400000002',
            'role'      => 'dokter',
            'password'  => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->dokter = Doctor::create([
            'user_id'    => $userDokter->id,
            'nomor_sip'  => 'SIP-PBI08',
        ]);

        // PBI18: dokter harus punya sertifikasi terverifikasi agar muncul di form jadwal.
        DoctorCertification::create([
            'doctor_id'        => $this->dokter->id,
            'jenis'            => 'STR',
            'nomor'            => 'STR-PBI08',
            'tanggal_berlaku'  => now()->addYear()->toDateString(),
            'file_path'        => 'sertifikasi-dokter/contoh-pbi08.pdf',
            'status'           => DoctorCertification::STATUS_VERIFIED,
        ]);

        // Buat jadwal untuk dokter tersebut
        DoctorSchedule::create([
            'doctor_id'  => $this->dokter->id,
            'poli_id'    => $this->poli->id,
            'hari'       => 'senin',
            'jam_mulai'  => '08:00:00',
            'jam_selesai'=> '12:00:00',
            'kuota'      => 20,
            'status'     => true,
        ]);
    }

    // ──────────────────────────────────────────
    // Skenario Normal
    // ──────────────────────────────────────────

    /**
     * Normal: Admin dapat membuka halaman jadwal dokter dan melihat data jadwal.
     */
    public function test_normal_admin_dapat_melihat_halaman_jadwal_dokter(): void
    {
        $admin = User::create([
            'name'      => 'Admin PBI08',
            'email'     => 'admin.pbi08@bonamu.test',
            'no_hp'     => '081400000003',
            'role'      => 'admin',
            'password'  => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visitRoute('admin.jadwal.index')
                ->assertSee('Jadwal Praktik Dokter')
                ->assertSee('dr. Contoh PBI08')
                ->assertSee('Poli Gigi')
                ->assertSee('Senin');
        });
    }

    /**
     * Normal: Admin dapat menambah jadwal praktik baru untuk dokter.
     */
    public function test_normal_admin_berhasil_menambah_jadwal_baru(): void
    {
        $admin = User::create([
            'name'      => 'Admin PBI08b',
            'email'     => 'admin.pbi08b@bonamu.test',
            'no_hp'     => '081400000004',
            'role'      => 'admin',
            'password'  => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visitRoute('admin.jadwal.index')
                ->click('@btn-tambah-jadwal')
                ->assertRouteIs('admin.jadwal.create')
                ->assertSee('Tambah Jadwal Praktik')
                ->select('@input-doctor-id', $this->dokter->id)
                ->select('@input-poli-id', $this->poli->id)
                ->select('@input-hari', 'selasa')
                ->value('@input-jam-mulai', '13:00')
                ->value('@input-jam-selesai', '17:00')
                ->clear('@input-kuota')->type('@input-kuota', '15')
                ->click('@btn-simpan-jadwal')
                ->assertRouteIs('admin.jadwal.index')
                ->assertSee('berhasil');
        });
    }

    // ──────────────────────────────────────────
    // Skenario Exception
    // ──────────────────────────────────────────

    /**
     * Exception: Ketika tidak ada data jadwal, halaman menampilkan pesan kosong.
     */
    public function test_exception_tidak_ada_jadwal_tampilkan_pesan_kosong(): void
    {
        // Hapus semua jadwal yang ada (pakai delete() agar FK constraint tidak error)
        DoctorSchedule::query()->delete();

        $admin = User::create([
            'name'      => 'Admin PBI08c',
            'email'     => 'admin.pbi08c@bonamu.test',
            'no_hp'     => '081400000005',
            'role'      => 'admin',
            'password'  => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visitRoute('admin.jadwal.index')
                ->assertSee('Jadwal Praktik Dokter')
                ->assertSee('Belum ada data jadwal praktik yang sesuai filter');
        });
    }

    /**
     * Exception: Pasien tidak dapat mengakses halaman jadwal admin.
     */
    public function test_exception_pasien_tidak_bisa_akses_kelola_jadwal_admin(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pasien)
                ->visit(route('admin.jadwal.index'))
                ->assertSee('403');
        });
    }
}
