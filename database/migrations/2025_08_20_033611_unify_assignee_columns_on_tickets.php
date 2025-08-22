<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // pastikan kolom assignee_id ada
        Schema::table('tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('tickets', 'assignee_id')) {
                $table->foreignId('assignee_id')->nullable()->after('user_id')
                      ->constrained('users')->nullOnDelete();
            }
        });

        // migrasikan data lama (jika kolom ada)
        if (Schema::hasColumn('tickets', 'assigned_to')) {
            DB::statement('UPDATE tickets SET assignee_id = COALESCE(assignee_id, assigned_to)');
        }
        if (Schema::hasColumn('tickets', 'technician_id')) {
            DB::statement('UPDATE tickets SET assignee_id = COALESCE(assignee_id, technician_id)');
        }

        // hapus kolom lama
        Schema::table('tickets', function (Blueprint $table) {
            if (Schema::hasColumn('tickets', 'assigned_to')) {
                try { $table->dropForeign(['assigned_to']); } catch (\Throwable $e) {}
                $table->dropColumn('assigned_to');
            }
            if (Schema::hasColumn('tickets', 'technician_id')) {
                try { $table->dropForeign(['technician_id']); } catch (\Throwable $e) {}
                $table->dropColumn('technician_id');
            }
        });

        // index untuk performa
        Schema::table('tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('tickets', 'status'))   {} // hanya sentinel agar aman di fresh
            $table->index(['status', 'priority']);
            $table->index('assignee_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        // tidak mengembalikan kolom lama; biarkan assignee_id
    }
};
