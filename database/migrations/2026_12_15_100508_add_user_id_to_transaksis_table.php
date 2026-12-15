<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('transaksis', 'user_id')) {
            Schema::table('transaksis', function (Blueprint $table) {
                $table->foreignId('user_id')
                    ->nullable()
                    ->after('keterangan')
                    ->constrained('users')
                    ->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transaksis', 'user_id')) {
            Schema::table('transaksis', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }
    }
};
