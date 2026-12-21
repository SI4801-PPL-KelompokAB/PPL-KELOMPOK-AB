<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\KlinikCabang;
use App\Models\PatientProfile;
use App\Models\Poli;
use App\Models\Queue;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PBI17LaporanKunjunganTest extends TestCase
{
    use RefreshDatabase;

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

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.index'));

        $response->assertOk();
        $response->assertViewIs('admin.laporan.index');
        $response->assertSee('Poli Umum');
        $response->assertSee('Poli Gigi');
        $response->assertViewHas('summary', fn ($s) => $s['total'] === 2 && $s['selesai'] === 1 && $s['dilewati'] === 1);
    }

    /**
     * TC-02 (Normal): Admin memfilter laporan berdasarkan poli tertentu dan mengekspor CSV.
     */
    public function test_tc02_admin_filter_poli_dan_export_csv(): void
    {
        $this->buatAntrean($this->jadwalUmum, '2026-11-10', Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalGigi, '2026-11-10', Queue::STATUS_COMPLETED);

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.export', [
            'poli_id' => $this->poliUmum->id,
            'bulan' => 11,
            'tahun' => 2026,
        ]));

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Poli Umum', $csv);
        $this->assertStringNotContainsString('Poli Gigi', $csv);
    }

    /**
     * TC-03 (Normal): Admin memilih periode bulan yang belum ada transaksi.
     */
    public function test_tc03_admin_memilih_periode_bulan_tanpa_transaksi(): void
    {
        $this->buatAntrean($this->jadwalUmum, '2026-11-10', Queue::STATUS_COMPLETED);

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.index', [
            'bulan' => 1,
            'tahun' => 2027,
        ]));

        $response->assertOk();
        $response->assertViewHas('summary', fn ($s) => $s['total'] === 0 && $s['selesai'] === 0 && $s['dilewati'] === 0 && $s['dibatalkan'] === 0);
        $response->assertSee('Belum ada data kunjungan pada periode yang dipilih.');
    }

    /**
     * TC-04 (Normal): Admin memfilter laporan harian dengan rentang tanggal.
     */
    public function test_tc04_admin_filter_laporan_harian_rentang_tanggal(): void
    {
        // Dalam rentang 01-11-2026 s.d. 07-11-2026
        $this->buatAntrean($this->jadwalUmum, '2026-11-02', Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalUmum, '2026-11-06', Queue::STATUS_SKIPPED);
        // Di luar rentang
        $this->buatAntrean($this->jadwalUmum, '2026-11-20', Queue::STATUS_COMPLETED);

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.index', [
            'tanggal_awal' => '2026-11-01',
            'tanggal_akhir' => '2026-11-07',
        ]));

        $response->assertOk();
        $response->assertViewHas('summary', fn ($s) => $s['total'] === 2 && $s['selesai'] === 1 && $s['dilewati'] === 1);
    }

    /**
     * TC-05 (Normal): Angka rekap sesuai data (3 completed, 1 skipped, 2 cancelled -> Total=6).
     */
    public function test_tc05_angka_rekap_sesuai_data_completed_skipped_cancelled(): void
    {
        $tgl = '2026-11-12';
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_SKIPPED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_CANCELLED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_CANCELLED);

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.index', [
            'poli_id' => $this->poliUmum->id,
            'bulan' => 11,
            'tahun' => 2026,
        ]));

        $response->assertOk();
        $response->assertViewHas('summary', function ($s) {
            return $s['selesai'] === 3
                && $s['dilewati'] === 1
                && $s['dibatalkan'] === 2
                && $s['total'] === 6;
        });
    }

    /**
     * TC-06 (Normal): Antrean yang belum selesai (waiting, serving) tidak dihitung sebagai kunjungan.
     */
    public function test_tc06_antrean_waiting_dan_serving_tidak_dihitung_sebagai_kunjungan(): void
    {
        $tgl = '2026-11-15';
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_WAITING);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_WAITING);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_SERVING);

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.index', [
            'bulan' => 11,
            'tahun' => 2026,
        ]));

        $response->assertOk();
        $response->assertViewHas('summary', fn ($s) => $s['total'] === 0 && $s['selesai'] === 0 && $s['dilewati'] === 0 && $s['dibatalkan'] === 0);
    }

    /**
     * TC-07 (Normal): Isi file CSV sesuai tampilan (kolom Poli, Dokter, Selesai, Dilewati, Dibatalkan, Total).
     */
    public function test_tc07_isi_file_csv_sesuai_tampilan(): void
    {
        $tgl = '2026-11-18';
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_COMPLETED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_SKIPPED);
        $this->buatAntrean($this->jadwalUmum, $tgl, Queue::STATUS_CANCELLED);

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.export', [
            'bulan' => 11,
            'tahun' => 2026,
        ]));

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Poli,Dokter,Selesai,Dilewati,Dibatalkan,Total', $csv);
        $this->assertStringContainsString('"Poli Umum","dr. Andi Pratama",1,1,1,3', $csv);
    }

    /**
     * TC-08 (Exception): Tanggal akhir sebelum tanggal awal ditolak.
     */
    public function test_tc08_exception_tanggal_akhir_sebelum_tanggal_awal_ditolak(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.laporan.index'))
            ->get(route('admin.laporan.index', [
                'tanggal_awal' => '2026-11-10',
                'tanggal_akhir' => '2026-11-05',
            ]));

        $response->assertRedirect(route('admin.laporan.index'));
        $response->assertSessionHasErrors(['tanggal_akhir' => 'Tanggal akhir harus setelah tanggal awal.']);
    }

    /**
     * TC-09 (Exception): Format periode tidak valid (bulan=13 atau tanggal="abc") ditolak.
     */
    public function test_tc09_exception_format_periode_tidak_valid_ditolak(): void
    {
        $responseBulan = $this->actingAs($this->admin)->get(route('admin.laporan.index', [
            'bulan' => 13,
        ]));
        $responseBulan->assertRedirect(route('admin.laporan.index'));
        $responseBulan->assertSessionHasErrors(['bulan']);

        $responseTanggal = $this->actingAs($this->admin)->get(route('admin.laporan.index', [
            'tanggal_awal' => 'abc',
        ]));
        $responseTanggal->assertRedirect(route('admin.laporan.index'));
        $responseTanggal->assertSessionHasErrors(['tanggal_awal']);
    }

    /**
     * TC-10 (Exception): Pengguna bukan admin (pasien / dokter) ditolak HTTP 403.
     */
    public function test_tc10_exception_pengguna_bukan_admin_ditolak_403(): void
    {
        $pasien = User::factory()->create(['role' => 'pasien', 'is_active' => true]);
        $dokter = User::factory()->create(['role' => 'dokter', 'is_active' => true]);

        $this->actingAs($pasien)->get(route('admin.laporan.index'))->assertForbidden();
        $this->actingAs($dokter)->get(route('admin.laporan.index'))->assertForbidden();
        $this->actingAs($pasien)->get(route('admin.laporan.export'))->assertForbidden();
    }

    /**
     * TC-11 (Exception): Pengguna yang belum login dialihkan ke halaman login.
     */
    public function test_tc11_exception_guest_belum_login_dialihkan_ke_login(): void
    {
        $this->get(route('admin.laporan.index'))->assertRedirect(route('login'));
        $this->get(route('admin.laporan.export'))->assertRedirect(route('login'));
    }
}
