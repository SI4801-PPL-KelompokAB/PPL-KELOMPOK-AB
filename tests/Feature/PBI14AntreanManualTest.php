<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\KlinikCabang;
use App\Models\PatientProfile;
use App\Models\Poli;
use App\Models\Queue;
use App\Models\User;
use App\Services\QueueService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI14 Input Antrean Manual (pasien walk-in) - SPK-42.
 * Jalankan: php artisan test --filter=PBI14
 */
class PBI14AntreanManualTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pasien;

    private PatientProfile $profil;

    private DoctorSchedule $jadwalHariIni;

    private DoctorSchedule $jadwalHariLain;

    protected function setUp(): void
    {
        parent::setUp();

        // Selasa, 1 Desember 2026 pukul 09.00 WIB
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00'));

        $cabang = KlinikCabang::create([
            'nama_cabang' => 'Klinik Contoh',
            'alamat' => 'Alamat contoh',
            'nomor_telepon' => '0220000000',
            'status' => true,
        ]);

        $poli = Poli::create(['klinik_cabang_id' => $cabang->id, 'kode_poli' => 'PU', 'nama_poli' => 'Poli Umum', 'status' => true]);

        $this->admin = $this->buatUser('admin', 'Admin Loket', 'admin.loket@contoh.test', '081100000001');

        $dokterSatu = Doctor::create([
            'user_id' => $this->buatUser('dokter', 'dr. Contoh Satu', 'dokter.satu@contoh.test', '081100000002')->id,
            'nomor_sip' => 'SIP-CONTOH-1',
        ]);
        $dokterDua = Doctor::create([
            'user_id' => $this->buatUser('dokter', 'dr. Contoh Dua', 'dokter.dua@contoh.test', '081100000003')->id,
            'nomor_sip' => 'SIP-CONTOH-2',
        ]);

        $this->jadwalHariIni = DoctorSchedule::create([
            'doctor_id' => $dokterSatu->id, 'poli_id' => $poli->id, 'hari' => 'selasa',
            'jam_mulai' => '08:00:00', 'jam_selesai' => '12:00:00', 'kuota' => 3, 'status' => true,
        ]);

        $this->jadwalHariLain = DoctorSchedule::create([
            'doctor_id' => $dokterDua->id, 'poli_id' => $poli->id, 'hari' => 'kamis',
            'jam_mulai' => '08:00:00', 'jam_selesai' => '12:00:00', 'kuota' => 3, 'status' => true,
        ]);

        $this->pasien = $this->buatUser('pasien', 'Pasien Contoh', 'pasien.contoh@contoh.test', '081100000004');
        $this->profil = PatientProfile::create([
            'user_id' => $this->pasien->id,
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'P',
            'alamat' => 'Alamat contoh',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // ── Normal ──────────────────────────────────────────

    public function test_normal_admin_membuka_form_walk_in_berisi_jadwal_hari_ini(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.antrean.create'))
            ->assertOk()
            ->assertSee('Input Antrean Walk-in')
            ->assertSee('dr. Contoh Satu')        // praktik hari Selasa
            ->assertDontSee('dr. Contoh Dua')     // praktik hari Kamis
            ->assertSee('sisa kuota 3/3')
            ->assertSee('name="nama_pasien"', false)
            ->assertSee('name="email"', false);
    }

    public function test_normal_admin_mendaftarkan_walk_in_tanpa_akun(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.antrean.store'), [
            'doctor_schedule_id' => $this->jadwalHariIni->id,
            'nama_pasien' => 'Pasien Walk-in Satu',
        ]);

        $response->assertRedirect(route('admin.antrean.index'));
        $response->assertSessionHas('sukses', 'Antrean walk-in berhasil dibuat. Nomor antrean 001 untuk Pasien Walk-in Satu (dr. Contoh Satu).');

        $this->assertDatabaseHas('queues', [
            'doctor_schedule_id' => $this->jadwalHariIni->id,
            'tipe' => Queue::TIPE_MANUAL,
            'nama_pasien_manual' => 'Pasien Walk-in Satu',
            'patient_profile_id' => null,
            'dibuat_oleh' => $this->admin->id,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);
        $this->assertSame('2026-12-01', Queue::first()->tanggal_antrean->toDateString());
    }

    public function test_normal_nomor_walk_in_menyambung_antrean_online(): void
    {
        $service = app(QueueService::class);

        // Pasien online mengambil nomor 1 untuk hari ini
        $online = $service->buatAntreanOnline($this->pasien, [
            'doctor_schedule_id' => $this->jadwalHariIni->id,
            'tanggal_antrean' => '2026-12-01',
        ]);

        $this->actingAs($this->admin)->post(route('admin.antrean.store'), [
            'doctor_schedule_id' => $this->jadwalHariIni->id,
            'nama_pasien' => 'Pasien Walk-in Dua',
        ]);

        $walkIn = Queue::where('tipe', Queue::TIPE_MANUAL)->first();

        $this->assertSame(1, $online->nomor_antrean);
        $this->assertSame(2, $walkIn->nomor_antrean);
        $this->assertSame(Queue::TIPE_ONLINE, $online->fresh()->tipe);
    }

    public function test_normal_walk_in_dengan_email_terdaftar_ditautkan_ke_akun_pasien(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.antrean.store'), [
            'doctor_schedule_id' => $this->jadwalHariIni->id,
            'nama_pasien' => 'Pasien Contoh',
            'email' => 'pasien.contoh@contoh.test',
        ]);

        $response->assertRedirect(route('admin.antrean.index'));
        $this->assertDatabaseHas('queues', [
            'tipe' => Queue::TIPE_MANUAL,
            'patient_profile_id' => $this->profil->id,
            'dibuat_oleh' => $this->admin->id,
        ]);
    }

    public function test_normal_walk_in_tampil_di_daftar_antrean_admin(): void
    {
        $this->actingAs($this->admin)->post(route('admin.antrean.store'), [
            'doctor_schedule_id' => $this->jadwalHariIni->id,
            'nama_pasien' => 'Pasien Walk-in Tiga',
        ]);

        $this->get(route('admin.antrean.index'))
            ->assertOk()
            ->assertSee('Pasien Walk-in Tiga')
            ->assertSee('Walk-in')
            ->assertSee('Tanpa akun')
            ->assertSee('Antrean walk-in berhasil dibuat.');
    }

    // ── Exception ───────────────────────────────────────

    public function test_exception_dokter_tidak_praktik_hari_ini(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.antrean.store'), [
            'doctor_schedule_id' => $this->jadwalHariLain->id,
            'nama_pasien' => 'Pasien Walk-in',
        ]);

        $response->assertSessionHasErrors(['antrean' => 'Dokter dr. Contoh Dua tidak praktik pada hari Selasa.']);
        $this->assertSame(0, Queue::count());
    }

    public function test_exception_jadwal_dokter_nonaktif(): void
    {
        $this->jadwalHariIni->update(['status' => false]);

        $response = $this->actingAs($this->admin)->post(route('admin.antrean.store'), [
            'doctor_schedule_id' => $this->jadwalHariIni->id,
            'nama_pasien' => 'Pasien Walk-in',
        ]);

        $response->assertSessionHasErrors(['antrean' => 'Jadwal praktik dokter tidak ditemukan atau sedang nonaktif.']);
        $this->assertSame(0, Queue::count());
    }

    public function test_exception_kuota_penuh_ditolak(): void
    {
        $this->jadwalHariIni->update(['kuota' => 1]);

        $this->actingAs($this->admin)->post(route('admin.antrean.store'), [
            'doctor_schedule_id' => $this->jadwalHariIni->id,
            'nama_pasien' => 'Pasien Pertama',
        ]);

        $response = $this->post(route('admin.antrean.store'), [
            'doctor_schedule_id' => $this->jadwalHariIni->id,
            'nama_pasien' => 'Pasien Kedua',
        ]);

        $response->assertSessionHasErrors(['antrean' => 'Jadwal Penuh. Kuota antrean untuk jadwal tersebut sudah habis.']);
        $this->assertSame(1, Queue::count());
    }

    public function test_exception_pasien_sudah_punya_antrean_aktif(): void
    {
        Queue::create([
            'patient_profile_id' => $this->profil->id,
            'doctor_schedule_id' => $this->jadwalHariIni->id,
            'tanggal_antrean' => '2026-12-01',
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.antrean.store'), [
            'doctor_schedule_id' => $this->jadwalHariIni->id,
            'nama_pasien' => 'Pasien Contoh',
            'email' => 'pasien.contoh@contoh.test',
        ]);

        $response->assertSessionHasErrors(['antrean' => 'Pasien Pasien Contoh sudah memiliki antrean aktif dengan nomor antrean 001.']);
        $this->assertSame(1, Queue::count());
    }

    public function test_exception_email_tidak_terdaftar_sebagai_pasien(): void
    {
        foreach (['tidak.ada@contoh.test', 'dokter.satu@contoh.test'] as $email) {
            $response = $this->actingAs($this->admin)->post(route('admin.antrean.store'), [
                'doctor_schedule_id' => $this->jadwalHariIni->id,
                'nama_pasien' => 'Pasien Walk-in',
                'email' => $email,
            ]);

            $response->assertSessionHasErrors(['antrean' => "Email {$email} tidak terdaftar sebagai akun pasien."]);
        }

        $this->assertSame(0, Queue::count());
    }

    public function test_exception_nama_pasien_dan_jadwal_wajib_diisi(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.antrean.store'), [
            'doctor_schedule_id' => '',
            'nama_pasien' => '',
        ]);

        $response->assertSessionHasErrors([
            'doctor_schedule_id' => 'Jadwal dokter wajib dipilih.',
            'nama_pasien' => 'Nama pasien wajib diisi.',
        ]);
        $this->assertSame(0, Queue::count());
    }

    public function test_exception_selain_admin_tidak_bisa_input_walk_in(): void
    {
        $dokter = User::where('email', 'dokter.satu@contoh.test')->first();

        foreach ([$this->pasien, $dokter] as $user) {
            $this->actingAs($user)->get(route('admin.antrean.create'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.antrean.store'), [
                'doctor_schedule_id' => $this->jadwalHariIni->id,
                'nama_pasien' => 'Pasien Walk-in',
            ])->assertForbidden();
        }

        auth()->logout();
        $this->get(route('admin.antrean.create'))->assertRedirect(route('login'));

        $this->assertSame(0, Queue::count());
    }

    // ── Helper ──────────────────────────────────────────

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
