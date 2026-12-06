<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_refund_events')) {
            return;
        }

        Schema::create('order_refund_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('action', 40);
            $table->unsignedBigInteger('amount')->nullable();
            $table->text('notes')->nullable();
            $table->string('actor', 100)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_refund_events');
    }
};
