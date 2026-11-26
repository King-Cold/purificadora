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
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'orders_status_created_at_idx');
            $table->index(['customer_id', 'status'], 'orders_customer_status_idx');
            $table->index(['delivery_route_id', 'status'], 'orders_route_status_idx');
        });

        Schema::table('order_charges', function (Blueprint $table) {
            $table->index(['customer_id', 'status', 'created_at'], 'order_charges_cust_status_created_idx');
        });

        Schema::table('bottle_custody_movements', function (Blueprint $table) {
            $table->index(['bottle_type', 'status', 'created_at'], 'bcm_type_status_created_idx');
            $table->index(['bottle_type', 'movement_type', 'status'], 'bcm_type_mov_status_idx');
        });

        Schema::table('delivery_routes', function (Blueprint $table) {
            $table->index(['driver_user_id', 'status'], 'delivery_routes_driver_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delivery_routes', function (Blueprint $table) {
            $table->dropIndex('delivery_routes_driver_status_idx');
        });

        Schema::table('bottle_custody_movements', function (Blueprint $table) {
            $table->dropIndex('bcm_type_status_created_idx');
            $table->dropIndex('bcm_type_mov_status_idx');
        });

        Schema::table('order_charges', function (Blueprint $table) {
            $table->dropIndex('order_charges_cust_status_created_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_status_created_at_idx');
            $table->dropIndex('orders_customer_status_idx');
            $table->dropIndex('orders_route_status_idx');
        });
    }
};
