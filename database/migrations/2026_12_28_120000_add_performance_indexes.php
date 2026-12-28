<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index('due_at', 'orders_due_at_idx');
            $table->index(['status', 'order_date'], 'orders_status_date_idx');
            $table->index('total', 'orders_total_idx');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->index('name', 'customers_name_idx');
            $table->index('phone', 'customers_phone_idx');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->index('product_name', 'order_items_product_name_idx');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_due_at_idx');
            $table->dropIndex('orders_status_date_idx');
            $table->dropIndex('orders_total_idx');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_name_idx');
            $table->dropIndex('customers_phone_idx');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('order_items_product_name_idx');
        });
    }
};
