<?php

namespace Tests\Browser;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\KlinikCabang;
use App\Models\PatientProfile;
use App\Models\Poli;
use App\Models\Queue;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI14 Input Antrean Manual (pasien walk-in) - SPK-42.
 * Jalankan: php artisan dusk --filter=PBI14
 */
class PBI14InputAntreanManualTest extends DuskTestCase
{
    use DatabaseMigrations;

    private User $admin;

    private DoctorSchedule $jadwal;

    protected function setUp(): void
    {
        parent::setUp();

        $cabang = KlinikCabang::create([
            'nama_cabang' => 'Klinik Contoh',
            'alamat' => 'Alamat contoh',
            'nomor_telepon' => '0220000000',
            'status' => true,
        ]);

        $poli = Poli::create(['klinik_cabang_id' => $cabang->id, 'kode_poli' => 'PU', 'nama_poli' => 'Poli Umum', 'status' => true]);

        $this->admin = $this->buatUser('admin', 'Admin Loket', 'admin.loket@contoh.test', '081100000001');

        $dokter = Doctor::create([
            'user_id' => $this->buatUser('dokter', 'dr. Contoh Satu', 'dokter.satu@contoh.test', '081100000002')->id,
            'nomor_sip' => 'SIP-CONTOH-1',
        ]);

        // Dokter praktik pada hari test dijalankan, karena walk-in selalu untuk hari ini
        $this->jadwal = DoctorSchedule::create([
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'hari' => QueueService::hariDariTanggal(today()->toDateString()),
            'jam_mulai' => '00:00:00',
            'jam_selesai' => '23:59:00',
            'kuota' => 5,
            'status' => true,
        ]);
    }

    /** Normal: admin mendaftarkan pasien walk-in tanpa akun dan antrean tampil di daftar. */
    public function test_normal_admin_mendaftarkan_walk_in_tanpa_akun(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visitRoute('admin.antrean.index')
                ->click('@tombol-input-walk-in')
                ->waitFor('@form-walk-in')
                ->assertRouteIs('admin.antrean.create')
                ->select('@pilih-jadwal', (string) $this->jadwal->id)
                ->type('@nama-pasien', 'Pasien Walk-in Satu')
                ->click('@tombol-simpan-walk-in')
                ->waitForText('Antrean walk-in berhasil dibuat.')
                ->assertRouteIs('admin.antrean.index')
                ->assertSee('Nomor antrean 001 untuk Pasien Walk-in Satu')
                ->assertSee('Pasien Walk-in Satu')
                ->assertSee('Tanpa akun');
        });

        $this->assertDatabaseHas('queues', [
            'tipe' => Queue::TIPE_MANUAL,
            'nama_pasien_manual' => 'Pasien Walk-in Satu',
            'dibuat_oleh' => $this->admin->id,
            'nomor_antrean' => 1,
        ]);
    }

    /** Normal: nomor walk-in menyambung setelah antrean online pada dokter dan hari yang sama. */
    public function test_normal_nomor_walk_in_menyambung_antrean_online(): void
    {
        $pasien = $this->buatUser('pasien', 'Pasien Online', 'pasien.online@contoh.test', '081100000003');
        PatientProfile::create([
            'user_id' => $pasien->id,
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'L',
            'alamat' => 'Alamat contoh',
        ]);
        app(QueueService::class)->buatAntreanOnline($pasien, [
            'doctor_schedule_id' => $this->jadwal->id,
            'tanggal_antrean' => today()->toDateString(),
        ]);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visitRoute('admin.antrean.create')
                ->select('@pilih-jadwal', (string) $this->jadwal->id)
                ->type('@nama-pasien', 'Pasien Walk-in Dua')
                ->click('@tombol-simpan-walk-in')
                ->waitForText('Antrean walk-in berhasil dibuat.')
                ->assertSee('Nomor antrean 002 untuk Pasien Walk-in Dua');
        });
    }

    /** Exception: kuota jadwal sudah penuh. */
    public function test_exception_kuota_penuh_ditolak(): void
    {
        $this->jadwal->update(['kuota' => 1]);
        Queue::create([
            'doctor_schedule_id' => $this->jadwal->id,
            'tipe' => Queue::TIPE_MANUAL,
            'nama_pasien_manual' => 'Pasien Sebelumnya',
            'tanggal_antrean' => today()->toDateString(),
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visitRoute('admin.antrean.create')
                ->select('@pilih-jadwal', (string) $this->jadwal->id)
                ->type('@nama-pasien', 'Pasien Terlambat')
                ->click('@tombol-simpan-walk-in')
                ->waitFor('@alert-antrean')
                ->assertRouteIs('admin.antrean.create')
                ->assertSeeIn('@alert-antrean', 'Jadwal Penuh');
        });

        $this->assertSame(1, Queue::count());
    }

    /** Exception: email diisi tetapi tidak terdaftar sebagai akun pasien. */
    public function test_exception_email_tidak_terdaftar_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visitRoute('admin.antrean.create')
                ->select('@pilih-jadwal', (string) $this->jadwal->id)
                ->type('@nama-pasien', 'Pasien Walk-in')
                ->type('@email-pasien', 'tidak.ada@contoh.test')
                ->click('@tombol-simpan-walk-in')
                ->waitFor('@alert-antrean')
                ->assertSeeIn('@alert-antrean', 'Email tidak.ada@contoh.test tidak terdaftar sebagai akun pasien.');
        });

        $this->assertSame(0, Queue::count());
    }

    /** Exception: pasien tidak boleh membuka halaman input walk-in. */
    public function test_exception_pasien_tidak_bisa_membuka_input_walk_in(): void
    {
        $pasien = $this->buatUser('pasien', 'Pasien Contoh', 'pasien.contoh@contoh.test', '081100000004');

        $this->browse(function (Browser $browser) use ($pasien) {
            $browser->loginAs($pasien)
                ->visitRoute('admin.antrean.create')
                ->assertTitle('Forbidden')
                ->assertSee('403');
        });
    }

    private function buatUser(string $role, string $name, string $email, string $noHp): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'no_hp' => $noHp,
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
