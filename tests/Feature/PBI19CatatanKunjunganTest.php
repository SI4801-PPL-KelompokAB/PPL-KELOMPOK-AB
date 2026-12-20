<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\KlinikCabang;
use App\Models\PatientProfile;
use App\Models\Poli;
use App\Models\Queue;
use App\Models\User;
use App\Models\VisitNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * PBI19 - Pencatatan Ringkasan Kunjungan & Tindak Lanjut Pasien oleh Dokter (SPK-48)
 * Mengikuti test case scenario TC-01 sampai TC-17
 * (TC-15 sampai TC-17 adalah test keamanan).
 */
class PBI19CatatanKunjunganTest extends TestCase
{
    use RefreshDatabase;

    protected User $dokter;

    protected User $dokterLain;

    protected User $pasien;

    protected User $pasienLain;

    protected User $admin;

    protected Doctor $doctor;

    protected PatientProfile $profil;

    protected PatientProfile $profilLain;

    protected DoctorSchedule $schedule;

    protected DoctorSchedule $scheduleLain;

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

        $hari = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][today()->dayOfWeekIso - 1];

        // dr. Andi (dokter yang mencatat)
        $this->dokter = $this->buatUser('dr. Andi Pratama', 'dr.andi@bonamu.test', '081234567820', 'dokter');
        $this->doctor = Doctor::create(['user_id' => $this->dokter->id, 'nomor_sip' => 'SIP-UMUM-001']);

        // dr. Sari (dokter lain)
        $this->dokterLain = $this->buatUser('dr. Sari Wulandari', 'dr.sari@bonamu.test', '081234567821', 'dokter');
        $doctorLain = Doctor::create(['user_id' => $this->dokterLain->id, 'nomor_sip' => 'SIP-UMUM-002']);

        $this->schedule = DoctorSchedule::create([
            'doctor_id' => $this->doctor->id,
            'poli_id' => $poli->id,
            'hari' => $hari,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'kuota' => 10,
            'status' => true,
        ]);

        $this->scheduleLain = DoctorSchedule::create([
            'doctor_id' => $doctorLain->id,
            'poli_id' => $poli->id,
            'hari' => $hari,
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '16:00:00',
            'kuota' => 10,
            'status' => true,
        ]);

        // Pasien A (Budi) dan Pasien B (Siti)
        $this->pasien = $this->buatUser('Budi Santoso', 'budi@bonamu.test', '081234567822', 'pasien');
        $this->profil = PatientProfile::create([
            'user_id' => $this->pasien->id,
            'tanggal_lahir' => '2000-01-01',
            'jenis_kelamin' => 'L',
            'alamat' => 'Jl. Telekomunikasi No. 1',
        ]);

        $this->pasienLain = $this->buatUser('Siti Aminah', 'siti@bonamu.test', '081234567823', 'pasien');
        $this->profilLain = PatientProfile::create([
            'user_id' => $this->pasienLain->id,
            'tanggal_lahir' => '2001-02-02',
            'jenis_kelamin' => 'P',
            'alamat' => 'Jl. Telekomunikasi No. 2',
        ]);

        $this->admin = $this->buatUser('Admin Bonamu', 'admin@bonamu.test', '081234567890', 'admin');
    }

    private function buatUser(string $nama, string $email, string $noHp, string $role): User
    {
        return User::forceCreate([
            'name' => $nama,
            'email' => $email,
            'no_hp' => $noHp,
            'role' => $role,
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
    }

    private function buatAntrean(string $status, ?DoctorSchedule $schedule = null, ?PatientProfile $profil = null, int $nomor = 1): Queue
    {
        return Queue::create([
            'patient_profile_id' => ($profil ?? $this->profil)->id,
            'doctor_schedule_id' => ($schedule ?? $this->schedule)->id,
            'tanggal_antrean' => today()->toDateString(),
            'nomor_antrean' => $nomor,
            'status' => $status,
        ]);
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'keluhan_singkat' => 'Demam 3 hari',
            'catatan_anjuran' => 'Minum obat teratur dan istirahat cukup',
            'tanggal_kontrol_ulang' => today()->addDays(7)->toDateString(),
        ], $ubah);
    }

    private function buatCatatan(Queue $queue, array $ubah = []): VisitNote
    {
        return VisitNote::create(array_merge([
            'queue_id' => $queue->id,
            'doctor_id' => $this->doctor->id,
            'keluhan_singkat' => 'Demam 3 hari',
            'catatan_anjuran' => 'Minum obat teratur dan istirahat cukup',
            'tanggal_kontrol_ulang' => today()->addDays(7)->toDateString(),
        ], $ubah));
    }

    /**
     * TC-01 (Normal): Dokter menyimpan catatan kunjungan pada antrean completed.
     */
    public function test_normal_tc01_dokter_simpan_catatan_antrean_completed(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);

        $response = $this->actingAs($this->dokter)
            ->post(route('dokter.antrean.catatan.simpan', $queue), $this->dataValid());

        $response->assertRedirect(route('dokter.antrean.index', ['tanggal' => today()->toDateString()]));
        $response->assertSessionHas('sukses', 'Catatan kunjungan berhasil disimpan.');

        $this->assertDatabaseHas('visit_notes', [
            'queue_id' => $queue->id,
            'doctor_id' => $this->doctor->id,
            'keluhan_singkat' => 'Demam 3 hari',
            'catatan_anjuran' => 'Minum obat teratur dan istirahat cukup',
        ]);

        // Status catatan pada daftar antrean menjadi "Ada"
        $this->actingAs($this->dokter)
            ->get(route('dokter.antrean.index'))
            ->assertOk()
            ->assertSeeInOrder(['Budi Santoso', 'Ada', 'Ubah Catatan']);
    }

    /**
     * TC-02 (Normal): Pasien melihat catatan kunjungan pada detail riwayat antreannya.
     */
    public function test_normal_tc02_pasien_melihat_catatan_di_detail_antrean(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);
        $this->buatCatatan($queue);

        $this->actingAs($this->pasien)
            ->get(route('antrean.show', $queue))
            ->assertOk()
            ->assertSee('Ringkasan Kunjungan Dokter')
            ->assertSee('Demam 3 hari')
            ->assertSee('Minum obat teratur dan istirahat cukup')
            ->assertSee(today()->addDays(7)->locale('id')->translatedFormat('l, j F Y'))
            ->assertSee('dr. Andi Pratama');
    }

    /**
     * TC-03 (Exception): Dokter menyimpan catatan dengan field wajib kosong.
     */
    public function test_exception_tc03_field_wajib_kosong_ditolak(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);

        $this->actingAs($this->dokter)
            ->from(route('dokter.antrean.catatan', $queue))
            ->post(route('dokter.antrean.catatan.simpan', $queue), [
                'keluhan_singkat' => '',
                'catatan_anjuran' => '',
            ])
            ->assertRedirect(route('dokter.antrean.catatan', $queue))
            ->assertSessionHasErrors([
                'keluhan_singkat' => 'Keluhan singkat wajib diisi',
                'catatan_anjuran' => 'Catatan anjuran wajib diisi',
            ]);

        $this->assertDatabaseCount('visit_notes', 0);
    }

    /**
     * TC-04 (Exception): Dokter mengisi catatan pada antrean yang masih waiting.
     */
    public function test_exception_tc04_antrean_waiting_ditolak(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_WAITING);

        $this->actingAs($this->dokter)
            ->post(route('dokter.antrean.catatan.simpan', $queue), $this->dataValid())
            ->assertRedirect(route('dokter.antrean.index', ['tanggal' => today()->toDateString()]))
            ->assertSessionHasErrors([
                'catatan' => 'Catatan hanya dapat dibuat untuk antrean yang sedang atau telah dilayani',
            ]);

        // Form juga tidak bisa dibuka
        $this->actingAs($this->dokter)
            ->get(route('dokter.antrean.catatan', $queue))
            ->assertRedirect()
            ->assertSessionHasErrors('catatan');

        $this->assertDatabaseCount('visit_notes', 0);
    }

    /**
     * TC-05 (Normal): Dokter menyimpan catatan pada antrean berstatus serving.
     */
    public function test_normal_tc05_dokter_simpan_catatan_antrean_serving(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_SERVING);

        $this->actingAs($this->dokter)
            ->post(route('dokter.antrean.catatan.simpan', $queue), $this->dataValid())
            ->assertSessionHas('sukses', 'Catatan kunjungan berhasil disimpan.');

        $this->assertDatabaseHas('visit_notes', ['queue_id' => $queue->id]);
    }

    /**
     * TC-06 (Normal): Dokter tidak mengisi tanggal kontrol ulang.
     */
    public function test_normal_tc06_tanpa_tanggal_kontrol_ulang(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);

        $this->actingAs($this->dokter)
            ->post(route('dokter.antrean.catatan.simpan', $queue), $this->dataValid(['tanggal_kontrol_ulang' => '']))
            ->assertSessionHasNoErrors();

        $this->assertNull(VisitNote::where('queue_id', $queue->id)->first()->tanggal_kontrol_ulang);

        $this->actingAs($this->pasien)
            ->get(route('antrean.show', $queue))
            ->assertSee('Tidak ada jadwal kontrol ulang');
    }

    /**
     * TC-07 (Normal): Dokter mengubah catatan yang sudah pernah disimpan.
     */
    public function test_normal_tc07_ubah_catatan_tetap_satu_baris(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);
        $this->buatCatatan($queue);

        // Form tampil terisi data lama
        $this->actingAs($this->dokter)
            ->get(route('dokter.antrean.catatan', $queue))
            ->assertOk()
            ->assertSee('Ubah Catatan Kunjungan')
            ->assertSee('Minum obat teratur dan istirahat cukup');

        $this->actingAs($this->dokter)
            ->post(route('dokter.antrean.catatan.simpan', $queue), $this->dataValid(['catatan_anjuran' => 'Kurangi makanan pedas']))
            ->assertSessionHas('sukses');

        $this->assertDatabaseCount('visit_notes', 1);
        $this->assertDatabaseHas('visit_notes', [
            'queue_id' => $queue->id,
            'catatan_anjuran' => 'Kurangi makanan pedas',
        ]);
    }

    /**
     * TC-08 (Exception): Keluhan atau anjuran melebihi batas maksimal.
     */
    public function test_exception_tc08_melebihi_batas_maksimal(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);

        $this->actingAs($this->dokter)
            ->post(route('dokter.antrean.catatan.simpan', $queue), $this->dataValid([
                'keluhan_singkat' => Str::repeat('a', 256),
                'catatan_anjuran' => Str::repeat('b', 1001),
            ]))
            ->assertSessionHasErrors([
                'keluhan_singkat' => 'Keluhan singkat maksimal 255 karakter',
                'catatan_anjuran' => 'Catatan anjuran maksimal 1000 karakter',
            ]);

        $this->assertDatabaseCount('visit_notes', 0);
    }

    /**
     * TC-09 (Exception): Tanggal kontrol ulang sudah lewat.
     */
    public function test_exception_tc09_tanggal_kontrol_sudah_lewat(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);

        $this->actingAs($this->dokter)
            ->post(route('dokter.antrean.catatan.simpan', $queue), $this->dataValid([
                'tanggal_kontrol_ulang' => today()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors(['tanggal_kontrol_ulang' => 'Tanggal kontrol ulang tidak valid']);

        $this->assertDatabaseCount('visit_notes', 0);
    }

    /**
     * TC-10 (Exception): Dokter mengisi catatan antrean yang bukan dari jadwalnya.
     */
    public function test_exception_tc10_dokter_lain_ditolak_403(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);

        $this->actingAs($this->dokterLain)
            ->get(route('dokter.antrean.catatan', $queue))
            ->assertForbidden();

        $this->actingAs($this->dokterLain)
            ->post(route('dokter.antrean.catatan.simpan', $queue), $this->dataValid())
            ->assertForbidden();

        $this->assertDatabaseCount('visit_notes', 0);

        // Antrean dr. Andi juga tidak muncul di daftar dr. Sari
        $this->actingAs($this->dokterLain)
            ->get(route('dokter.antrean.index'))
            ->assertOk()
            ->assertDontSee('Budi Santoso');
    }

    /**
     * TC-11 (Exception): Pengguna bukan dokter mengakses halaman catatan.
     */
    public function test_exception_tc11_bukan_dokter_ditolak_403(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);

        foreach ([$this->pasien, $this->admin] as $user) {
            $this->actingAs($user)->get(route('dokter.antrean.index'))->assertForbidden();
            $this->actingAs($user)->get(route('dokter.antrean.catatan', $queue))->assertForbidden();
            $this->actingAs($user)
                ->post(route('dokter.antrean.catatan.simpan', $queue), $this->dataValid())
                ->assertForbidden();
        }

        $this->assertDatabaseCount('visit_notes', 0);
    }

    /**
     * TC-12 (Exception): Pasien membuka detail antrean milik pasien lain.
     */
    public function test_exception_tc12_pasien_buka_antrean_pasien_lain_403(): void
    {
        $queueLain = $this->buatAntrean(Queue::STATUS_COMPLETED, $this->schedule, $this->profilLain, 2);
        $this->buatCatatan($queueLain, ['keluhan_singkat' => 'Sakit kepala rahasia']);

        $this->actingAs($this->pasien)
            ->get(route('antrean.show', $queueLain))
            ->assertForbidden()
            ->assertDontSee('Sakit kepala rahasia');
    }

    /**
     * TC-13 (Exception): Pengguna yang belum login mengakses halaman Pasien Hari Ini.
     */
    public function test_exception_tc13_belum_login_redirect_login(): void
    {
        $this->get(route('dokter.antrean.index'))->assertRedirect(route('login'));
    }

    /**
     * TC-14 (Normal): Pasien membuka detail antrean yang belum memiliki catatan.
     */
    public function test_normal_tc14_antrean_belum_ada_catatan(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);

        $this->actingAs($this->pasien)
            ->get(route('antrean.show', $queue))
            ->assertOk()
            ->assertSee('Belum ada catatan dari dokter');
    }

    /**
     * TC-15 (Exception, keamanan): Script berbahaya di catatan tidak dijalankan di halaman pasien (XSS).
     */
    public function test_exception_tc15_script_di_catatan_tidak_dijalankan(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);

        $this->actingAs($this->dokter)
            ->post(route('dokter.antrean.catatan.simpan', $queue), $this->dataValid([
                'catatan_anjuran' => '<script>alert("xss")</script>',
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->pasien)
            ->get(route('antrean.show', $queue))
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    /**
     * TC-16 (Exception, keamanan): doctor_id dan queue_id kiriman form diabaikan (mass assignment).
     */
    public function test_exception_tc16_doctor_id_dan_queue_id_dari_form_diabaikan(): void
    {
        $queue = $this->buatAntrean(Queue::STATUS_COMPLETED);
        $queueLain = $this->buatAntrean(Queue::STATUS_COMPLETED, $this->scheduleLain, $this->profilLain, 2);
        $doctorLain = Doctor::where('user_id', $this->dokterLain->id)->first();

        $this->actingAs($this->dokter)
            ->post(route('dokter.antrean.catatan.simpan', $queue), $this->dataValid([
                'doctor_id' => $doctorLain->id,
                'queue_id' => $queueLain->id,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('visit_notes', 1);
        $this->assertDatabaseHas('visit_notes', [
            'queue_id' => $queue->id,
            'doctor_id' => $this->doctor->id,
        ]);
        $this->assertDatabaseMissing('visit_notes', ['queue_id' => $queueLain->id]);
    }

    /**
     * TC-17 (Exception, keamanan): Parameter tanggal berisi input berbahaya ditolak tanpa error server.
     */
    public function test_exception_tc17_parameter_tanggal_berbahaya_ditolak(): void
    {
        $this->actingAs($this->dokter)
            ->get(route('dokter.antrean.index', ['tanggal' => "2026-01-01' OR '1'='1"]))
            ->assertRedirect()
            ->assertSessionHasErrors(['tanggal' => 'Format tanggal tidak valid']);
    }
}
