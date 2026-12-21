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
use Carbon\Carbon;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI17_PapanAntreanPublikTest extends DuskTestCase
{
    /**
     * Helper untuk menyiapkan cabang, poli, dokter, jadwal hari ini,
     * serta profil pasien uji agar setiap test case berjalan mandiri dan bersih.
     */
    protected function siapkanDataUjiPapanAntrean(): array
    {
        $cabang = KlinikCabang::firstOrCreate(
            ['nama_cabang' => 'Klinik Bonamu Pusat'],
            [
                'alamat' => 'Jl. Bojongsoang No. 1',
                'nomor_telepon' => '022111222',
                'status' => true,
            ]
        );

        $poliUmum = Poli::withoutGlobalScopes()->firstOrCreate(
            ['klinik_cabang_id' => $cabang->id, 'nama_poli' => 'Poli Umum'],
            [
                'kode_poli' => 'PU',
                'deskripsi' => 'Layanan pemeriksaan kesehatan umum',
                'status' => true,
            ]
        );

        $poliGigi = Poli::withoutGlobalScopes()->firstOrCreate(
            ['klinik_cabang_id' => $cabang->id, 'nama_poli' => 'Poli Gigi dan Mulut'],
            [
                'kode_poli' => 'PGT',
                'deskripsi' => 'Layanan perawatan dan kesehatan gigi',
                'status' => true,
            ]
        );

        $dokterUmumUser = User::firstOrCreate(
            ['email' => 'dokter.umum.pbi17@bonamu.test'],
            [
                'name' => 'dr. Andi Wijaya',
                'no_hp' => '081217000001',
                'role' => 'dokter',
                'password' => bcrypt('password'),
                'is_active' => true,
            ]
        );
        $dokterUmum = Doctor::firstOrCreate(
            ['user_id' => $dokterUmumUser->id],
            ['nomor_sip' => 'SIP-PBI17-01']
        );

        $dokterGigiUser = User::firstOrCreate(
            ['email' => 'dokter.gigi.pbi17@bonamu.test'],
            [
                'name' => 'drg. Sari Melati',
                'no_hp' => '081217000002',
                'role' => 'dokter',
                'password' => bcrypt('password'),
                'is_active' => true,
            ]
        );
        $dokterGigi = Doctor::firstOrCreate(
            ['user_id' => $dokterGigiUser->id],
            ['nomor_sip' => 'SIP-PBI17-02']
        );

        $hariIni = QueueService::hariDariTanggal(today()->toDateString());

        $scheduleUmum = DoctorSchedule::updateOrCreate(
            [
                'doctor_id' => $dokterUmum->id,
                'poli_id' => $poliUmum->id,
                'hari' => $hariIni,
            ],
            [
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '22:00:00',
                'kuota' => 20,
                'status' => true,
            ]
        );

        $scheduleGigi = DoctorSchedule::updateOrCreate(
            [
                'doctor_id' => $dokterGigi->id,
                'poli_id' => $poliGigi->id,
                'hari' => $hariIni,
            ],
            [
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '22:00:00',
                'kuota' => 20,
                'status' => true,
            ]
        );

        $pasienSatu = $this->buatPasienUji('Pasien Rahasia PBI17 Satu', 'rahasia1.pbi17@bonamu.test', '081917000001');
        $pasienDua = $this->buatPasienUji('Pasien Rahasia PBI17 Dua', 'rahasia2.pbi17@bonamu.test', '081917000002');
        $pasienTiga = $this->buatPasienUji('Pasien Rahasia PBI17 Tiga', 'rahasia3.pbi17@bonamu.test', '081917000003');
        $pasienEmpat = $this->buatPasienUji('Pasien Rahasia PBI17 Empat', 'rahasia4.pbi17@bonamu.test', '081917000004');

        // Bersihkan antrean uji hari ini agar setiap skenario dimulai dari kondisi rapi
        Queue::whereDate('tanggal_antrean', today())->delete();
        Queue::whereIn('patient_profile_id', [
            $pasienSatu->id,
            $pasienDua->id,
            $pasienTiga->id,
            $pasienEmpat->id,
        ])->delete();

        return compact(
            'cabang',
            'poliUmum',
            'poliGigi',
            'scheduleUmum',
            'scheduleGigi',
            'pasienSatu',
            'pasienDua',
            'pasienTiga',
            'pasienEmpat',
            'hariIni'
        );
    }

    /**
     * Helper untuk membuat atau memperbarui profil pasien uji.
     */
    protected function buatPasienUji(string $nama, string $email, string $noHp): PatientProfile
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $nama,
                'no_hp' => $noHp,
                'role' => 'pasien',
                'password' => bcrypt('password'),
                'is_active' => true,
            ]
        );

        return PatientProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'tanggal_lahir' => '1995-05-15',
                'jenis_kelamin' => 'L',
                'alamat' => 'Jl. Privasi No. 17',
            ]
        );
    }

    /**
     * Helper untuk melakukan scroll pelan ke elemen agar mudah dilihat saat demo.
     */
    protected function scrollPelanKe(Browser $browser, string $selector): void
    {
        $browser->script("
            const el = document.querySelector('{$selector}');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        ");
        $browser->pause(1800);
    }

    /**
     * TC-01: Pengunjung mengakses papan antrean tanpa login.
     */
    public function test_tc01_pengunjung_mengakses_papan_antrean_tanpa_login(): void
    {
        $data = $this->siapkanDataUjiPapanAntrean();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->driver->manage()->deleteAllCookies();

            // Buka halaman login tanpa autentikasi, lalu klik tombol Papan Antrean Publik
            $browser->visit('/login')
                ->pause(2500)
                ->assertSee('Masuk ke Akun Anda')
                ->click('@link-papan-antrean-publik')
                ->waitForLocation('/papan-antrean', 10000)
                ->pause(3000)
                ->assertSee('Papan Antrean Publik Ruang Tunggu')
                ->assertSeeIn('@live-indicator', 'LIVE')
                ->assertSee($data['poliUmum']->nama_poli)
                ->assertSee($data['poliGigi']->nama_poli);

            // Scroll pelan ke daftar kartu poli
            $this->scrollPelanKe($browser, '[dusk="poli-grid"]');
            $browser->pause(2000);
        });
    }

    /**
     * TC-02: Papan menampilkan antrean yang dipanggil dan sedang dilayani hari ini.
     */
    public function test_tc02_papan_menampilkan_antrean_dipanggil_dan_sedang_dilayani_hari_ini(): void
    {
        $data = $this->siapkanDataUjiPapanAntrean();
        $today = today()->toDateString();

        Queue::create([
            'patient_profile_id' => $data['pasienSatu']->id,
            'doctor_schedule_id' => $data['scheduleUmum']->id,
            'tanggal_antrean' => $today,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_CALLED,
        ]);

        Queue::create([
            'patient_profile_id' => $data['pasienDua']->id,
            'doctor_schedule_id' => $data['scheduleGigi']->id,
            'tanggal_antrean' => $today,
            'nomor_antrean' => 2,
            'status' => Queue::STATUS_SERVING,
        ]);

        $this->browse(function (Browser $browser) use ($data) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/papan-antrean')
                ->pause(3000)
                ->assertSeeIn('@spotlight-antrean', '001')
                ->assertSee('Dipanggil')
                ->assertSee('Sedang Dilayani')
                ->assertSee('dr. Andi Wijaya')
                ->assertSee('drg. Sari Melati')
                // Pastikan identitas pribadi pasien tidak bocor di papan publik
                ->assertDontSee('Pasien Rahasia PBI17 Satu')
                ->assertDontSee('rahasia1.pbi17@bonamu.test')
                ->assertDontSee('081917000001');

            $this->scrollPelanKe($browser, '[dusk="poli-card-'.$data['poliUmum']->id.'"]');
            $browser->assertSeeIn('@poli-card-'.$data['poliUmum']->id, '001')
                ->pause(2500);

            $this->scrollPelanKe($browser, '[dusk="poli-card-'.$data['poliGigi']->id.'"]');
            $browser->assertSeeIn('@poli-card-'.$data['poliGigi']->id, '002')
                ->pause(2500);
        });
    }

    /**
     * TC-03: Belum ada antrean yang dipanggil.
     */
    public function test_tc03_belum_ada_antrean_yang_dipanggil(): void
    {
        $data = $this->siapkanDataUjiPapanAntrean();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/papan-antrean')
                ->pause(3000)
                ->assertSeeIn('@spotlight-antrean', '---')
                ->assertSee('Belum Ada Panggilan Saat Ini')
                ->assertSee('Belum Ada Panggilan');

            $this->scrollPelanKe($browser, '[dusk="poli-card-'.$data['poliUmum']->id.'"]');
            $browser->assertSeeIn('@poli-card-'.$data['poliUmum']->id, '---')
                ->assertSeeIn('@poli-card-'.$data['poliUmum']->id, 'Belum ada pasien dalam antrean aktif')
                ->pause(2500);
        });
    }

    /**
     * TC-04: Papan menampilkan daftar antrean berikutnya.
     */
    public function test_tc04_papan_menampilkan_daftar_antrean_berikutnya(): void
    {
        $data = $this->siapkanDataUjiPapanAntrean();
        $today = today()->toDateString();

        // Nomor 001 sedang dilayani, sementara 002, 003, 004 menunggu
        Queue::create([
            'patient_profile_id' => $data['pasienSatu']->id,
            'doctor_schedule_id' => $data['scheduleUmum']->id,
            'tanggal_antrean' => $today,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_SERVING,
        ]);

        Queue::create([
            'patient_profile_id' => $data['pasienDua']->id,
            'doctor_schedule_id' => $data['scheduleUmum']->id,
            'tanggal_antrean' => $today,
            'nomor_antrean' => 2,
            'status' => Queue::STATUS_WAITING,
        ]);

        Queue::create([
            'patient_profile_id' => $data['pasienTiga']->id,
            'doctor_schedule_id' => $data['scheduleUmum']->id,
            'tanggal_antrean' => $today,
            'nomor_antrean' => 3,
            'status' => Queue::STATUS_WAITING,
        ]);

        Queue::create([
            'patient_profile_id' => $data['pasienEmpat']->id,
            'doctor_schedule_id' => $data['scheduleUmum']->id,
            'tanggal_antrean' => $today,
            'nomor_antrean' => 4,
            'status' => Queue::STATUS_WAITING,
        ]);

        $this->browse(function (Browser $browser) use ($data) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/papan-antrean')
                ->pause(3000);

            $this->scrollPelanKe($browser, '[dusk="poli-card-'.$data['poliUmum']->id.'"]');

            $browser->assertSeeIn('@poli-card-'.$data['poliUmum']->id, 'Antrean Berikutnya')
                ->assertSeeIn('@poli-card-'.$data['poliUmum']->id, '3 Menunggu')
                ->assertSeeIn('@poli-card-'.$data['poliUmum']->id, '002')
                ->assertSeeIn('@poli-card-'.$data['poliUmum']->id, '003')
                ->assertSeeIn('@poli-card-'.$data['poliUmum']->id, '004')
                ->pause(3000);
        });
    }

    /**
     * TC-05: Antrean selain hari ini tidak ditampilkan.
     */
    public function test_tc05_antrean_selain_hari_ini_tidak_ditampilkan(): void
    {
        $data = $this->siapkanDataUjiPapanAntrean();

        Queue::create([
            'patient_profile_id' => $data['pasienSatu']->id,
            'doctor_schedule_id' => $data['scheduleUmum']->id,
            'tanggal_antrean' => Carbon::yesterday()->toDateString(),
            'nomor_antrean' => 99,
            'status' => Queue::STATUS_CALLED,
        ]);

        Queue::create([
            'patient_profile_id' => $data['pasienDua']->id,
            'doctor_schedule_id' => $data['scheduleUmum']->id,
            'tanggal_antrean' => Carbon::tomorrow()->toDateString(),
            'nomor_antrean' => 88,
            'status' => Queue::STATUS_SERVING,
        ]);

        $this->browse(function (Browser $browser) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/papan-antrean')
                ->pause(3000)
                ->assertSeeIn('@spotlight-antrean', '---')
                ->assertDontSee('099')
                ->assertDontSee('088')
                ->pause(2500);
        });
    }

    /**
     * TC-06: Papan diperbarui otomatis (verifikasi JavaScript real-time polling JSON tanpa refresh).
     */
    public function test_tc06_papan_diperbarui_otomatis(): void
    {
        $data = $this->siapkanDataUjiPapanAntrean();

        $queue = Queue::create([
            'patient_profile_id' => $data['pasienSatu']->id,
            'doctor_schedule_id' => $data['scheduleUmum']->id,
            'tanggal_antrean' => today()->toDateString(),
            'nomor_antrean' => 7,
            'status' => Queue::STATUS_WAITING,
        ]);

        $this->browse(function (Browser $browser) use ($queue) {
            $browser->driver->manage()->deleteAllCookies();

            // Kondisi awal: antrean 007 masih berstatus waiting (spotlight ---)
            $browser->visit('/papan-antrean')
                ->pause(3000)
                ->assertSeeIn('@spotlight-antrean', '---')
                ->assertSee('007')
                ->pause(2000);

            // Ubah status di DB menjadi 'called' TANPA reload browser
            $queue->update(['status' => Queue::STATUS_CALLED]);

            // Tunggu polling JSON otomatis (setiap 4 detik) memperbarui DOM
            $browser->waitForTextIn('@spotlight-antrean', '007', 12)
                ->assertSeeIn('@spotlight-antrean', 'SEDANG DIPANGGIL')
                ->pause(3500);

            // Coba klik tombol Mode TV (tema gelap) untuk memperlihatkan visual saat demo
            $browser->click('#btnTvTheme')
                ->pause(2500);

            // Ubah status di DB menjadi 'serving' TANPA reload browser
            $queue->update(['status' => Queue::STATUS_SERVING]);

            $browser->waitForTextIn('@spotlight-antrean', 'SEDANG DILAYANI', 12)
                ->assertSeeIn('@spotlight-antrean', '007')
                ->pause(3500);

            // Kembalikan ke mode terang
            $browser->click('#btnTvTheme')
                ->pause(2000);
        });
    }

    /**
     * TC-07: Kartu Poli Gigi tidak ditampilkan atau tampil "Tidak ada jadwal praktik hari ini".
     */
    public function test_tc07_poli_gigi_tanpa_jadwal_hari_ini(): void
    {
        $data = $this->siapkanDataUjiPapanAntrean();

        // Nonaktifkan seluruh jadwal Poli Gigi pada hari ini
        DoctorSchedule::where('poli_id', $data['poliGigi']->id)
            ->where('hari', $data['hariIni'])
            ->update(['status' => false]);

        $this->browse(function (Browser $browser) use ($data) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/papan-antrean')
                ->pause(3000);

            $this->scrollPelanKe($browser, '[dusk="poli-card-'.$data['poliGigi']->id.'"]');

            $browser->assertSeeIn('@poli-card-'.$data['poliGigi']->id, $data['poliGigi']->nama_poli)
                ->assertSeeIn('@poli-card-'.$data['poliGigi']->id, 'Tidak ada jadwal praktik hari ini')
                ->pause(3000);
        });
    }
}
