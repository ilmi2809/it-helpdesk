<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('tickets', function (Blueprint $t) {
            if (!Schema::hasColumn('tickets', 'acknowledged_at')) {
                $t->timestamp('acknowledged_at')->nullable()->after('updated_at');
            }
            if (!Schema::hasColumn('tickets', 'resolved_at')) {
                $t->timestamp('resolved_at')->nullable()->after('acknowledged_at');
            }
            if (!Schema::hasColumn('tickets', 'resolve_due_at')) {
                $t->timestamp('resolve_due_at')->nullable()->index()->after('resolved_at');
            }
            if (!Schema::hasColumn('tickets', 'is_resolve_breached')) {
                $t->boolean('is_resolve_breached')->default(false)->index()->after('resolve_due_at');
            }
        });
    }

    public function down(): void {
        Schema::table('tickets', function (Blueprint $t) {
            if (Schema::hasColumn('tickets', 'acknowledged_at')) $t->dropColumn('acknowledged_at');
            if (Schema::hasColumn('tickets', 'resolved_at')) $t->dropColumn('resolved_at');
            if (Schema::hasColumn('tickets', 'resolve_due_at')) $t->dropColumn('resolve_due_at');
            if (Schema::hasColumn('tickets', 'is_resolve_breached')) $t->dropColumn('is_resolve_breached');
        });
    }
};