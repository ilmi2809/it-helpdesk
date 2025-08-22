<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('category_technician') || !Schema::hasTable('category_user')) {
            return;
        }

        // Copy pasangan (category_id, technician_id) -> (category_id, user_id)
        // Abaikan duplikat dengan ON CONFLICT pada PK/UNIQUE (category_id, user_id)
        DB::statement("
            INSERT INTO category_user (category_id, user_id)
            SELECT category_id, technician_id
            FROM category_technician
            WHERE technician_id IS NOT NULL
            ON CONFLICT (category_id, user_id) DO NOTHING
        ");
    }

    public function down(): void
    {
        // optional: hapus baris hasil copy
        // DB::statement('DELETE FROM category_user cu USING category_technician ct WHERE cu.category_id=ct.category_id AND cu.user_id=ct.technician_id');
    }
};
