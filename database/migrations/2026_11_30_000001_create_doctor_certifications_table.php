<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PBI18 – Pengelolaan & Verifikasi Sertifikasi Praktik Dokter (STR/SIP).
     *
     * Catatan: penambahan tabel ini perlu disepakati dengan pemilik migration
     * (Galih) sesuai aturan AGENTS.md butir 8.
     */
    public function up(): void
    {
        Schema::create('doctor_certifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('doctor_id')
                ->constrained('doctors')
                ->cascadeOnDelete();

            // STR atau SIP
            $table->string('jenis', 10);
            $table->string('nomor', 100);
            $table->date('tanggal_berlaku');

            // Berkas disimpan di storage/app/public/sertifikasi-dokter
            $table->string('file_path');

            // pending | verified | rejected
            $table->string('status', 20)->default('pending');
            $table->text('catatan_admin')->nullable();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('verified_at')->nullable();

            $table->timestamps();

            $table->index(['doctor_id', 'status']);
            $table->index('nomor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_certifications');
    }
};
