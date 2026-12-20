<?php

namespace Tests\Browser;

use App\Models\Doctor;
use App\Models\DoctorCertification;
use App\Models\DoctorSchedule;
use App\Models\KlinikCabang;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI18 – Pengelolaan & Verifikasi Sertifikasi Praktik Dokter (STR/SIP).
 *
 * 13 test case sesuai dokumen PBI:
 *   TC-01 s.d. TC-03  Normal (ajukan, setujui, tolak)
 *   TC-04 s.d. TC-09  Exception (format, duplikat, ukuran, wajib, kadaluarsa, alasan kosong)
 *   TC-10             Normal (ajukan ulang setelah ditolak)
 *   TC-11             Normal (hanya dokter terverifikasi yang bisa dijadwalkan)
 *   TC-12, TC-13      Exception (akses role salah, belum login)
 */
class PBI18SertifikasiTest extends DuskTestCase
{
    private User $admin;
    private User $pasien;
    private User $dokterUser;
    private Doctor $dokter;
    private User $dokterTerverifikasiUser;
    private Doctor $dokterTerverifikasi;
    private Poli $poli;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        // Bersihkan data PBI18 dari run sebelumnya (cascade ke doctors & certifications).
        User::where('email', 'like', '%pbi18%')->delete();
        KlinikCabang::where('nama_cabang', 'Klinik PBI18')->delete();

        $this->siapkanBerkasUji();

        $this->admin = User::create([
            'name' => 'Admin PBI18',
            'email' => 'admin.pbi18@bonamu.test',
            'no_hp' => '081800000001',
            'role' => 'admin',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->pasien = User::create([
            'name' => 'Pasien PBI18',
            'email' => 'pasien.pbi18@bonamu.test',
            'no_hp' => '081800000002',
            'role' => 'pasien',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        // Dokter yang belum punya sertifikasi.
        $this->dokterUser = User::create([
            'name' => 'dr. Belum Terverifikasi PBI18',
            'email' => 'dokter.pbi18@bonamu.test',
            'no_hp' => '081800000003',
            'role' => 'dokter',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->dokter = Doctor::create([
            'user_id' => $this->dokterUser->id,
            'nomor_sip' => 'SIP-PBI18',
        ]);

        // Dokter dengan sertifikasi terverifikasi (untuk TC-11).
        $this->dokterTerverifikasiUser = User::create([
            'name' => 'dr. Terverifikasi PBI18',
            'email' => 'dokter.verified.pbi18@bonamu.test',
            'no_hp' => '081800000004',
            'role' => 'dokter',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->dokterTerverifikasi = Doctor::create([
            'user_id' => $this->dokterTerverifikasiUser->id,
            'nomor_sip' => 'SIP-PBI18-V',
        ]);
        DoctorCertification::create([
            'doctor_id' => $this->dokterTerverifikasi->id,
            'jenis' => 'STR',
            'nomor' => 'STR-TC11-VERIFIED',
            'tanggal_berlaku' => now()->addYears(2)->toDateString(),
            'file_path' => 'sertifikasi-dokter/contoh-terverifikasi.pdf',
            'status' => DoctorCertification::STATUS_VERIFIED,
        ]);

        $cabang = KlinikCabang::create([
            'nama_cabang' => 'Klinik PBI18',
            'alamat' => 'Jl. Sertifikasi No. 1',
            'nomor_telepon' => '022810001',
            'status' => true,
        ]);

        $this->poli = Poli::create([
            'klinik_cabang_id' => $cabang->id,
            'kode_poli' => 'P18',
            'nama_poli' => 'Poli PBI18',
            'status' => true,
        ]);
    }

    protected function tearDown(): void
    {
        DoctorSchedule::where('poli_id', $this->poli->id)->delete();

        parent::tearDown();
    }

    // ──────────────────────────────────────────
    // TC-01
    // ──────────────────────────────────────────
    public function test_tc01_dokter_mengunggah_sertifikat_valid(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->dokterUser)
                ->visitRoute('dokter.sertifikasi.index')
                ->select('@input-jenis', 'STR')
                ->type('@input-nomor', 'STR-123456')
                ->value('@input-tanggal', '2030-12-31')
                ->attach('@input-file', $this->dir.'/sertifikat-valid.pdf')
                ->clickAndWaitForReload('@btn-ajukan')
                ->assertRouteIs('dokter.sertifikasi.index')
                ->assertSee('Sertifikat berhasil diajukan')
                ->assertSee('Menunggu Verifikasi');
        });

        $certification = DoctorCertification::where('nomor', 'STR-123456')->first();

        $this->assertNotNull($certification);
        $this->assertSame(DoctorCertification::STATUS_PENDING, $certification->status);
        $this->assertTrue(Storage::disk('public')->exists($certification->file_path));
    }

    // ──────────────────────────────────────────
    // TC-02
    // ──────────────────────────────────────────
    public function test_tc02_admin_menyetujui_sertifikasi(): void
    {
        $certification = $this->buatPengajuan('STR-TC02');

        $this->browse(function (Browser $browser) use ($certification) {
            $browser->loginAs($this->admin)
                ->visitRoute('admin.sertifikasi.index')
                ->assertSee('dr. Belum Terverifikasi PBI18')
                ->clickAndWaitForReload('@btn-setujui-'.$certification->id)
                ->assertSee('Sertifikasi dokter berhasil diverifikasi.')
                ->assertSee('Terverifikasi');
        });

        $certification->refresh();
        $this->assertSame(DoctorCertification::STATUS_VERIFIED, $certification->status);
        $this->assertSame($this->admin->id, $certification->verified_by);
    }

    // ──────────────────────────────────────────
    // TC-03
    // ──────────────────────────────────────────
    public function test_tc03_admin_menolak_dengan_alasan(): void
    {
        $certification = $this->buatPengajuan('STR-TC03');
        $alasan = 'Dokumen buram, mohon unggah ulang';

        $this->browse(function (Browser $browser) use ($certification, $alasan) {
            $browser->loginAs($this->admin)
                ->visitRoute('admin.sertifikasi.index')
                ->click('@btn-tolak-'.$certification->id)
                ->waitFor('.modal.show', 5)
                ->pause(300)
                ->type('@input-alasan-'.$certification->id, $alasan)
                ->clickAndWaitForReload('@btn-konfirmasi-tolak-'.$certification->id)
                ->assertSee('Sertifikasi dokter ditolak.')
                ->assertSee('Ditolak');
        });

        $certification->refresh();
        $this->assertSame(DoctorCertification::STATUS_REJECTED, $certification->status);
        $this->assertSame($alasan, $certification->catatan_admin);

        // Dokter melihat catatan admin pada tabel riwayat.
        $this->browse(function (Browser $browser) use ($alasan) {
            $browser->loginAs($this->dokterUser)
                ->visitRoute('dokter.sertifikasi.index')
                ->assertSee('Ditolak')
                ->assertSee($alasan);
        });
    }

    // ──────────────────────────────────────────
    // TC-04
    // ──────────────────────────────────────────
    public function test_tc04_file_format_terlarang_ditolak(): void
    {
        $pesanFormat = 'File harus berformat PDF, JPG, JPEG, atau PNG. Video dan format lain tidak diizinkan.';

        // File executable ditolak.
        $this->browse(function (Browser $browser) use ($pesanFormat) {
            $browser->loginAs($this->dokterUser)
                ->visitRoute('dokter.sertifikasi.index')
                ->select('@input-jenis', 'SIP')
                ->type('@input-nomor', 'SIP-TC04')
                ->value('@input-tanggal', '2030-12-31')
                ->attach('@input-file', $this->dir.'/sertifikat.exe')
                ->clickAndWaitForReload('@btn-ajukan')
                ->assertSee($pesanFormat);
        });

        $this->assertNull(DoctorCertification::where('nomor', 'SIP-TC04')->first());

        // File video ditolak.
        $this->browse(function (Browser $browser) use ($pesanFormat) {
            $browser->loginAs($this->dokterUser)
                ->visitRoute('dokter.sertifikasi.index')
                ->select('@input-jenis', 'STR')
                ->type('@input-nomor', 'STR-TC04-VIDEO')
                ->value('@input-tanggal', '2030-12-31')
                ->attach('@input-file', $this->dir.'/sertifikat-video.mp4')
                ->clickAndWaitForReload('@btn-ajukan')
                ->assertSee($pesanFormat);
        });

        $this->assertNull(DoctorCertification::where('nomor', 'STR-TC04-VIDEO')->first());
    }

    // ──────────────────────────────────────────
    // TC-05
    // ──────────────────────────────────────────
    public function test_tc05_nomor_sertifikat_duplikat_ditolak(): void
    {
        $this->buatPengajuan('STR-123456');

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->dokterUser)
                ->visitRoute('dokter.sertifikasi.index')
                ->select('@input-jenis', 'STR')
                ->type('@input-nomor', 'STR-123456')
                ->value('@input-tanggal', '2030-12-31')
                ->attach('@input-file', $this->dir.'/sertifikat-valid.pdf')
                ->clickAndWaitForReload('@btn-ajukan')
                ->assertSee('Nomor sertifikat sudah terdaftar.');
        });

        $this->assertSame(1, DoctorCertification::where('nomor', 'STR-123456')->count());
    }

    // ──────────────────────────────────────────
    // TC-06
    // ──────────────────────────────────────────
    public function test_tc06_ukuran_file_melebihi_batas_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->dokterUser)
                ->visitRoute('dokter.sertifikasi.index')
                ->select('@input-jenis', 'STR')
                ->type('@input-nomor', 'STR-TC06')
                ->value('@input-tanggal', '2030-12-31')
                ->attach('@input-file', $this->dir.'/sertifikat-besar.pdf')
                ->clickAndWaitForReload('@btn-ajukan')
                ->assertSee('Ukuran file maksimal 10 MB.');
        });

        $this->assertNull(DoctorCertification::where('nomor', 'STR-TC06')->first());
    }

    // ──────────────────────────────────────────
    // TC-07
    // ──────────────────────────────────────────
    public function test_tc07_field_wajib_kosong_menampilkan_error(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->dokterUser)
                ->visitRoute('dokter.sertifikasi.index')
                ->clickAndWaitForReload('@btn-ajukan')
                ->assertSee('Jenis sertifikat wajib dipilih.')
                ->assertSee('Nomor sertifikat wajib diisi.')
                ->assertSee('Dokumen sertifikat wajib diunggah.');
        });

        $this->assertSame(0, DoctorCertification::where('doctor_id', $this->dokter->id)->count());
    }

    // ──────────────────────────────────────────
    // TC-08
    // ──────────────────────────────────────────
    public function test_tc08_masa_berlaku_sudah_lewat_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->dokterUser)
                ->visitRoute('dokter.sertifikasi.index')
                ->select('@input-jenis', 'STR')
                ->type('@input-nomor', 'STR-TC08')
                ->value('@input-tanggal', now()->subDay()->toDateString())
                ->attach('@input-file', $this->dir.'/sertifikat-valid.pdf')
                ->clickAndWaitForReload('@btn-ajukan')
                ->assertSee('Masa berlaku sertifikat sudah habis.');
        });

        $this->assertNull(DoctorCertification::where('nomor', 'STR-TC08')->first());
    }

    // ──────────────────────────────────────────
    // TC-09
    // ──────────────────────────────────────────
    public function test_tc09_admin_menolak_tanpa_alasan_ditolak(): void
    {
        $certification = $this->buatPengajuan('STR-TC09');

        $this->browse(function (Browser $browser) use ($certification) {
            $browser->loginAs($this->admin)
                ->visitRoute('admin.sertifikasi.index')
                ->click('@btn-tolak-'.$certification->id)
                ->waitFor('.modal.show', 5)
                ->pause(300)
                ->clickAndWaitForReload('@btn-konfirmasi-tolak-'.$certification->id)
                ->assertSee('Alasan penolakan wajib diisi.');
        });

        $certification->refresh();
        $this->assertSame(DoctorCertification::STATUS_PENDING, $certification->status);
    }

    // ──────────────────────────────────────────
    // TC-10
    // ──────────────────────────────────────────
    public function test_tc10_dokter_ditolak_dapat_mengajukan_ulang(): void
    {
        DoctorCertification::create([
            'doctor_id' => $this->dokter->id,
            'jenis' => 'STR',
            'nomor' => 'STR-TC10',
            'tanggal_berlaku' => now()->addYear()->toDateString(),
            'file_path' => 'sertifikasi-dokter/lama.pdf',
            'status' => DoctorCertification::STATUS_REJECTED,
            'catatan_admin' => 'Dokumen buram',
        ]);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->dokterUser)
                ->visitRoute('dokter.sertifikasi.index')
                ->select('@input-jenis', 'STR')
                ->type('@input-nomor', 'STR-TC10')
                ->value('@input-tanggal', '2031-01-31')
                ->attach('@input-file', $this->dir.'/sertifikat-valid.pdf')
                ->clickAndWaitForReload('@btn-ajukan')
                ->assertSee('Sertifikat berhasil diajukan');
        });

        $this->assertSame(
            1,
            DoctorCertification::where('nomor', 'STR-TC10')
                ->where('status', DoctorCertification::STATUS_PENDING)
                ->count()
        );
    }

    // ──────────────────────────────────────────
    // TC-11
    // ──────────────────────────────────────────
    public function test_tc11_dokter_belum_terverifikasi_tidak_muncul_di_form_jadwal(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visitRoute('admin.jadwal.create')
                ->assertSee('dr. Terverifikasi PBI18')
                ->assertDontSee('dr. Belum Terverifikasi PBI18');
        });
    }

    // ──────────────────────────────────────────
    // TC-12
    // ──────────────────────────────────────────
    public function test_tc12_role_salah_mendapat_403(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pasien)
                ->visit('/dokter/sertifikasi')
                ->assertSee('403');
        });

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->dokterUser)
                ->visit('/admin/sertifikasi')
                ->assertSee('403');
        });
    }

    // ──────────────────────────────────────────
    // TC-13
    // ──────────────────────────────────────────
    public function test_tc13_belum_login_dialihkan_ke_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/dokter/sertifikasi')
                ->assertPathIs('/login');
        });
    }

    // ──────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────

    private function buatPengajuan(string $nomor, ?Doctor $doctor = null): DoctorCertification
    {
        return DoctorCertification::create([
            'doctor_id' => ($doctor ?? $this->dokter)->id,
            'jenis' => 'STR',
            'nomor' => $nomor,
            'tanggal_berlaku' => now()->addYear()->toDateString(),
            'file_path' => 'sertifikasi-dokter/contoh.pdf',
            'status' => DoctorCertification::STATUS_PENDING,
        ]);
    }

    private function siapkanBerkasUji(): void
    {
        $this->dir = storage_path('app/testing-pbi18');

        if (! is_dir($this->dir)) {
            mkdir($this->dir, 0777, true);
        }

        $pdf = "%PDF-1.4\n"
            ."1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
            ."2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n"
            ."3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >>\nendobj\n"
            ."trailer\n<< /Root 1 0 R >>\n%%EOF\n";

        // 3 MB: di atas batas lama 2 MB, harus tetap diterima (batas baru 10 MB).
        file_put_contents($this->dir.'/sertifikat-valid.pdf', $pdf.str_repeat(' ', 3 * 1024 * 1024));
        // 11 MB: melebihi batas 10 MB, harus ditolak.
        file_put_contents($this->dir.'/sertifikat-besar.pdf', $pdf.str_repeat(' ', 11 * 1024 * 1024));
        file_put_contents($this->dir.'/sertifikat.exe', "MZ\x90\x00".str_repeat("\x00", 2048));
        file_put_contents($this->dir.'/sertifikat-video.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 4096));
        file_put_contents($this->dir.'/sertifikat.docx', "PK\x03\x04".str_repeat("\x00", 2048));
    }
}
