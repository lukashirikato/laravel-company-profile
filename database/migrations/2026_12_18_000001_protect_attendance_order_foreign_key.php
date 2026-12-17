<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

/**
 * Tambahan proteksi: attendances.order_id tidak punya FK di DB live (drift).
 * Ditambahkan ON DELETE RESTRICT agar kehadiran member tidak menjadi orphan
 * saat order dihapus. Dilewati bila ada orphan (data tak rapi) — jangan sampai
 * migrasi gagal karena data lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $has = DB::selectOne(
            "SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendances'
                AND COLUMN_NAME = 'order_id' AND REFERENCED_TABLE_NAME = 'orders'"
        );

        if ($has) {
            return;
        }

        if (! Schema::hasColumn('attendances', 'order_id')) {
            return;
        }

        $orphan = DB::selectOne(
            "SELECT COUNT(*) AS total FROM attendances a
              LEFT JOIN orders o ON o.id = a.order_id
             WHERE a.order_id IS NOT NULL AND o.id IS NULL"
        );

        if ((int) ($orphan->total ?? 0) > 0) {
            Log::warning('FK attendances.order_id dilewati: ada orphan lama sebanyak '.$orphan->total);
            return;
        }

        try {
            Schema::table('attendances', function (Blueprint $table) {
                $table->foreign('order_id')->references('id')->on('orders')->onDelete('restrict');
            });
            Log::info('FK protection OK: attendances.order_id -> orders RESTRICT.');
        } catch (\Throwable $e) {
            Log::warning('FK attendances.order_id gagal: '.$e->getMessage());
        }
    }

    public function down(): void
    {
        // One-way, sengaja.
    }
};