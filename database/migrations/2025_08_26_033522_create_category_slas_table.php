<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_slas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                  ->constrained()
                  ->cascadeOnDelete();

            // Critical, High, Moderate, Low
            $table->string('priority', 16);

            // waktu respon dalam menit
            $table->unsignedInteger('response_time_minutes');

            $table->timestamps();

            $table->unique(['category_id', 'priority']);
        });

        // Jika pakai PostgreSQL, tambahkan check constraint agar hanya 4 value yang valid
        DB::statement("
            ALTER TABLE category_slas
            ADD CONSTRAINT category_slas_priority_check
            CHECK (priority IN ('Critical','High','Moderate','Low'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('category_slas');
    }
};
