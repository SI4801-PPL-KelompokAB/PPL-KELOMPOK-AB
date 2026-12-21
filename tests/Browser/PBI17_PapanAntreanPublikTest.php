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
     * serta profil pasien uji agar setiap test case berjalan mandiri.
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

        // Bersihkan antrean uji lama pada jadwal & tanggal hari ini agar nomor urut rapi
        Queue::whereIn('doctor_schedule_id', [$scheduleUmum->id, $scheduleGigi->id])
            ->whereDate('tanggal_antrean', today())
            ->delete();

        Queue::whereIn('patient_profile_id', [$pasienSatu->id, $pasienDua->id, $pasienTiga->id])
            ->delete();

        return compact(
            'cabang',
            'poliUmum',
            'poliGigi',
            'scheduleUmum',
            'scheduleGigi',
            'pasienSatu',
            'pasienDua',
            'pasienTiga'
        );
    }

    /**
     * Helper untuk membuat atau mengambil profil pasien uji.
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
     * Helper untuk melakukan scroll pelan ke elemen tertentu agar nyaman dilihat saat demo.
     */
    protected function scrollPelanKe(Browser $browser, string $selector): void
    {
        $browser->script("
            const el = document.querySelector('{$selector}');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        ");
        $browser->pause(1500);
    }

    /**
     * TC-01 (Normal): Pengunjung tanpa login membuka halaman login lalu menuju Papan Antrean Publik.
     */
    public function test_tc01_pengunjung_membuka_papan_antrean_dari_login_tanpa_login(): void
    {
        $data = $this->siapkanDataUjiPapanAntrean();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->driver->manage()->deleteAllCookies();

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

            $this->scrollPelanKe($browser, '[dusk="poli-grid"]');
            $browser->pause(2000);
        });
    }

    /**
     * TC-02 (Normal): Papan antrean menampilkan nomor dipanggil, dilayani, dan menunggu
     * per poli tanpa membocorkan identitas pribadi pasien.
     */
    public function test_tc02_menampilkan_status_antrean_per_poli_tanpa_bocor_privasi(): void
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

        Queue::create([
            'patient_profile_id' => $data['pasienTiga']->id,
            'doctor_schedule_id' => $data['scheduleUmum']->id,
            'tanggal_antrean' => $today,
            'nomor_antrean' => 3,
            'status' => Queue::STATUS_WAITING,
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
                ->assertDontSee('Pasien Rahasia PBI17 Satu')
                ->assertDontSee('rahasia1.pbi17@bonamu.test')
                ->assertDontSee('081917000001');

            $this->scrollPelanKe($browser, '[dusk="poli-card-'.$data['poliUmum']->id.'"]');
            $browser->assertSeeIn('@poli-card-'.$data['poliUmum']->id, '001')
                ->assertSeeIn('@poli-card-'.$data['poliUmum']->id, '003')
                ->pause(2500);

            $this->scrollPelanKe($browser, '[dusk="poli-card-'.$data['poliGigi']->id.'"]');
            $browser->assertSeeIn('@poli-card-'.$data['poliGigi']->id, '002')
                ->pause(2500);
        });
    }

    /**
     * TC-03 (Real-time): Nomor antrean berubah otomatis tanpa refresh halaman
     * saat status berpindah dari waiting -> called -> serving.
     */
    public function test_tc03_pembaruan_realtime_tanpa_refresh_halaman(): void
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

            // Ubah status ke called (dipanggil) tanpa reload browser
            $queue->update(['status' => Queue::STATUS_CALLED]);

            // Tunggu polling real-time (tiap 4 detik) memperbarui layar
            $browser->waitForTextIn('@spotlight-antrean', '007', 12)
                ->assertSeeIn('@spotlight-antrean', 'SEDANG DIPANGGIL')
                ->pause(3500);

            // Ubah status ke serving (sedang dilayani) tanpa reload browser
            $queue->update(['status' => Queue::STATUS_SERVING]);

            $browser->waitForTextIn('@spotlight-antrean', 'SEDANG DILAYANI', 12)
                ->assertSeeIn('@spotlight-antrean', '007')
                ->pause(3500);
        });
    }

    /**
     * TC-04 (Normal): Pengunjung memfilter poli tertentu, mengaktifkan Mode TV (gelap),
     * dan mencoba tombol suara panggilan.
     */
    public function test_tc04_filter_poli_mode_tv_dan_toggle_suara(): void
    {
        $data = $this->siapkanDataUjiPapanAntrean();

        Queue::create([
            'patient_profile_id' => $data['pasienDua']->id,
            'doctor_schedule_id' => $data['scheduleGigi']->id,
            'tanggal_antrean' => today()->toDateString(),
            'nomor_antrean' => 5,
            'status' => Queue::STATUS_CALLED,
        ]);

        $this->browse(function (Browser $browser) use ($data) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/papan-antrean')
                ->pause(2500)
                ->select('#filterPoli', (string) $data['poliGigi']->id)
                ->pause(3000)
                ->assertQueryStringHas('poli', (string) $data['poliGigi']->id)
                ->assertSeeIn('@poli-card-'.$data['poliGigi']->id, '005')
                ->assertMissing('@poli-card-'.$data['poliUmum']->id);

            // Aktifkan Mode TV (gelap kontras tinggi)
            $browser->click('#btnTvTheme')
                ->pause(2500);

            // Aktifkan lalu matikan suara panggilan
            $browser->click('#btnSoundToggle')
                ->pause(2000)
                ->click('#btnSoundToggle')
                ->pause(2000);

            // Kembalikan ke mode terang agar rapi
            $browser->click('#btnTvTheme')
                ->pause(2000);
        });
    }

    /**
     * TC-05 (Exception/Isolasi Data): Antrean kemarin dan besok tidak tampil di papan hari ini.
     */
    public function test_tc05_antrean_kemarin_dan_besok_tidak_ditampilkan(): void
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
}
