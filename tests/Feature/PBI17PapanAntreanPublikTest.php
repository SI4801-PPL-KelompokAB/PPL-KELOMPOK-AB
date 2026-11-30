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

class PBI17PapanAntreanPublikTest extends TestCase
{
    use RefreshDatabase;

    protected KlinikCabang $cabangPusat;

    protected KlinikCabang $cabangLain;

    protected Poli $poliUmum;

    protected Poli $poliGigi;

    protected Poli $poliNonaktif;

    protected DoctorSchedule $scheduleUmum;

    protected DoctorSchedule $scheduleGigi;

    protected PatientProfile $pasienSatu;

    protected PatientProfile $pasienDua;

    protected PatientProfile $pasienTiga;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cabangPusat = KlinikCabang::create([
            'nama_cabang' => 'Klinik Bonamu Pusat',
            'alamat' => 'Jl. Bojongsoang No. 1',
            'nomor_telepon' => '022111222',
            'status' => true,
        ]);

        $this->cabangLain = KlinikCabang::create([
            'nama_cabang' => 'Klinik Bonamu Dago',
            'alamat' => 'Jl. Dago No. 88',
            'nomor_telepon' => '022333444',
            'status' => true,
        ]);

        $this->poliUmum = Poli::create([
            'klinik_cabang_id' => $this->cabangPusat->id,
            'kode_poli' => 'PU',
            'nama_poli' => 'Poli Umum',
            'status' => true,
        ]);

        $this->poliGigi = Poli::create([
            'klinik_cabang_id' => $this->cabangPusat->id,
            'kode_poli' => 'PGT',
            'nama_poli' => 'Poli Gigi dan Mulut',
            'status' => true,
        ]);

        $this->poliNonaktif = Poli::create([
            'klinik_cabang_id' => $this->cabangPusat->id,
            'kode_poli' => 'NON',
            'nama_poli' => 'Poli Nonaktif',
            'status' => false,
        ]);

        $dokterUmumUser = User::create([
            'name' => 'dr. Andi Wijaya',
            'email' => 'andi.pbi17@bonamu.test',
            'no_hp' => '0811100001',
            'role' => 'dokter',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $dokterUmum = Doctor::create([
            'user_id' => $dokterUmumUser->id,
            'nomor_sip' => 'SIP-1701',
        ]);

        $dokterGigiUser = User::create([
            'name' => 'drg. Sari Melati',
            'email' => 'sari.pbi17@bonamu.test',
            'no_hp' => '0811100002',
            'role' => 'dokter',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $dokterGigi = Doctor::create([
            'user_id' => $dokterGigiUser->id,
            'nomor_sip' => 'SIP-1702',
        ]);

        $hariIni = QueueService::hariDariTanggal(today()->toDateString());

        $this->scheduleUmum = DoctorSchedule::create([
            'doctor_id' => $dokterUmum->id,
            'poli_id' => $this->poliUmum->id,
            'hari' => $hariIni,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '14:00:00',
            'kuota' => 20,
            'status' => true,
        ]);

        $this->scheduleGigi = DoctorSchedule::create([
            'doctor_id' => $dokterGigi->id,
            'poli_id' => $this->poliGigi->id,
            'hari' => $hariIni,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '15:00:00',
            'kuota' => 15,
            'status' => true,
        ]);

        $this->pasienSatu = $this->buatPasien('Pasien Rahasia Satu', 'rahasia1@bonamu.test', '0819000001');
        $this->pasienDua = $this->buatPasien('Pasien Rahasia Dua', 'rahasia2@bonamu.test', '0819000002');
        $this->pasienTiga = $this->buatPasien('Pasien Rahasia Tiga', 'rahasia3@bonamu.test', '0819000003');
    }

    private function buatPasien(string $nama, string $email, string $noHp): PatientProfile
    {
        $user = User::create([
            'name' => $nama,
            'email' => $email,
            'no_hp' => $noHp,
            'role' => 'pasien',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        return PatientProfile::create([
            'user_id' => $user->id,
            'tanggal_lahir' => '1995-01-01',
            'jenis_kelamin' => 'L',
            'alamat' => 'Jl. Privasi No. 10',
        ]);
    }

    public function test_pengunjung_dapat_mengakses_papan_antrean_tanpa_login(): void
    {
        $this->assertGuest();

        $response = $this->get(route('papan-antrean.index'));

        $response->assertStatus(200)
            ->assertSee('Papan Antrean Publik Ruang Tunggu')
            ->assertSee('Poli Umum')
            ->assertSee('Poli Gigi dan Mulut')
            ->assertDontSee('Poli Nonaktif');
    }

    public function test_papan_antrean_menampilkan_nomor_dipanggil_dan_dilayani_per_poli_tanpa_membocorkan_identitas_pasien(): void
    {
        $today = today()->toDateString();

        Queue::create([
            'patient_profile_id' => $this->pasienSatu->id,
            'doctor_schedule_id' => $this->scheduleUmum->id,
            'tanggal_antrean' => $today,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_CALLED,
        ]);

        Queue::create([
            'patient_profile_id' => $this->pasienDua->id,
            'doctor_schedule_id' => $this->scheduleGigi->id,
            'tanggal_antrean' => $today,
            'nomor_antrean' => 2,
            'status' => Queue::STATUS_SERVING,
        ]);

        Queue::create([
            'patient_profile_id' => $this->pasienTiga->id,
            'doctor_schedule_id' => $this->scheduleUmum->id,
            'tanggal_antrean' => $today,
            'nomor_antrean' => 3,
            'status' => Queue::STATUS_WAITING,
        ]);

        $response = $this->get(route('papan-antrean.index'));

        $response->assertStatus(200)
            ->assertSee('001')
            ->assertSee('002')
            ->assertSee('003')
            ->assertSee('Dipanggil')
            ->assertSee('Sedang Dilayani')
            ->assertSee('dr. Andi Wijaya')
            ->assertSee('drg. Sari Melati')
            ->assertDontSee('Pasien Rahasia Satu')
            ->assertDontSee('rahasia1@bonamu.test')
            ->assertDontSee('0819000001');
    }

    public function test_endpoint_json_realtime_mengembalikan_status_terkini_per_poli(): void
    {
        $today = today()->toDateString();

        $queue = Queue::create([
            'patient_profile_id' => $this->pasienSatu->id,
            'doctor_schedule_id' => $this->scheduleUmum->id,
            'tanggal_antrean' => $today,
            'nomor_antrean' => 4,
            'status' => Queue::STATUS_WAITING,
        ]);

        $initialJson = $this->getJson(route('papan-antrean.data'));
        $initialJson->assertStatus(200)
            ->assertJsonPath('stats.waiting', 1)
            ->assertJsonPath('stats.called', 0)
            ->assertJsonPath('spotlight', null);

        // Simulasikan admin memanggil antrean
        $queue->update(['status' => Queue::STATUS_CALLED]);

        $calledJson = $this->getJson(route('papan-antrean.data'));
        $calledJson->assertStatus(200)
            ->assertJsonPath('stats.called', 1)
            ->assertJsonPath('stats.waiting', 0)
            ->assertJsonPath('spotlight.formatted_nomor', '004')
            ->assertJsonPath('spotlight.status', 'called')
            ->assertJsonPath('spotlight.nama_poli', 'Poli Umum');

        // Simulasikan admin mengubah status ke sedang dilayani
        $queue->update(['status' => Queue::STATUS_SERVING]);

        $servingJson = $this->getJson(route('papan-antrean.data'));
        $servingJson->assertStatus(200)
            ->assertJsonPath('stats.called', 0)
            ->assertJsonPath('stats.serving', 1)
            ->assertJsonPath('spotlight.formatted_nomor', '004')
            ->assertJsonPath('spotlight.status', 'serving');
    }

    public function test_papan_antrean_hanya_menampilkan_antrean_hari_ini(): void
    {
        Queue::create([
            'patient_profile_id' => $this->pasienSatu->id,
            'doctor_schedule_id' => $this->scheduleUmum->id,
            'tanggal_antrean' => Carbon::yesterday()->toDateString(),
            'nomor_antrean' => 99,
            'status' => Queue::STATUS_CALLED,
        ]);

        Queue::create([
            'patient_profile_id' => $this->pasienDua->id,
            'doctor_schedule_id' => $this->scheduleUmum->id,
            'tanggal_antrean' => Carbon::tomorrow()->toDateString(),
            'nomor_antrean' => 88,
            'status' => Queue::STATUS_SERVING,
        ]);

        $response = $this->getJson(route('papan-antrean.data'));

        $response->assertStatus(200)
            ->assertJsonPath('stats.called', 0)
            ->assertJsonPath('stats.serving', 0)
            ->assertJsonPath('spotlight', null);
    }

    public function test_filter_poli_dan_cabang_berfungsi_pada_papan_antrean(): void
    {
        $poliDago = Poli::create([
            'klinik_cabang_id' => $this->cabangLain->id,
            'kode_poli' => 'DGO',
            'nama_poli' => 'Poli Anak Dago',
            'status' => true,
        ]);

        $byPoli = $this->get(route('papan-antrean.index', ['poli' => $this->poliGigi->id]));
        $byPoli->assertStatus(200)
            ->assertSee('Poli Gigi dan Mulut')
            ->assertViewHas('board', function (array $board) {
                return count($board['polis']) === 1
                    && $board['polis'][0]['id'] === $this->poliGigi->id;
            });

        $byPoliJson = $this->getJson(route('papan-antrean.data', ['poli' => $this->poliGigi->id]));
        $byPoliJson->assertStatus(200)
            ->assertJsonCount(1, 'polis')
            ->assertJsonPath('polis.0.id', $this->poliGigi->id);

        $byCabang = $this->getJson(route('papan-antrean.data', ['cabang' => $this->cabangLain->id]));
        $byCabang->assertStatus(200)
            ->assertJsonPath('clinic_name', 'Klinik Bonamu Dago')
            ->assertJsonCount(1, 'polis')
            ->assertJsonPath('polis.0.id', $poliDago->id);
    }

    public function test_halaman_login_menyediakan_tautan_ke_papan_antrean_publik(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee(route('papan-antrean.index'));
    }
}
