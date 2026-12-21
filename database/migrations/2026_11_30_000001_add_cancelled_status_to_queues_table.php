<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan status 'cancelled' pada tabel queues agar selaras dengan rekapitulasi & reschedule Sprint 2.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE queues MODIFY COLUMN status ENUM('waiting', 'called', 'serving', 'completed', 'skipped', 'cancelled') NOT NULL DEFAULT 'waiting'");

            return;
        }

        Schema::table('queues', function (Blueprint $table) {
            $table->string('status', 30)->default('waiting')->change();
        });
    }

    /**
     * Kembalikan perubahan kolom status bila rollback dijalankan.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('queues')->where('status', 'cancelled')->delete();
            DB::statement("ALTER TABLE queues MODIFY COLUMN status ENUM('waiting', 'called', 'serving', 'completed', 'skipped') NOT NULL DEFAULT 'waiting'");

            return;
        }

        Schema::table('queues', function (Blueprint $table) {
            $table->enum('status', ['waiting', 'called', 'serving', 'completed', 'skipped'])->default('waiting')->change();
        });
    }
};
