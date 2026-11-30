<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI14 Input Antrean Manual (pasien walk-in) - SPK-42.
 *
 * USULAN MIGRATION untuk disetujui Galih (AGENTS.md aturan 8):
 * tabel queues belum bisa menyimpan pasien walk-in tanpa akun.
 * Kolom mengikuti tabel `antreans` di standar 03-skema-database.md
 * (tipe, nama_pasien_manual, dibuat_oleh).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('queues', function (Blueprint $table) {
            // Walk-in tanpa akun tidak punya profil pasien
            $table->foreignId('patient_profile_id')->nullable()->change();

            // ONLINE (PBI09) atau MANUAL (walk-in, PBI14)
            $table->string('tipe', 10)->default('ONLINE')->after('doctor_schedule_id');

            // Diisi untuk tipe MANUAL
            $table->string('nama_pasien_manual', 100)->nullable()->after('tipe');

            // Admin yang menginput walk-in
            $table->foreignId('dibuat_oleh')->nullable()->after('nama_pasien_manual')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('queues', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dibuat_oleh');
            $table->dropColumn(['tipe', 'nama_pasien_manual']);
        });
    }
};
