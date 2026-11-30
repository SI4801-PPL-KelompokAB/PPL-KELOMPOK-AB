<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\PatientProfile;
use App\Models\Queue;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Data uji PBI19 (SPK-48): antrean hari ini pada jadwal dr. Andi.
 * Jalankan SETELAH KonsultasiSeeder:
 *   php artisan db:seed --class=CatatanKunjunganSeeder
 *
 * Hasil (tanggal hari ini, jadwal dr. Andi):
 * - 001 Budi Santoso  : completed  -> bisa diisi catatan
 * - 002 Siti Aminah   : serving    -> bisa diisi catatan
 * - 003 Rudi Hartono  : waiting    -> tombol nonaktif
 * - 004 Dewi Lestari  : skipped    -> tombol nonaktif
 * Login dokter: 081200000001 / password, login pasien Budi: 081299999999 / password
 */
class CatatanKunjunganSeeder extends Seeder
{
    public function run(): void
    {
        $doctor = Doctor::whereHas('user', fn ($q) => $q->where('email', 'dokter.andi@test.com'))->first();

        if (! $doctor) {
            $this->command?->error('dr. Andi belum ada. Jalankan dulu: php artisan db:seed --class=KonsultasiSeeder');

            return;
        }

        $hari = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][today()->dayOfWeekIso - 1];

        $schedule = DoctorSchedule::where('doctor_id', $doctor->id)
            ->where('hari', $hari)
            ->where('status', true)
            ->first();

        if (! $schedule) {
            $this->command?->error("dr. Andi tidak punya jadwal aktif hari {$hari}.");

            return;
        }

        // [nomor, email, nama, no_hp, status]
        $daftar = [
            [1, 'pasien@test.com', 'Budi Santoso', '081299999999', Queue::STATUS_COMPLETED],
            [2, 'pasien.siti@test.com', 'Siti Aminah', '081299999991', Queue::STATUS_SERVING],
            [3, 'pasien.rudi@test.com', 'Rudi Hartono', '081299999992', Queue::STATUS_WAITING],
            [4, 'pasien.dewi@test.com', 'Dewi Lestari', '081299999993', Queue::STATUS_SKIPPED],
        ];

        Model::unguarded(function () use ($daftar, $schedule) {
            foreach ($daftar as [$nomor, $email, $nama, $noHp, $status]) {
                $user = User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $nama,
                        'no_hp' => $noHp,
                        'password' => bcrypt('password'),
                        'role' => 'pasien',
                        'is_active' => true,
                    ]
                );

                $profil = PatientProfile::firstOrCreate(
                    ['user_id' => $user->id],
                    ['tanggal_lahir' => '2000-01-01', 'jenis_kelamin' => 'L', 'alamat' => 'Bandung']
                );

                // Cari pakai whereDate supaya seeder aman dijalankan ulang
                $queue = Queue::where('doctor_schedule_id', $schedule->id)
                    ->whereDate('tanggal_antrean', today())
                    ->where('nomor_antrean', $nomor)
                    ->first();

                $data = ['patient_profile_id' => $profil->id, 'status' => $status];

                if ($queue) {
                    $queue->update($data);
                } else {
                    Queue::create($data + [
                        'doctor_schedule_id' => $schedule->id,
                        'tanggal_antrean' => today()->toDateString(),
                        'nomor_antrean' => $nomor,
                    ]);
                }
            }
        });

        $this->command?->info('Antrean uji PBI19 hari ini untuk dr. Andi berhasil dibuat.');
    }
}