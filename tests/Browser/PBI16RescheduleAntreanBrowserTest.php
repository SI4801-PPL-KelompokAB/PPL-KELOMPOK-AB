<?php

namespace Tests\Browser;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\PatientProfile;
use App\Models\Poli;
use App\Models\Queue;
use App\Models\User;
use App\Services\QueueService;
use Carbon\Carbon;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

// =========================================================================
// [pbi 16 - spk-44] browser test dusk pembatalan & reschedule antrean pasien
// =========================================================================
class PBI16RescheduleAntreanBrowserTest extends DuskTestCase
{
    protected string $tanggalAwal;

    protected string $tanggalTujuan;

    protected DoctorSchedule $scheduleAwal;

    protected DoctorSchedule $scheduleTujuan;

    protected Poli $poli;

    protected PatientProfile $profil;

    protected User $pasien;

    // siapkan akun pasien budi, profil lengkap, poli, serta 2 jadwal dokter aktif (besok & lusa)
    protected function setUp(): void
    {
        parent::setUp();

        $this->pasien = User::firstOrCreate(
            ['no_hp' => '089876543210'],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi.dusk@bonamu.test',
                'role' => 'pasien',
                'password' => bcrypt('password'),
                'is_active' => true,
            ]
        );

        $this->profil = PatientProfile::updateOrCreate(
            ['user_id' => $this->pasien->id],
            [
                'tanggal_lahir' => '1995-05-15',
                'jenis_kelamin' => 'L',
                'alamat' => 'Jl. Bojongsoang Asri No. 10',
            ]
        );

        $this->poli = Poli::withoutGlobalScopes()->first();
        $doctor = Doctor::first();

        $this->tanggalAwal = Carbon::tomorrow()->toDateString();
        $this->tanggalTujuan = Carbon::tomorrow()->addDay()->toDateString();

        $this->scheduleAwal = DoctorSchedule::updateOrCreate(
            ['doctor_id' => $doctor->id, 'poli_id' => $this->poli->id, 'hari' => QueueService::hariDariTanggal($this->tanggalAwal)],
            [
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '12:00:00',
                'kuota' => 10,
                'status' => true,
            ]
        );

        $this->scheduleTujuan = DoctorSchedule::updateOrCreate(
            ['doctor_id' => $doctor->id, 'poli_id' => $this->poli->id, 'hari' => QueueService::hariDariTanggal($this->tanggalTujuan)],
            [
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '12:00:00',
                'kuota' => 10,
                'status' => true,
            ]
        );
    }

    // fungsi bantu: otomatis login sebagai pasien budi di browser kalau belum login
    protected function pastikanLoginPasien(Browser $browser, string $targetUrl): void
    {
        $browser->visit($targetUrl)->pause(600);

        if (str_contains($browser->driver->getCurrentURL(), '/login')) {
            $browser->type('no_hp', '089876543210')
                ->type('password', 'password')
                ->click('button[type="submit"]')
                ->pause(1000)
                ->visit($targetUrl)
                ->pause(800);
        }
    }

    // fungsi bantu: siapkan 1 antrean aktif (waiting) milik budi pada tanggal awal
    protected function siapkanAntreanAktifBudi(): Queue
    {
        Queue::where('patient_profile_id', $this->profil->id)->delete();

        $lastNomor = Queue::where('doctor_schedule_id', $this->scheduleAwal->id)
            ->whereDate('tanggal_antrean', $this->tanggalAwal)
            ->max('nomor_antrean') ?? 0;

        return Queue::create([
            'patient_profile_id' => $this->profil->id,
            'doctor_schedule_id' => $this->scheduleAwal->id,
            'tanggal_antrean' => $this->tanggalAwal,
            'nomor_antrean' => $lastNomor + 1,
            'status' => Queue::STATUS_WAITING,
        ]);
    }

    // tc-pbi16-01 (normal): pasien membuka halaman form penjadwalan ulang (reschedule) antrean aktif miliknya
    public function test_tc_pbi16_01_pasien_melihat_halaman_form_reschedule(): void
    {
        $queue = $this->siapkanAntreanAktifBudi();

        $this->browse(function (Browser $browser) use ($queue) {
            $this->pastikanLoginPasien($browser, '/antrean/'.$queue->id.'/reschedule');

            $browser->pause(800)
                ->assertSee('Penjadwalan Ulang (Reschedule) Antrean')
                ->assertSee('Jadwal Antrean Saat Ini');
        });
    }

    // tc-pbi16-02 (normal): pasien berhasil reschedule antrean ke tanggal/jadwal baru (data ter-update di phpmyadmin)
    public function test_tc_pbi16_02_pasien_berhasil_reschedule_ke_jadwal_baru(): void
    {
        $queue = $this->siapkanAntreanAktifBudi();

        $this->browse(function (Browser $browser) use ($queue) {
            $this->pastikanLoginPasien(
                $browser,
                '/antrean/'.$queue->id.'/reschedule?poli='.$this->poli->id.'&tanggal='.$this->tanggalTujuan
            );

            $browser->pause(800)
                ->click('@btn-pilih-reschedule-'.$this->scheduleTujuan->id)
                ->pause(500)
                ->acceptDialog()
                ->pause(1500)
                ->assertPathIs('/antrean/'.$queue->id)
                ->assertSee('Jadwal antrean berhasil diubah');
        });
    }

    // tc-pbi16-03 (normal): pasien berhasil membatalkan antrean aktif miliknya (status jadi skipped di phpmyadmin)
    public function test_tc_pbi16_03_pasien_berhasil_membatalkan_antrean(): void
    {
        $queue = $this->siapkanAntreanAktifBudi();

        $this->browse(function (Browser $browser) use ($queue) {
            $this->pastikanLoginPasien($browser, '/antrean/'.$queue->id);

            $browser->pause(800)
                ->click('@btn-batal-antrean')
                ->pause(500)
                ->acceptDialog()
                ->pause(1500)
                ->assertPathIs('/antrean')
                ->assertSee('Antrean Anda berhasil dibatalkan.');
        });
    }

    // tc-pbi16-04 (normal): setelah membatalkan antrean lama, pasien dapat mengambil antrean online baru lagi
    public function test_tc_pbi16_04_pasien_bisa_ambil_antrean_baru_setelah_batal(): void
    {
        $queue = $this->siapkanAntreanAktifBudi();

        $this->browse(function (Browser $browser) use ($queue) {
            // batalkan antrean lama dulu
            $this->pastikanLoginPasien($browser, '/antrean/'.$queue->id);
            $browser->pause(600)
                ->click('@btn-batal-antrean')
                ->pause(500)
                ->acceptDialog()
                ->pause(1200)
                ->assertSee('Antrean Anda berhasil dibatalkan.');

            // lalu ambil antrean baru di tanggal tujuan (tidak terblokir antrean ganda)
            $browser->visit('/antrean/ambil?poli='.$this->poli->id.'&tanggal='.$this->tanggalTujuan)
                ->pause(1000)
                ->click('@btn-ambil-antrean-'.$this->scheduleTujuan->id)
                ->pause(500)
                ->acceptDialog()
                ->pause(1500)
                ->assertSee('Nomor Antrean Anda');
        });
    }

    // tc-pbi16-05 (exception): antrean yang sudah bukan berstatus waiting ditolak untuk reschedule
    public function test_tc_pbi16_05_ditolak_jika_status_antrean_bukan_waiting(): void
    {
        $queue = $this->siapkanAntreanAktifBudi();
        $queue->update(['status' => Queue::STATUS_COMPLETED]);

        $this->browse(function (Browser $browser) use ($queue) {
            $this->pastikanLoginPasien($browser, '/antrean/'.$queue->id.'/reschedule');

            $browser->pause(1000)
                ->assertSee('dapat dijadwalkan ulang')
                ->assertSee('Tidak Dapat Dijadwalkan Ulang');
        });
    }

    // tc-pbi16-06 (exception): pasien ditolak saat memilih jadwal dan tanggal yang sama persis dengan saat ini
    public function test_tc_pbi16_06_ditolak_jika_reschedule_ke_jadwal_dan_tanggal_sama(): void
    {
        $queue = $this->siapkanAntreanAktifBudi();

        $this->browse(function (Browser $browser) use ($queue) {
            $this->pastikanLoginPasien(
                $browser,
                '/antrean/'.$queue->id.'/reschedule?poli='.$this->poli->id.'&tanggal='.$this->tanggalAwal
            );

            $browser->pause(800)
                ->click('@btn-pilih-reschedule-'.$this->scheduleAwal->id)
                ->pause(1500)
                ->assertSee('Anda sudah terdaftar pada jadwal dan tanggal tersebut.');
        });
    }

    // tc-pbi16-07 (exception): pasien melihat jadwal penuh saat kuota jadwal tujuan sudah habis
    public function test_tc_pbi16_07_ditolak_jika_kuota_jadwal_tujuan_penuh(): void
    {
        $queueBudi = $this->siapkanAntreanAktifBudi();

        $pasienLain = User::firstOrCreate(
            ['no_hp' => '089876543299'],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'siti.dusk@bonamu.test',
                'role' => 'pasien',
                'password' => bcrypt('password'),
                'is_active' => true,
            ]
        );

        $profilLain = PatientProfile::updateOrCreate(
            ['user_id' => $pasienLain->id],
            [
                'tanggal_lahir' => '1997-08-20',
                'jenis_kelamin' => 'P',
                'alamat' => 'Jl. Telekomunikasi No. 5',
            ]
        );

        // buat 1 antrean di jadwal tujuan lalu ubah kuota jadwal tujuan jadi 1 (penuh)
        $lastNomorTujuan = Queue::where('doctor_schedule_id', $this->scheduleTujuan->id)
            ->whereDate('tanggal_antrean', $this->tanggalTujuan)
            ->max('nomor_antrean') ?? 0;

        Queue::firstOrCreate(
            [
                'patient_profile_id' => $profilLain->id,
                'doctor_schedule_id' => $this->scheduleTujuan->id,
                'tanggal_antrean' => $this->tanggalTujuan,
                'status' => Queue::STATUS_WAITING,
            ],
            [
                'nomor_antrean' => $lastNomorTujuan + 1,
            ]
        );

        $this->scheduleTujuan->update(['kuota' => 1]);

        $this->browse(function (Browser $browser) use ($queueBudi) {
            $this->pastikanLoginPasien(
                $browser,
                '/antrean/'.$queueBudi->id.'/reschedule?poli='.$this->poli->id.'&tanggal='.$this->tanggalTujuan
            );

            $browser->pause(1000)
                ->assertSee('Jadwal Penuh');
        });

        // kembalikan kuota jadwal tujuan ke 10
        $this->scheduleTujuan->update(['kuota' => 10]);
    }

    // tc-pbi16-08 (exception): pasien ditolak dengan 403 saat membuka halaman reschedule milik pasien lain
    public function test_tc_pbi16_08_ditolak_mengakses_reschedule_milik_orang_lain(): void
    {
        $pasienLain = User::firstOrCreate(
            ['no_hp' => '089876543299'],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'siti.dusk@bonamu.test',
                'role' => 'pasien',
                'password' => bcrypt('password'),
                'is_active' => true,
            ]
        );

        $profilLain = PatientProfile::updateOrCreate(
            ['user_id' => $pasienLain->id],
            [
                'tanggal_lahir' => '1997-08-20',
                'jenis_kelamin' => 'P',
                'alamat' => 'Jl. Telekomunikasi No. 5',
            ]
        );

        $lastNomor = Queue::where('doctor_schedule_id', $this->scheduleAwal->id)
            ->whereDate('tanggal_antrean', $this->tanggalAwal)
            ->max('nomor_antrean') ?? 0;

        $queueOrangLain = Queue::firstOrCreate(
            [
                'patient_profile_id' => $profilLain->id,
                'doctor_schedule_id' => $this->scheduleAwal->id,
                'tanggal_antrean' => $this->tanggalAwal,
                'status' => Queue::STATUS_WAITING,
            ],
            [
                'nomor_antrean' => $lastNomor + 1,
            ]
        );

        $this->browse(function (Browser $browser) use ($queueOrangLain) {
            $this->pastikanLoginPasien($browser, '/antrean/'.$queueOrangLain->id.'/reschedule');

            $browser->pause(1000)
                ->assertSee('403');
        });
    }
}
