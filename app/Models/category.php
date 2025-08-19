<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\SlaPolicy;

class Category extends Model
{
    protected $fillable = [
        'name',
        'description',
        'parent_id',
        'slug',
        'order',
    ];

    public function slaPolicy()
    {
        return $this->hasOne(SlaPolicy::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    // Semua teknisi yang punya kategori ini
    public function technicians()
    {
        return $this->belongsToMany(User::class, 'category_user', 'category_id', 'user_id');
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
        if ($this->parent) {
            return $this->parent->name . ' - ' . $this->name;
        }
        return $this->name;
    }

    // Alias untuk teknisi (bisa dipakai di TicketController)
    public function users()
    {
        return $this->belongsToMany(User::class, 'category_user', 'category_id', 'user_id');
    }

}
