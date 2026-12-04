<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('offline_sync_operations', function (Blueprint $table) {
            $table->id();
            $table->string('operation_uuid', 64)->unique();
            $table->foreignId('driver_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('action_type', 40);
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('completed');
            $table->string('result_message', 500)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['driver_user_id', 'processed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offline_sync_operations');
    }
};
