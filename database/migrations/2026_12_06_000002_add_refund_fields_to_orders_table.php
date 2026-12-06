<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'refund_status')) {
                $table->string('refund_status', 20)->nullable()->after('status');
            }
            if (!Schema::hasColumn('orders', 'refund_amount')) {
                $table->integer('refund_amount')->nullable()->after('refund_status');
            }
            if (!Schema::hasColumn('orders', 'refund_suggested_amount')) {
                $table->integer('refund_suggested_amount')->nullable()->after('refund_amount');
            }
            if (!Schema::hasColumn('orders', 'refund_reason')) {
                $table->text('refund_reason')->nullable()->after('refund_suggested_amount');
            }
            if (!Schema::hasColumn('orders', 'refund_method')) {
                $table->string('refund_method', 30)->nullable()->after('refund_reason');
            }
            if (!Schema::hasColumn('orders', 'refund_bank')) {
                $table->string('refund_bank', 100)->nullable()->after('refund_method');
            }
            if (!Schema::hasColumn('orders', 'refund_account_name')) {
                $table->string('refund_account_name', 150)->nullable()->after('refund_bank');
            }
            if (!Schema::hasColumn('orders', 'refund_account_number')) {
                $table->string('refund_account_number', 50)->nullable()->after('refund_account_name');
            }
            if (!Schema::hasColumn('orders', 'refund_notes')) {
                $table->text('refund_notes')->nullable()->after('refund_account_number');
            }
            if (!Schema::hasColumn('orders', 'refund_reference')) {
                $table->string('refund_reference', 150)->nullable()->after('refund_notes');
            }
            if (!Schema::hasColumn('orders', 'refund_proof')) {
                $table->string('refund_proof', 255)->nullable()->after('refund_reference');
            }
            if (!Schema::hasColumn('orders', 'refund_requested_by')) {
                $table->string('refund_requested_by', 100)->nullable()->after('refund_proof');
            }
            if (!Schema::hasColumn('orders', 'refund_requested_at')) {
                $table->timestamp('refund_requested_at')->nullable()->after('refund_requested_by');
            }
            if (!Schema::hasColumn('orders', 'refund_approved_by')) {
                $table->string('refund_approved_by', 100)->nullable()->after('refund_requested_at');
            }
            if (!Schema::hasColumn('orders', 'refund_approved_at')) {
                $table->timestamp('refund_approved_at')->nullable()->after('refund_approved_by');
            }
            if (!Schema::hasColumn('orders', 'refund_processed_by')) {
                $table->string('refund_processed_by', 100)->nullable()->after('refund_approved_at');
            }
            if (!Schema::hasColumn('orders', 'refund_processed_at')) {
                $table->timestamp('refund_processed_at')->nullable()->after('refund_processed_by');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (!$this->indexExists('orders', 'orders_refund_status_index')) {
                $table->index('refund_status', 'orders_refund_status_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach ([
                'refund_status', 'refund_amount', 'refund_suggested_amount', 'refund_reason',
                'refund_method', 'refund_bank', 'refund_account_name', 'refund_account_number',
                'refund_notes', 'refund_reference', 'refund_proof', 'refund_requested_by',
                'refund_requested_at', 'refund_approved_by', 'refund_approved_at',
                'refund_processed_by', 'refund_processed_at',
            ] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        try {
            return collect(Schema::getConnection()->getDoctrineSchemaManager()->listTableIndexes($table))
                ->has($index);
        } catch (\Throwable $e) {
            return false;
        }
    }
};
