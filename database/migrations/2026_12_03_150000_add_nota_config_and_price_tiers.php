<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->json('nota_config')->nullable()->after('logo_path');
        });

        Schema::create('price_tiers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 80)->unique();
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('product_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('price_tier_id')->constrained('price_tiers')->cascadeOnDelete();
            $table->unsignedBigInteger('price')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'price_tier_id']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('price_tier_id')->nullable()->after('customer_phone')->constrained('price_tiers')->nullOnDelete();
            $table->string('price_tier_name', 80)->nullable()->after('price_tier_id');
        });

        $now = now();
        $endUserId = DB::table('price_tiers')->insertGetId([
            'name' => 'End User',
            'slug' => 'end_user',
            'is_default' => true,
            'sort_order' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('price_tiers')->insert([
            'name' => 'Reseller',
            'slug' => 'reseller',
            'is_default' => false,
            'sort_order' => 2,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Backfill harga End User dari products.price yang sudah ada
        $products = DB::table('products')->select(['id', 'price'])->get();
        foreach ($products as $prod) {
            DB::table('product_prices')->insert([
                'product_id' => $prod->id,
                'price_tier_id' => $endUserId,
                'price' => (int) $prod->price,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('price_tier_id');
            $table->dropColumn('price_tier_name');
        });

        Schema::dropIfExists('product_prices');
        Schema::dropIfExists('price_tiers');

        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn('nota_config');
        });
    }
};
