<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Proteksi riwayat finansial dari penghapusan berantai (cascade).
 *
 * Sebelumnya:
 *  - orders.package_id  → ON DELETE CASCADE  → hapus paket = semua order hilang
 *  - orders.customer_id → ON DELETE CASCADE  → hapus customer = semua order hilang
 *  - attendances.order_id → ON DELETE CASCADE → hapus order = kehadiran hilang
 *  - customer_schedules.order_id → tanpa FK → orphan
 *
 * Setelah migrasi ini: ON DELETE RESTRICT + FK customer_schedules.order_id.
 * Penghapusan induk yang masih punya riwayat akan ditolak DB, bukan menghanguskan data.
 *
 * CATATAN: MySQL tidak bisa mengubah FK constraint in-place, jadi nama constraint
 * dicari dulu via information_schema lalu di-drop & dibuat ulang. Aman bila nama
 * constraint hasil ALTER manual berbeda dari nama bawaan Laravel.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            Log::info('FK protection migration skipped: driver bukan MySQL.');
            return;
        }

        // [tabel, kolom, tabel referensi, onDelete]
        $protections = [
            ['orders', 'package_id', 'packages', 'restrict'],
            ['orders', 'customer_id', 'customers', 'restrict'],
            ['attendances', 'order_id', 'orders', 'restrict'],
        ];

        foreach ($protections as [$table, $column, $refTable, $action]) {
            $this->protectConstraint($table, $column, $refTable, $action);
        }

        // customer_schedules.order_id — tambahkan FK (cegah orphan bila belum ada).
        $this->addOrderIdConstraint();
    }

    public function down(): void
    {
        // Sifat migrasi one-way: mengembalikan cascade berisiko menghanguskan data.
        // Sengaja tidak menyediakan rollback otomatis.
    }

    private function protectConstraint(string $table, string $column, string $refTable, string $action): void
    {
        try {
            $constraintName = $this->findFkConstraint($table, $column, $refTable);

            if (! $constraintName) {
                Log::warning("FK protection: constraint {$table}.{$column} -> {$refTable} tidak ditemukan, dilewati.");
                return;
            }

            Schema::table($table, function (Blueprint $table) use ($constraintName) {
                $table->dropForeign($constraintName);
            });

            Schema::table($table, function (Blueprint $table) use ($column, $refTable, $action) {
                $table->foreign($column)->references('id')->on($refTable)->onDelete($action);
            });

            Log::info("FK protection OK: {$table}.{$column} -> {$refTable} ON DELETE {$action}.");
        } catch (\Throwable $e) {
            Log::warning("FK protection gagal untuk {$table}.{$column}: ".$e->getMessage());
        }
    }

    private function addOrderIdConstraint(): void
    {
        try {
            if ($this->findFkConstraint('customer_schedules', 'order_id', 'orders')) {
                Log::info('FK customer_schedules.order_id sudah ada, dilewati.');
                return;
            }

            Schema::table('customer_schedules', function (Blueprint $table) {
                $table->foreign('order_id')->references('id')->on('orders')->onDelete('restrict');
                $table->index('order_id', 'customer_schedules_order_id_index');
            });

            Log::info('FK protection OK: customer_schedules.order_id -> orders RESTRICT + index.');
        } catch (\Throwable $e) {
            Log::warning('FK customer_schedules.order_id gagal: '.$e->getMessage());
        }
    }

    private function findFkConstraint(string $table, string $column, string $refTable): ?string
    {
        $row = DB::selectOne(
            'SELECT CONSTRAINT_NAME
               FROM information_schema.KEY_COLUMN_USAGE
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
                AND COLUMN_NAME = ?
                AND REFERENCED_TABLE_NAME = ?
                AND REFERENCED_COLUMN_NAME = ?
              LIMIT 1',
            [$table, $column, $refTable, 'id']
        );

        return $row?->CONSTRAINT_NAME ?? null;
    }
};
