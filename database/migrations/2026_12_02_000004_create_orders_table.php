<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 32)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('title', 180)->default('');
            $table->dateTime('order_date');
            $table->dateTime('due_at')->nullable();
            $table->string('status', 20)->default('order'); // order | desain | produksi | finishing | selesai | batal
            $table->string('status_note', 255)->default('Order - Order Masuk');
            $table->string('creator_name', 100)->default('Designer');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount')->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->unsignedBigInteger('tax')->default(0);
            $table->unsignedBigInteger('other_cost')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('total_hpp')->default(0);
            $table->unsignedBigInteger('down_payment')->default(0);
            $table->unsignedBigInteger('cash_paid')->default(0);
            $table->unsignedBigInteger('noncash_paid')->default(0);
            $table->string('payment_ref', 120)->default('');
            $table->dateTime('issued_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('order_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
