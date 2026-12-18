<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Modifikasi tipe kolom enum role pada tabel users.
        //    Jalur MySQL/MariaDB dipertahankan apa adanya; driver lain (SQLite untuk test)
        //    memakai schema builder karena MODIFY COLUMN khusus MySQL.
        if ($this->isMysql()) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'admin', 'petugas') NOT NULL DEFAULT 'admin'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['super_admin', 'admin', 'petugas'])->default('admin')->change();
            });
        }

        // 2. Set akun admin utama menjadi super_admin
        DB::table('users')->where('username', 'admin')->update([
            'role' => 'super_admin',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')->where('role', 'super_admin')->update([
            'role' => 'admin',
        ]);

        if ($this->isMysql()) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'petugas') NOT NULL DEFAULT 'petugas'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['admin', 'petugas'])->default('petugas')->change();
            });
        }
    }

    private function isMysql(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
