<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->unsignedInteger('position')->default(1);
            $table->string('product_code', 60);
            $table->string('product_name');
            $table->string('description', 180)->default('');
            $table->string('notes', 200)->default('');
            $table->string('pricing_unit', 10)->default('m2');
            $table->string('unit_label', 20)->default('PCS');
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('width_cm', 10, 2)->default(100);
            $table->decimal('height_cm', 10, 2)->default(100);
            $table->string('dimension_unit', 5)->default('cm'); // cm | m | mm
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedBigInteger('unit_hpp')->default(0);
            $table->unsignedBigInteger('design_fee')->default(0);
            $table->unsignedBigInteger('other_fee')->default(0);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('hpp_total')->default(0);
            $table->timestamps();

            $table->index(['order_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
