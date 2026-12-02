<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name');
            $table->string('category', 100)->default('Banner & Outdoor');
            $table->string('pricing_unit', 10)->default('m2'); // 'm2' atau 'pcs'
            $table->string('unit_label', 20)->default('PCS');
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedBigInteger('cost_price')->default(0); // HPP dasar per unit
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
