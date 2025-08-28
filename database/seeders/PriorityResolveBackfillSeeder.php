<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PriorityResolveBackfillSeeder extends Seeder
{
    public function run(): void
    {
        // Contoh kebijakan:
        // Critical: 240m (4 jam), High: 480m (8 jam), Moderate: 720m (12 jam), Low: 1440m (24 jam)
        $map = [
            'Critical' => 240,
            'High'     => 480,
            'Moderate' => 720,
            'Low'      => 1440,
        ];

        foreach ($map as $name => $minutes) {
            DB::table('priorities')->where('name', $name)->update(['resolve_time_minutes' => $minutes]);
        }
    }
}
