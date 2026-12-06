<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'refund_previous_status')) {
                $table->string('refund_previous_status', 30)->nullable()->after('refund_processed_at');
            }

            if (! Schema::hasColumn('orders', 'refund_previous_remaining_classes')) {
                $table->integer('refund_previous_remaining_classes')->nullable()->after('refund_previous_status');
            }

            if (! Schema::hasColumn('orders', 'refund_previous_remaining_quota')) {
                $table->integer('refund_previous_remaining_quota')->nullable()->after('refund_previous_remaining_classes');
            }

            if (! Schema::hasColumn('orders', 'refund_cancelled_schedule_ids')) {
                $table->json('refund_cancelled_schedule_ids')->nullable()->after('refund_previous_remaining_quota');
            }

            if (! Schema::hasColumn('orders', 'refund_expense_id')) {
                $table->unsignedBigInteger('refund_expense_id')->nullable()->after('refund_cancelled_schedule_ids');
            }

            if (! Schema::hasColumn('orders', 'refund_reverted_at')) {
                $table->timestamp('refund_reverted_at')->nullable()->after('refund_expense_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach ([
                'refund_reverted_at',
                'refund_expense_id',
                'refund_cancelled_schedule_ids',
                'refund_previous_remaining_quota',
                'refund_previous_remaining_classes',
                'refund_previous_status',
            ] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
