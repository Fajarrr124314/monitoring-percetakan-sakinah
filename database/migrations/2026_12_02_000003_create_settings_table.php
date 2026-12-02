<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('business_name')->default('Percetakan Sakinah');
            $table->string('address', 300)->default('Jl. Arif Rahman Hakim Niaga, Nagasari Karawang Barat, Karawang');
            $table->string('phone', 60)->default('0895626621300');
            $table->string('email', 120)->default('percetakansakinah@gmail.com');
            $table->string('tagline', 180)->default('Smart Shoping for Smart Buyer');
            $table->string('footer_note', 350)->default('Barang yang sudah dibeli tidak dapat dikembalikan tanpa ada perjanjian sebelumnya');
            $table->string('thanks_note', 350)->default('Terima Kasih Banyak Atas Kepercayaannya, Bca.1091937731 a/n.saeful anwar');
            $table->string('order_prefix', 10)->default('SO');
            $table->decimal('default_tax_percent', 5, 2)->default(0);
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
