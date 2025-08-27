<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('priorities', function (Blueprint $table) {
            // Pakai timestamp dengan timezone (bagus untuk Postgres)
            // Nullable dulu supaya ALTER TABLE tidak gagal pada data existing.
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
        });

        // Backfill semua baris agar tidak null (opsional tapi baik)
        DB::table('priorities')->update([
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // (Opsional) Kalau mau *non-nullable* setelah backfill:
        Schema::table('priorities', function (Blueprint $table) {
            $table->timestampTz('created_at')->nullable(false)->change();
            $table->timestampTz('updated_at')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('priorities', function (Blueprint $table) {
            $table->dropColumn(['created_at', 'updated_at']);
        });
    }
};
