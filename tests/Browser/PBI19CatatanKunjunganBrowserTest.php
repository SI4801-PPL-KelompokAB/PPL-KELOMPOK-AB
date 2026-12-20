<?php

namespace Tests\Browser;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\KlinikCabang;
use App\Models\PatientProfile;
use App\Models\Poli;
use App\Models\Queue;
use App\Models\User;
use App\Models\VisitNote;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI19 - Pencatatan Ringkasan Kunjungan & Tindak Lanjut Pasien oleh Dokter (SPK-48)
 * Uji browser untuk TC-01, TC-02, TC-03, dan TC-04.
 */
class PBI19CatatanKunjunganBrowserTest extends DuskTestCase
{
    use DatabaseTruncation;

    protected User $dokter;

    protected User $pasien;

    protected Doctor $doctor;

    protected Queue $antreanSelesai;

    protected Queue $antreanMenunggu;

    protected function setUp(): void
    {
        parent::setUp();

        $cabang = KlinikCabang::create([
            'nama_cabang' => 'Klinik Bonamu Pusat',
            'alamat' => 'Jl. Sukabirus No. 10',
            'nomor_telepon' => '0229876543',
            'status' => true,
        ]);

        $poli = Poli::create([
            'klinik_cabang_id' => $cabang->id,
            'nama_poli' => 'Poli Umum',
            'status' => true,
        ]);

        $this->dokter = User::forceCreate([
            'name' => 'dr. Andi Pratama',
            'email' => 'dr.andi@bonamu.test',
            'no_hp' => '081234567820',
            'role' => 'dokter',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->doctor = Doctor::create([
            'user_id' => $this->dokter->id,
            'nomor_sip' => 'SIP-UMUM-001',
        ]);

        $schedule = DoctorSchedule::create([
            'doctor_id' => $this->doctor->id,
            'poli_id' => $poli->id,
            'hari' => ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][today()->dayOfWeekIso - 1],
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'kuota' => 10,
            'status' => true,
        ]);

        $this->pasien = User::forceCreate([
            'name' => 'Budi Santoso',
            'email' => 'budi@bonamu.test',
            'no_hp' => '081234567822',
            'role' => 'pasien',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $profil = PatientProfile::create([
            'user_id' => $this->pasien->id,
            'tanggal_lahir' => '2000-01-01',
            'jenis_kelamin' => 'L',
            'alamat' => 'Jl. Telekomunikasi No. 1',
        ]);

        $pasienLain = User::forceCreate([
            'name' => 'Rudi Hartono',
            'email' => 'rudi@bonamu.test',
            'no_hp' => '081234567823',
            'role' => 'pasien',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $profilLain = PatientProfile::create([
            'user_id' => $pasienLain->id,
            'tanggal_lahir' => '2001-01-01',
            'jenis_kelamin' => 'L',
            'alamat' => 'Jl. Telekomunikasi No. 2',
        ]);

        // 001 Budi sudah selesai dilayani, 002 Rudi masih menunggu
        $this->antreanSelesai = Queue::create([
            'patient_profile_id' => $profil->id,
            'doctor_schedule_id' => $schedule->id,
            'tanggal_antrean' => today()->toDateString(),
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_COMPLETED,
        ]);

        $this->antreanMenunggu = Queue::create([
            'patient_profile_id' => $profilLain->id,
            'doctor_schedule_id' => $schedule->id,
            'tanggal_antrean' => today()->toDateString(),
            'nomor_antrean' => 2,
            'status' => Queue::STATUS_WAITING,
        ]);
    }

    /**
     * TC-01 (Normal): Dokter mengisi dan menyimpan catatan kunjungan pada antrean completed.
     */
    public function test_normal_tc01_dokter_simpan_catatan_kunjungan(): void
    {
        $id = $this->antreanSelesai->id;

        $this->browse(function (Browser $browser) use ($id) {
            $browser->loginAs($this->dokter)
                ->visit('/dokter/antrean')
                ->assertSeeIn('@antrean-'.$id, 'Budi Santoso')
                ->click('@tombol-catatan-'.$id)
                ->assertPathIs('/dokter/antrean/'.$id.'/catatan')
                ->type('@input-keluhan-singkat', 'Demam 3 hari')
                ->type('@input-catatan-anjuran', 'Minum obat teratur dan istirahat cukup')
                ->click('@tombol-simpan-catatan')
                ->waitForText('Catatan kunjungan berhasil disimpan.')
                ->assertPathIs('/dokter/antrean')
                ->assertSeeIn('@status-catatan-'.$id, 'Ada')
                ->assertSeeIn('@tombol-catatan-'.$id, 'Ubah Catatan');
        });

        $this->assertDatabaseHas('visit_notes', [
            'queue_id' => $id,
            'doctor_id' => $this->doctor->id,
            'keluhan_singkat' => 'Demam 3 hari',
        ]);
    }

    /**
     * TC-02 (Normal): Pasien melihat Ringkasan Kunjungan Dokter di detail antrean.
     */
    public function test_normal_tc02_pasien_melihat_ringkasan_kunjungan(): void
    {
        VisitNote::create([
            'queue_id' => $this->antreanSelesai->id,
            'doctor_id' => $this->doctor->id,
            'keluhan_singkat' => 'Demam 3 hari',
            'catatan_anjuran' => 'Minum obat teratur dan istirahat cukup',
            'tanggal_kontrol_ulang' => today()->addDays(7)->toDateString(),
        ]);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pasien)
                ->visit('/antrean/'.$this->antreanSelesai->id)
                ->assertSeeIn('@ringkasan-kunjungan', 'Ringkasan Kunjungan Dokter')
                ->assertSeeIn('@keluhan-singkat', 'Demam 3 hari')
                ->assertSeeIn('@catatan-anjuran', 'Minum obat teratur dan istirahat cukup')
                ->assertSeeIn('@tanggal-kontrol', 'Kontrol ulang')
                ->assertSeeIn('@pencatat', 'dr. Andi Pratama');
        });
    }

    /**
     * TC-03 (Exception): Dokter menyimpan catatan dengan field wajib kosong.
     */
    public function test_exception_tc03_field_wajib_kosong(): void
    {
        $id = $this->antreanSelesai->id;

        $this->browse(function (Browser $browser) use ($id) {
            $browser->loginAs($this->dokter)
                ->visit('/dokter/antrean/'.$id.'/catatan')
                ->click('@tombol-simpan-catatan')
                ->waitForText('Keluhan singkat wajib diisi')
                ->assertSee('Catatan anjuran wajib diisi')
                ->assertPathIs('/dokter/antrean/'.$id.'/catatan');
        });

        $this->assertDatabaseCount('visit_notes', 0);
    }

    /**
     * TC-04 (Exception): Antrean yang masih waiting tidak dapat diberi catatan.
     */
    public function test_exception_tc04_antrean_waiting_tidak_bisa_dicatat(): void
    {
        $id = $this->antreanMenunggu->id;

        $this->browse(function (Browser $browser) use ($id) {
            $browser->loginAs($this->dokter)
                ->visit('/dokter/antrean')
                ->assertSeeIn('@antrean-'.$id, 'Menunggu')
                ->assertButtonDisabled('@tombol-catatan-'.$id)
                // Dipaksa lewat URL tetap ditolak
                ->visit('/dokter/antrean/'.$id.'/catatan')
                ->waitForText('Catatan hanya dapat dibuat untuk antrean yang sedang atau telah dilayani')
                ->assertPathIs('/dokter/antrean');
        });

        $this->assertDatabaseCount('visit_notes', 0);
    }
}
