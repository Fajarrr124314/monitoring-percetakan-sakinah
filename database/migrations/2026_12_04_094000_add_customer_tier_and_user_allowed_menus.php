<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->foreignId('price_tier_id')->nullable()->after('phone')->constrained('price_tiers')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->json('allowed_menus')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('price_tier_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('allowed_menus');
        });
    }
};
