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

// =========================================================================
// [pbi 16 - spk-44] feature test pembatalan & reschedule antrean oleh pasien
// =========================================================================
class PBI16RescheduleAntreanTest extends TestCase
{
    use RefreshDatabase;

    protected User $pasien;

    protected PatientProfile $profil;

    protected Doctor $doctor;

    protected Poli $poli;

    protected DoctorSchedule $scheduleAwal;

    protected DoctorSchedule $scheduleTujuan;

    protected string $tanggalAwal;

    protected string $tanggalTujuan;

    // siapkan data cabang, poli, dokter, pasien, serta 2 jadwal aktif (besok & lusa)
    protected function setUp(): void
    {
        parent::setUp();

        $cabang = KlinikCabang::create([
            'nama_cabang' => 'Klinik Bona Mitra Keluarga Bojongsoang',
            'alamat' => 'Jl. Raya Bojongsoang No. 123',
            'telepon' => '022-87654321',
            'status' => true,
        ]);

        $this->poli = Poli::create([
            'klinik_cabang_id' => $cabang->id,
            'nama_poli' => 'Poli Umum',
            'status' => true,
        ]);

        $userDokter = User::create([
            'name' => 'dr. Andi Pratama',
            'email' => 'andi.pbi16@bonamu.test',
            'no_hp' => '081200001601',
            'role' => 'dokter',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->doctor = Doctor::create([
            'user_id' => $userDokter->id,
            'nomor_sip' => 'SIP-2026-1601',
        ]);

        $this->pasien = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi.pbi16@bonamu.test',
            'no_hp' => '089876541601',
            'role' => 'pasien',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->profil = PatientProfile::create([
            'user_id' => $this->pasien->id,
            'tanggal_lahir' => '1995-05-15',
            'jenis_kelamin' => 'L',
            'alamat' => 'Jl. Bojongsoang Asri No. 10',
        ]);

        $this->tanggalAwal = Carbon::tomorrow()->toDateString();
        $this->tanggalTujuan = Carbon::tomorrow()->addDay()->toDateString();

        $this->scheduleAwal = DoctorSchedule::create([
            'doctor_id' => $this->doctor->id,
            'poli_id' => $this->poli->id,
            'hari' => QueueService::hariDariTanggal($this->tanggalAwal),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'kuota' => 10,
            'status' => true,
        ]);

        $this->scheduleTujuan = DoctorSchedule::create([
            'doctor_id' => $this->doctor->id,
            'poli_id' => $this->poli->id,
            'hari' => QueueService::hariDariTanggal($this->tanggalTujuan),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'kuota' => 10,
            'status' => true,
        ]);
    }

    // tc-pbi16-01 (normal): pasien dapat membuka halaman form reschedule antrean miliknya
    public function test_tc_pbi16_01_pasien_dapat_melihat_halaman_reschedule(): void
    {
        $queue = Queue::create([
            'patient_profile_id' => $this->profil->id,
            'doctor_schedule_id' => $this->scheduleAwal->id,
            'tanggal_antrean' => $this->tanggalAwal,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);

        $response = $this->actingAs($this->pasien)
            ->get(route('antrean.reschedule.form', $queue));

        $response->assertStatus(200);
        $response->assertSee('Penjadwalan Ulang (Reschedule) Antrean');
    }

    // tc-pbi16-02 (normal): pasien berhasil reschedule antrean ke tanggal dan jadwal tujuan baru
    public function test_tc_pbi16_02_pasien_berhasil_reschedule_ke_jadwal_baru(): void
    {
        $queue = Queue::create([
            'patient_profile_id' => $this->profil->id,
            'doctor_schedule_id' => $this->scheduleAwal->id,
            'tanggal_antrean' => $this->tanggalAwal,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);

        $response = $this->actingAs($this->pasien)
            ->put(route('antrean.reschedule', $queue), [
                'doctor_schedule_id' => $this->scheduleTujuan->id,
                'tanggal_antrean' => $this->tanggalTujuan,
            ]);

        $response->assertRedirect(route('antrean.show', $queue));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('queues', [
            'id' => $queue->id,
            'doctor_schedule_id' => $this->scheduleTujuan->id,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);
    }

    // tc-pbi16-03 (normal): pasien berhasil membatalkan antrean yang masih berstatus waiting
    public function test_tc_pbi16_03_pasien_berhasil_membatalkan_antrean(): void
    {
        $queue = Queue::create([
            'patient_profile_id' => $this->profil->id,
            'doctor_schedule_id' => $this->scheduleAwal->id,
            'tanggal_antrean' => $this->tanggalAwal,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);

        $response = $this->actingAs($this->pasien)
            ->post(route('antrean.cancel', $queue));

        $response->assertRedirect(route('antrean.index'));
        $response->assertSessionHas('success', 'Antrean Anda berhasil dibatalkan.');
        $this->assertDatabaseHas('queues', [
            'id' => $queue->id,
            'status' => Queue::STATUS_SKIPPED,
        ]);
    }

    // tc-pbi16-04 (normal): setelah membatalkan antrean lama, pasien bisa langsung ambil antrean baru lagi
    public function test_tc_pbi16_04_pasien_bisa_ambil_antrean_baru_setelah_batal(): void
    {
        $queueLama = Queue::create([
            'patient_profile_id' => $this->profil->id,
            'doctor_schedule_id' => $this->scheduleAwal->id,
            'tanggal_antrean' => $this->tanggalAwal,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);

        $this->actingAs($this->pasien)->post(route('antrean.cancel', $queueLama));

        $response = $this->actingAs($this->pasien)->post(route('antrean.store'), [
            'doctor_schedule_id' => $this->scheduleTujuan->id,
            'tanggal_antrean' => $this->tanggalTujuan,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('queues', [
            'patient_profile_id' => $this->profil->id,
            'doctor_schedule_id' => $this->scheduleTujuan->id,
            'status' => Queue::STATUS_WAITING,
        ]);
    }

    // tc-pbi16-05 (exception): batal dan reschedule ditolak jika status antrean bukan waiting
    public function test_tc_pbi16_05_ditolak_jika_status_antrean_bukan_waiting(): void
    {
        $queueSelesai = Queue::create([
            'patient_profile_id' => $this->profil->id,
            'doctor_schedule_id' => $this->scheduleAwal->id,
            'tanggal_antrean' => $this->tanggalAwal,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_COMPLETED,
        ]);

        $resBatal = $this->actingAs($this->pasien)->post(route('antrean.cancel', $queueSelesai));
        $resBatal->assertSessionHasErrors('antrean');

        $resReschedule = $this->actingAs($this->pasien)->put(route('antrean.reschedule', $queueSelesai), [
            'doctor_schedule_id' => $this->scheduleTujuan->id,
            'tanggal_antrean' => $this->tanggalTujuan,
        ]);
        $resReschedule->assertSessionHasErrors('antrean');
    }

    // tc-pbi16-06 (exception): reschedule ditolak jika jadwal dan tanggal tujuan sama persis dengan saat ini
    public function test_tc_pbi16_06_ditolak_jika_reschedule_ke_jadwal_dan_tanggal_sama(): void
    {
        $queue = Queue::create([
            'patient_profile_id' => $this->profil->id,
            'doctor_schedule_id' => $this->scheduleAwal->id,
            'tanggal_antrean' => $this->tanggalAwal,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);

        $response = $this->actingAs($this->pasien)->put(route('antrean.reschedule', $queue), [
            'doctor_schedule_id' => $this->scheduleAwal->id,
            'tanggal_antrean' => $this->tanggalAwal,
        ]);

        $response->assertSessionHasErrors('antrean');
    }

    // tc-pbi16-07 (exception): reschedule ditolak jika kuota jadwal tujuan sudah penuh
    public function test_tc_pbi16_07_ditolak_jika_kuota_jadwal_tujuan_penuh(): void
    {
        $this->scheduleTujuan->update(['kuota' => 1]);

        $pasienLain = User::create([
            'name' => 'Siti Rahmawati',
            'email' => 'siti.pbi16@bonamu.test',
            'no_hp' => '089876541602',
            'role' => 'pasien',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $profilLain = PatientProfile::create([
            'user_id' => $pasienLain->id,
            'tanggal_lahir' => '1997-08-20',
            'jenis_kelamin' => 'P',
            'alamat' => 'Jl. Telekomunikasi No. 5',
        ]);

        // isi 1 slot kuota di jadwal tujuan
        Queue::create([
            'patient_profile_id' => $profilLain->id,
            'doctor_schedule_id' => $this->scheduleTujuan->id,
            'tanggal_antrean' => $this->tanggalTujuan,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);

        $queueBudi = Queue::create([
            'patient_profile_id' => $this->profil->id,
            'doctor_schedule_id' => $this->scheduleAwal->id,
            'tanggal_antrean' => $this->tanggalAwal,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);

        $response = $this->actingAs($this->pasien)->put(route('antrean.reschedule', $queueBudi), [
            'doctor_schedule_id' => $this->scheduleTujuan->id,
            'tanggal_antrean' => $this->tanggalTujuan,
        ]);

        $response->assertSessionHasErrors('antrean');
    }

    // tc-pbi16-08 (exception): pasien ditolak dengan 403 saat mencoba batal/reschedule antrean milik orang lain
    public function test_tc_pbi16_08_ditolak_mengakses_reschedule_atau_batal_milik_orang_lain(): void
    {
        $pasienLain = User::create([
            'name' => 'Siti Rahmawati',
            'email' => 'siti.pbi16.403@bonamu.test',
            'no_hp' => '089876541603',
            'role' => 'pasien',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $profilLain = PatientProfile::create([
            'user_id' => $pasienLain->id,
            'tanggal_lahir' => '1997-08-20',
            'jenis_kelamin' => 'P',
            'alamat' => 'Jl. Telekomunikasi No. 5',
        ]);

        $queueOrangLain = Queue::create([
            'patient_profile_id' => $profilLain->id,
            'doctor_schedule_id' => $this->scheduleAwal->id,
            'tanggal_antrean' => $this->tanggalAwal,
            'nomor_antrean' => 1,
            'status' => Queue::STATUS_WAITING,
        ]);

        $this->actingAs($this->pasien)
            ->get(route('antrean.reschedule.form', $queueOrangLain))
            ->assertStatus(403);

        $this->actingAs($this->pasien)
            ->post(route('antrean.cancel', $queueOrangLain))
            ->assertStatus(403);
    }
}
