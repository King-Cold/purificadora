<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plant_logbook_items', function (Blueprint $table) {
            $table->id();
            $table->string('logbook_type', 32)->index(); // maintenance | cleaning
            $table->string('name', 160);
            $table->string('frequency_type', 32)->default('daily');
            $table->unsignedSmallInteger('frequency_days')->default(1);
            $table->string('frequency_label', 32)->default('DIARIO');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('plant_logbook_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('plant_logbook_items')->cascadeOnDelete();
            $table->date('log_date')->index();
            $table->time('performed_at')->nullable();
            $table->boolean('is_completed')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['item_id', 'log_date']);
        });

        Schema::create('plant_chlorination_logs', function (Blueprint $table) {
            $table->id();
            $table->date('log_date')->index();
            $table->time('log_time');
            $table->unsignedInteger('initial_liters');
            $table->unsignedInteger('final_liters');
            $table->decimal('hypochlorite_ml', 8, 2);
            $table->decimal('chlorine_ppm', 5, 2);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['log_date', 'log_time']);
        });

        Schema::create('plant_logbook_month_meta', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('logbook_type', 32); // maintenance | cleaning | chlorination
            $table->string('performer_name', 150)->nullable();
            $table->string('supervisor_name', 150)->nullable();
            $table->text('general_notes')->nullable();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['year', 'month', 'logbook_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plant_logbook_month_meta');
        Schema::dropIfExists('plant_chlorination_logs');
        Schema::dropIfExists('plant_logbook_entries');
        Schema::dropIfExists('plant_logbook_items');
    }
};
