<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Kategori yang user ini handle (pivot category_user)
    public function categories()
    {
        return $this->belongsToMany(Category::class, 'category_user', 'user_id', 'category_id');
    }

    // Scope untuk filter teknisi
    public function scopeTechnicians($q)
    {
        return $q->whereIn('role', ['it_support', 'technician']);
    }

    public function openTickets() {
        return $this->hasMany(Ticket::class, 'assignee_id')->active();
    }

    // Idle = tidak punya tiket aktif (status apa pun kecuali terminal)
    public function scopeIdle($q) {
        return $q->where('role','technician')
                 ->whereDoesntHave('openTickets');
    }

    // Batas beban (kalau mau): teknisi boleh ≤ N tiket aktif
    public function scopeWithMaxLoad($q, int $max) {
        return $q->where('role','technician')
                 ->withCount(['openTickets as active_load'])
                 ->having('active_load','<=',$max);
    }
}
