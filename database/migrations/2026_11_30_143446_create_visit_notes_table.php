<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI19 (SPK-48): Catatan ringkasan kunjungan dan tindak lanjut dari dokter.
 * Satu antrean hanya punya satu catatan (queue_id UNIQUE).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_id')
                ->unique()
                ->constrained('queues')
                ->cascadeOnDelete();
            $table->foreignId('doctor_id')
                ->constrained('doctors')
                ->cascadeOnDelete();
            $table->string('keluhan_singkat', 255);
            $table->text('catatan_anjuran');
            $table->date('tanggal_kontrol_ulang')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_notes');
    }
};