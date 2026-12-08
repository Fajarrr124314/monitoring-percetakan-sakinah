<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->index(); // in | out
            $table->string('category', 40)->index();
            $table->unsignedBigInteger('amount');
            $table->date('trx_date')->index();
            $table->string('description', 255)->nullable();
            $table->string('source', 20)->default('manual'); // manual | kasbon | gaji
            $table->string('actor_name', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('position', 80)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('pay_type', 20)->default('bulanan'); // bulanan | mingguan | harian
            $table->unsignedBigInteger('base_rate')->default(0); // nominal per bulan / minggu / hari
            $table->unsignedBigInteger('allowance_rate')->default(0); // tunjangan per bulan / minggu / hari
            $table->boolean('is_active')->default(true);
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('employee_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('cash_transaction_id')->nullable()->constrained('cash_transactions')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->date('advance_date')->index();
            $table->string('note', 255)->nullable();
            $table->string('actor_name', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('cash_transaction_id')->nullable()->constrained('cash_transactions')->nullOnDelete();
            $table->string('pay_type', 20);
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('units', 8, 2)->default(1); // jumlah bulan / minggu / hari kerja
            $table->unsignedBigInteger('base_amount')->default(0);
            $table->unsignedBigInteger('allowance_amount')->default(0);
            $table->unsignedBigInteger('bonus_amount')->default(0); // lembur / bonus
            $table->unsignedBigInteger('other_deduction')->default(0);
            $table->unsignedBigInteger('advance_deduction')->default(0); // potong kasbon
            $table->unsignedBigInteger('gross_amount')->default(0);
            $table->unsignedBigInteger('net_amount')->default(0);
            $table->date('paid_at')->index();
            $table->string('note', 255)->nullable();
            $table->string('actor_name', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('employee_advances');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('cash_transactions');
    }
};
