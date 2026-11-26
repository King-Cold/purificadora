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
        Schema::table('bottle_custody_movements', function (Blueprint $table) {
            $table->foreignId('driver_user_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bottle_custody_movements', function (Blueprint $table) {
            $table->dropForeign(['driver_user_id']);
            $table->dropColumn('driver_user_id');
        });
    }
};
