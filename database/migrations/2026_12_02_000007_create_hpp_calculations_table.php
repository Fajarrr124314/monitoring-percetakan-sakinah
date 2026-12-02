<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hpp_calculations', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->string('mode', 20)->default('area'); // 'area' (m2) | 'sheet' (lembaran A3+/offset)
            $table->json('inputs_json');
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedBigInteger('total_hpp')->default(0);
            $table->unsignedBigInteger('hpp_per_unit')->default(0);
            $table->decimal('margin_percent', 6, 2)->default(30);
            $table->unsignedBigInteger('recommended_price_total')->default(0);
            $table->unsignedBigInteger('recommended_price_unit')->default(0);
            $table->bigInteger('estimated_profit')->default(0);
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hpp_calculations');
    }
};
