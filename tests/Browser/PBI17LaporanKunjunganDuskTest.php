<?php

namespace Tests\Browser;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\KlinikCabang;
use App\Models\PatientProfile;
use App\Models\Poli;
use App\Models\Queue;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI17LaporanKunjunganDuskTest extends DuskTestCase
{
    use DatabaseMigrations;

    private KlinikCabang $cabang;

    private User $admin;

    private Poli $poliUmum;

    private Poli $poliGigi;

    private DoctorSchedule $jadwalUmum;

    private DoctorSchedule $jadwalGigi;

    private int $nomorCounter = 1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cabang = KlinikCabang::create([
            'nama_cabang' => 'Klinik Bona Mitra Keluarga Pusat',
            'alamat' => 'Jl. Sukabirus No. 12',
            'nomor_telepon' => '0221234567',
            'status' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->poliUmum = Poli::create([
            'klinik_cabang_id' => $this->cabang->id,
            'kode_poli' => 'UMM',
            'nama_poli' => 'Poli Umum',
            'deskripsi' => 'Layanan pemeriksaan umum',
            'status' => true,
        ]);

        $this->poliGigi = Poli::create([
            'klinik_cabang_id' => $this->cabang->id,
            'kode_poli' => 'GIG',
            'nama_poli' => 'Poli Gigi',
            'deskripsi' => 'Layanan pemeriksaan gigi',
            'status' => true,
        ]);

        $dokterUmumUser = User::factory()->create([
            'name' => 'dr. Andi Pratama',
            'role' => 'dokter',
            'is_active' => true,
        ]);
        $dokterUmum = Doctor::create([
            'user_id' => $dokterUmumUser->id,
            'nomor_sip' => 'SIP-001',
            'deskripsi' => 'Dokter Umum',
        ]);

        $dokterGigiUser = User::factory()->create([
            'name' => 'drg. Sari Indah',
            'role' => 'dokter',
            'is_active' => true,
        ]);
        $dokterGigi = Doctor::create([
            'user_id' => $dokterGigiUser->id,
            'nomor_sip' => 'SIP-002',
            'deskripsi' => 'Dokter Gigi',
        ]);

        $this->jadwalUmum = DoctorSchedule::create([
            'doctor_id' => $dokterUmum->id,
            'poli_id' => $this->poliUmum->id,
            'hari' => 'senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'kuota' => 30,
            'status' => true,
        ]);

        $this->jadwalGigi = DoctorSchedule::create([
            'doctor_id' => $dokterGigi->id,
            'poli_id' => $this->poliGigi->id,
            'hari' => 'selasa',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '13:00:00',
            'kuota' => 20,
            'status' => true,
        ]);
    }

    private function buatAntrean(DoctorSchedule $jadwal, string $tanggal, string $status): Queue
    {
        $pasienUser = User::factory()->create([
            'role' => 'pasien',
            'is_active' => true,
        ]);
        $profil = PatientProfile::create([
            'user_id' => $pasienUser->id,
            'tanggal_lahir' => '1998-05-10',
            'jenis_kelamin' => 'L',
            'alamat' => 'Jl. Test No. 1',
            'jenis_pasien' => 'UMUM',
        ]);

        return Queue::create([
            'patient_profile_id' => $profil->id,
            'doctor_schedule_id' => $jadwal->id,
            'tanggal_antrean' => $tanggal,
            'nomor_antrean' => $this->nomorCounter++,
            'status' => $status,
        ]);
    }

    /**
     * TC-01 (Normal): Admin melihat laporan kunjungan bulan berjalan.
     */
    public function test_tc01_admin_melihat_laporan_kunjungan_bulan_berjalan(): void
    {
        $hariIni = Carbon::now()->toDateString();
        $this->buatAntrean($this->jadwalUmum, $hariIni, Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalGigi, $hariIni, Queue::STATUS_SKIPPED);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/laporan')
                ->assertSee('Rekapitulasi & Laporan Kunjungan')
                ->assertSeeIn('#stat-total', '2')
                ->assertSeeIn('#stat-selesai', '1')
                ->assertSeeIn('#stat-dilewati', '1')
                ->assertSee('Poli Umum')
                ->assertSee('Poli Gigi');
        });
    }

    /**
     * TC-02 (Normal): Admin memfilter laporan berdasarkan poli tertentu dan tombol Export CSV membawa filter.
     */
    public function test_tc02_admin_filter_poli_dan_export_csv(): void
    {
        $this->buatAntrean($this->jadwalUmum, '2026-11-10', Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalGigi, '2026-11-10', Queue::STATUS_COMPLETED);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/laporan')
                ->select('#poli_id', (string) $this->poliUmum->id)
                ->select('#bulan', '11')
                ->type('#tahun', '2026')
                ->press('Filter')
                ->assertSee('Poli Umum')
                ->assertDontSee('drg. Sari Indah');

            $csvText = $browser->script("
                const url = document.getElementById('btn-export-csv').href;
                return fetch(url).then(r => r.text());
            ")[0];

            $this->assertStringContainsString('Poli Umum', $csvText);
            $this->assertStringNotContainsString('Poli Gigi', $csvText);
        });
    }

    /**
     * TC-03 (Normal): Admin memilih periode bulan yang belum ada transaksi.
     */
    public function test_tc03_admin_memilih_periode_bulan_tanpa_transaksi(): void
    {
        $this->buatAntrean($this->jadwalUmum, '2026-11-10', Queue::STATUS_COMPLETED);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/laporan?bulan=1&tahun=2027')
                ->assertSeeIn('#stat-total', '0')
                ->assertSeeIn('#stat-selesai', '0')
                ->assertSeeIn('#stat-dilewati', '0')
                ->assertSeeIn('#stat-dibatalkan', '0')
                ->assertSee('Belum ada data kunjungan pada periode yang dipilih.');
        });
    }

    /**
     * TC-04 (Normal): Admin memfilter laporan harian dengan rentang tanggal.
     */
    public function test_tc04_admin_filter_laporan_harian_rentang_tanggal(): void
    {
        $this->buatAntrean($this->jadwalUmum, '2026-11-02', Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalUmum, '2026-11-06', Queue::STATUS_SKIPPED);
        $this->buatAntrean($this->jadwalUmum, '2026-11-20', Queue::STATUS_COMPLETED);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/laporan?tanggal_awal=2026-11-01&tanggal_akhir=2026-11-07')
                ->assertSeeIn('#stat-total', '2')
                ->assertSeeIn('#stat-selesai', '1')
                ->assertSeeIn('#stat-dilewati', '1');
        });
    }

    /**
     * TC-05 (Normal): Angka rekap sesuai data (3 completed, 1 skipped, 2 cancelled).
     */
    public function test_tc05_angka_rekap_sesuai_data(): void
    {
        $tgl = '2026-11-12';
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_SKIPPED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_CANCELLED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_CANCELLED);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/laporan?poli_id='.$this->poliUmum->id.'&bulan=11&tahun=2026')
                ->assertSeeIn('#stat-selesai', '3')
                ->assertSeeIn('#stat-dilewati', '1')
                ->assertSeeIn('#stat-dibatalkan', '2')
                ->assertSeeIn('#stat-total', '6');
        });
    }

    /**
     * TC-06 (Normal): Antrean waiting dan serving tidak dihitung sebagai kunjungan.
     */
    public function test_tc06_antrean_belum_selesai_tidak_dihitung(): void
    {
        $tgl = '2026-11-15';
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_WAITING);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_WAITING);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_SERVING);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/laporan?bulan=11&tahun=2026')
                ->assertSeeIn('#stat-total', '0')
                ->assertSee('Belum ada data kunjungan pada periode yang dipilih.');
        });
    }

    /**
     * TC-07 (Normal): Isi file CSV sesuai tampilan tabel di layar.
     */
    public function test_tc07_isi_file_csv_sesuai_tampilan(): void
    {
        $tgl = '2026-11-18';
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_SKIPPED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_CANCELLED);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/laporan?bulan=11&tahun=2026')
                ->assertSeeIn('#stat-total', '3')
                ->assertSee('dr. Andi Pratama');

            $csvText = $browser->script("
                const url = document.getElementById('btn-export-csv').href;
                return fetch(url).then(r => r.text());
            ")[0];

            $this->assertStringContainsString('Poli,Dokter,Selesai,Dilewati,Dibatalkan,Total', $csvText);
            $this->assertStringContainsString('"Poli Umum","dr. Andi Pratama",1,1,1,3', $csvText);
        });
    }

    /**
     * TC-08 (Exception): Tanggal akhir sebelum tanggal awal menampilkan error.
     */
    public function test_tc08_exception_tanggal_akhir_sebelum_tanggal_awal(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/laporan?tanggal_awal=2026-11-10&tanggal_akhir=2026-11-05')
                ->assertSee('Tanggal akhir harus setelah tanggal awal.');
        });
    }

    /**
     * TC-09 (Exception): Format periode tidak valid (bulan=13) menampilkan error validasi.
     */
    public function test_tc09_exception_format_periode_tidak_valid(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/laporan?bulan=13')
                ->assertSee('Filter periode tidak valid');
        });
    }

    /**
     * TC-10 (Exception): Pengguna bukan admin ditolak (HTTP 403).
     */
    public function test_tc10_exception_non_admin_ditolak(): void
    {
        $pasien = User::factory()->create(['role' => 'pasien', 'is_active' => true]);

        $this->browse(function (Browser $browser) use ($pasien) {
            $browser->loginAs($pasien)
                ->visit('/admin/laporan')
                ->assertSee('403');
        });
    }

    /**
     * TC-11 (Exception): Pengguna belum login dialihkan ke halaman login.
     */
    public function test_tc11_exception_guest_dialihkan_ke_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/admin/laporan')
                ->assertPathIs('/login');
        });
    }
}
