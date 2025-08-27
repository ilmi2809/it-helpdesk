<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah kolom priority jadi nullable
        DB::statement("ALTER TABLE tickets ALTER COLUMN priority DROP NOT NULL");
    }

    public function down(): void
    {
        // Kembalikan ke NOT NULL dengan default 'medium'
        DB::statement("UPDATE tickets SET priority = 'medium' WHERE priority IS NULL");
        DB::statement("ALTER TABLE tickets ALTER COLUMN priority SET NOT NULL");
    }
};
