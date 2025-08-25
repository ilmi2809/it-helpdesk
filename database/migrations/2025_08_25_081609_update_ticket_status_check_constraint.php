<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Hapus constraint lama lalu tambahkan yang baru dengan 'cancelled'
        DB::statement('ALTER TABLE tickets DROP CONSTRAINT IF EXISTS tickets_status_check');
        DB::statement("
            ALTER TABLE tickets
            ADD CONSTRAINT tickets_status_check
            CHECK (status IN ('new','on_going','resolved','cancelled'))
        ");
    }

    public function down(): void
    {
        // Balik lagi ke constraint awal (tanpa cancelled)
        DB::statement('ALTER TABLE tickets DROP CONSTRAINT IF EXISTS tickets_status_check');
        DB::statement("
            ALTER TABLE tickets
            ADD CONSTRAINT tickets_status_check
            CHECK (status IN ('new','on_going','resolved'))
        ");
    }
};
