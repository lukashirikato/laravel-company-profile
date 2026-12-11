<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('customer_schedules', 'reminder_24h_sent_at')) {
                $table->timestamp('reminder_24h_sent_at')->nullable()->after('cancellation_reason');
            }

            if (! Schema::hasColumn('customer_schedules', 'reminder_2h_sent_at')) {
                $table->timestamp('reminder_2h_sent_at')->nullable()->after('reminder_24h_sent_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_schedules', function (Blueprint $table) {
            if (Schema::hasColumn('customer_schedules', 'reminder_2h_sent_at')) {
                $table->dropColumn('reminder_2h_sent_at');
            }

            if (Schema::hasColumn('customer_schedules', 'reminder_24h_sent_at')) {
                $table->dropColumn('reminder_24h_sent_at');
            }
        });
    }
};
