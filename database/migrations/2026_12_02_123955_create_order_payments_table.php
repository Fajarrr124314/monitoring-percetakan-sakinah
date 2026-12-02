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
        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedBigInteger('amount')->default(0);
            $table->string('method', 20)->default('tunai'); // dp | tunai | non_tunai
            $table->string('reference', 120)->default('');
            $table->unsignedBigInteger('cash_received')->default(0);
            $table->unsignedBigInteger('change_amount')->default(0);
            $table->string('note', 255)->default('');
            $table->string('actor_name', 100)->default('Kasir');
            $table->dateTime('paid_at');
            $table->timestamps();

            $table->index('paid_at');
            $table->index(['order_id', 'paid_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_payments');
    }
};
