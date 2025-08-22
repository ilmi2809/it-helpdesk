<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
        'assignee_id', // ✅ kolom kanonik
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    // (opsional) alias agar kode lama "technician" tetap aman
    public function technician()
    {
        return $this->assignee();
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function logs()
    {
        return $this->hasMany(TicketLog::class);
    }

    public function attachments()
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}
