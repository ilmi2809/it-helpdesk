<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('priorities', function (Blueprint $table) {
            $table->unsignedInteger('resolve_time_minutes')
                  ->default(480) // default 8 jam — sesuaikan kebijakanmu
                  ->after('response_time_minutes');
        });
    }

    public function down(): void {
        Schema::table('priorities', function (Blueprint $table) {
            $table->dropColumn('resolve_time_minutes');
        });
    }
};