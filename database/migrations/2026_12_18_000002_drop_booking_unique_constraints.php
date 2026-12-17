<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus constraint UNIQUE (customer_id, schedule_id) pada customer_schedules.
 *
 * Masalah: baris booking berstatus 'cancelled' tetap menahan slot, sehingga member
 * tidak bisa booking ulang kelas yang sama setelah dibatalkan → insert gagal
 * (unique violation) dan tampil sebagai error generik "Gagal melakukan booking".
 *
 * Pengaman double-booking sudah ada di aplikasi:
 *  - cek 'confirmed' di MemberBookingController (pre-check + di dalam transaction)
 *  - Schedule::lockForUpdate() saat proses booking (serialisasi per kelas)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (['customer_schedules_customer_id_schedule_id_unique', 'unique_customer_schedule'] as $index) {
            $exists = DB::selectOne(
                'SELECT 1 FROM information_schema.STATISTICS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
                    AND INDEX_NAME = ? LIMIT 1',
                ['customer_schedules', $index]
            );

            if (! $exists) {
                continue;
            }

            Schema::table('customer_schedules', function (Illuminate\Database\Schema\Blueprint $table) use ($index) {
                $table->dropUnique($index);
            });
        }
    }

    public function down(): void
    {
        // One-way: constraint membuat rebook-after-cancel rusak. Sengaja tanpa rollback.
    }
};
