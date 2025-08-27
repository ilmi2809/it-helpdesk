<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\SlaPolicy;
use App\Models\User;

class Category extends Model
{
    protected $fillable = [
        'name',
        'description',
        'parent_id',
        'slug',
        'order',
        'priority_id',
    ];

    public function slaPolicy()
    {
        return $this->hasOne(SlaPolicy::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    // Semua user (bisa admin, user, teknisi) yang terkait kategori
    public function users()
    {
        return $this->belongsToMany(User::class, 'category_user', 'category_id', 'user_id');
    }

    // Hanya teknisi yang terkait kategori
    public function technicians()
    {
        return $this->users()->technicians();
    }

    public function scopeParents($q)
    {
        return $q->whereNull('parent_id');
    }

    public function scopeChildrenOf($q, $id)
    {
        return $q->where('parent_id', $id);
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    // Full name kategori: "PARENT - CHILD"
    public function getFullNameAttribute()
    {
        return $this->parent ? $this->parent->name . ' - ' . $this->name : $this->name;
    }

    // app/Models/Category.php
    public function slas()
    {
        return $this->hasMany(CategorySla::class);
    }

    /** Map sederhana: ['Critical'=>30, 'High'=>60, ...] */
    public function getSlaMapAttribute(): array
    {
        return $this->slas
            ->pluck('response_time_minutes', 'priority')
            ->toArray();
    }

    /** Ambil menit utk satu priority, null jika belum diset */
    public function responseTimeFor(string $priority): ?int
    {
        $map = $this->sla_map; // accessor di atas
        return $map[$priority] ?? null;
    }

    public function priority()
    {
        return $this->belongsTo(\App\Models\Priority::class, 'priority_id');
    }



}
