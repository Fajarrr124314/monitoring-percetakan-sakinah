<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        User::firstOrCreate(
            ['username' => 'dev'],
            [
                'name' => 'Developer',
                'username' => 'dev',
                'role' => 'admin',
                'is_active' => true,
                'email' => 'dev@percetakan-sakinah.test',
                'password' => 'dev123',
            ]
        );
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            User::where('username', 'dev')->delete();
        }
    }
};
