<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_number',
        'user_id',
        'category_id',
        'title',
        'description',
        'location',
        'priority',
        'status',
        'department_id',
        'is_sla_breached',
        'assignee_id',
    ];

    // =========================
    // Normalisasi field kunci
    // =========================
    public function setStatusAttribute($value): void
    {
        if ($value === null) { $this->attributes['status'] = null; return; }

        $normalized = Str::of($value)->lower()->replace([' ', '-'], '_')->toString();
        $allowed = ['new','on_going','resolved','cancelled'];

        $this->attributes['status'] = in_array($normalized, $allowed, true)
            ? $normalized
            : ($this->attributes['status'] ?? 'new');
    }

    public function setPriorityAttribute($value): void
    {
        if ($value === null) { $this->attributes['priority'] = null; return; }

        $normalized = Str::lower($value);
        $allowed = ['low','medium','high'];

        $this->attributes['priority'] = in_array($normalized, $allowed, true)
            ? $normalized
            : ($this->attributes['priority'] ?? 'medium');
    }

    // =========================
    // Relasi
    // =========================
    public function user()      { return $this->belongsTo(User::class); }
    public function assignee()  { return $this->belongsTo(User::class, 'assignee_id'); }
    public function technician(){ return $this->assignee(); } // alias
    public function category()  { return $this->belongsTo(Category::class); }
    public function logs()      { return $this->hasMany(TicketLog::class); }
    public function attachments(){ return $this->hasMany(TicketAttachment::class); }
    public function department(){ return $this->belongsTo(Department::class); }
}
