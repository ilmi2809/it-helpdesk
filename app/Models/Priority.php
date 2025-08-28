<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// App\Models\Priority.php
class Priority extends Model
{
    public $timestamps = false;   // ← tambahkan baris ini
    protected $fillable = ['name', 'response_time_minutes', 'resolve_time_minutes']; // sesuaikan kolom lain
    
    protected $casts = [
        'response_time_minutes' => 'integer',
    ];

    public function scopeOrdered($q)
    {
        return $q->orderByRaw("CASE name
            WHEN 'Critical' THEN 1
            WHEN 'High' THEN 2
            WHEN 'Moderate' THEN 3
            WHEN 'Low' THEN 4
            ELSE 5 END");
    }

    
}

