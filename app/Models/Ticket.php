<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    // Must match the enum in the create_tickets_table migration.
    public const STATUS_NEW = 'new';
    public const STATUS_ON_GOING = 'on_going';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUSES = [self::STATUS_NEW, self::STATUS_ON_GOING, self::STATUS_RESOLVED];

    protected $fillable = [
        'ticket_number',
        'title',
        'description',
        'status',
        'priority',
        'user_id',
        'category_id',
        'department_id',
        'location',
        'assignee_id',
    ];

    protected $casts = [
        'is_sla_breached' => 'boolean',
    ];

    /**
     * Flag the SLA breach at the moment a ticket becomes resolved.
     * shortcut: open tickets past their deadline are not flagged; add a scheduled job if they must be.
     */
    protected static function booted(): void
    {
        static::saving(function (Ticket $ticket) {
            if ($ticket->isDirty('status') && $ticket->status === self::STATUS_RESOLVED && $ticket->created_at) {
                $minutes = SlaPolicy::where('category_id', $ticket->category_id)
                    ->where('priority', $ticket->priority)
                    ->value('resolution_time_minutes');

                $ticket->is_sla_breached = $minutes !== null
                    && $ticket->created_at->diffInMinutes(now()) > $minutes;
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id'); // ✅ relasi teknisi
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function logs()
    {
        return $this->hasMany(TicketLog::class);
    }

    public function attachments()
    {
        return $this->hasMany(TicketAttachment::class);
    }
}
