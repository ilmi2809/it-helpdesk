<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\Priority;
use App\Support\SlaResolver;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_number',
        'user_id',
        'category_id',
        'title',
        'description',
        'location',
        'priority',      // biarkan ada untuk kompatibilitas lama; bisa null
        'status',
        'department_id',
        'is_sla_breached',
        'assignee_id',
    ];

    /** Normalisasi status */
    public function setStatusAttribute($value): void
    {
        if ($value === null) { $this->attributes['status'] = null; return; }

        $normalized = Str::of($value)->lower()->replace([' ', '-'], '_')->toString();
        $allowed = ['unassign','new','on_going','resolved','cancelled'];

        $this->attributes['status'] = in_array($normalized, $allowed, true)
            ? $normalized
            : ($this->attributes['status'] ?? 'new');
    }

    /** Normalisasi priority (legacy) */
    public function setPriorityAttribute($value): void
    {
        if ($value === null) { $this->attributes['priority'] = null; return; }

        $normalized = Str::lower($value);
        $allowed = ['low','medium','high'];

        $this->attributes['priority'] = in_array($normalized, $allowed, true)
            ? $normalized
            : ($this->attributes['priority'] ?? null);
    }

    // =========================
    // Relations
    // =========================
    public function user()        { return $this->belongsTo(User::class); }
    public function assignee()    { return $this->belongsTo(User::class, 'assignee_id'); }
    public function technician()  { return $this->assignee(); }
    public function category()    { return $this->belongsTo(Category::class); }
    public function logs()        { return $this->hasMany(TicketLog::class); }
    public function attachments() { return $this->hasMany(TicketAttachment::class); }
    public function department()  { return $this->belongsTo(Department::class); }

    // =========================
    // Derived fields
    // =========================

    /**
     * Priority efektif untuk ditampilkan:
     * - kalau Category punya priority -> pakai itu
     * - else pakai `tickets.priority` (legacy) kalau ada
     * - else null
     */
    public function getEffectivePriorityAttribute(): ?string
    {
        if ($this->category) {
            $fromCat = optional($this->category->priority)->name
                ?: optional(optional($this->category->parent)->priority)->name;

            if ($fromCat) return strtolower($fromCat); // critical/high/moderate/low => lower
        }
        return $this->priority ? strtolower($this->priority) : null;
    }

    /**
     * Deadline SLA response berdasarkan PRIORITY global (tabel priorities).
     * Return Carbon atau null kalau tidak terdefinisi.
     */
    public function responseDeadline(): ?Carbon
    {
        $eff = $this->effective_priority; // low|medium|high|critical|null
        if (!$eff || !$this->created_at) return null;
    
        // map nama Priority table -> label eff
        $map = [
            'low'      => 'Low',
            'medium'   => 'Moderate', // penting!
            'high'     => 'High',
            'critical' => 'Critical',
        ];
        $priorityName = $map[$eff] ?? ucfirst($eff);
    
        $minutes = Priority::where('name', $priorityName)->value('response_time_minutes');
        if (!$minutes || $minutes <= 0) return null;
    
        return $this->created_at->copy()->addMinutes((int) $minutes);
    }

    
    public function getResponseDeadlineAttribute(): ?\Carbon\Carbon
    {
        $eff = $this->effective_priority; // low|medium|high|critical|null
        if (!$eff || !$this->created_at) return null;

        // Map label eff -> nama di tabel priorities
        $map = [
            'low'      => 'Low',
            'medium'   => 'Moderate', // penting
            'high'     => 'High',
            'critical' => 'Critical',
        ];
        $priorityName = $map[$eff] ?? ucfirst($eff);

        $minutes = \App\Models\Priority::where('name', $priorityName)->value('response_time_minutes');
        if (!$minutes) return null;

        return $this->created_at->copy()->addMinutes((int)$minutes);
    }

    protected static function booted()
    {
        // Saat tiket dibuat
        static::creating(function (Ticket $t) {
            // jika belum diisi manual
            if (empty($t->resolve_due_at)) {
                $minutes = SlaResolver::resolveMinutesFor($t);
                if ($minutes) {
                    $t->resolve_due_at = now()->addMinutes($minutes);
                }
            }
        });
    
        // Saat tiket diupdate (mis. priority berubah)
        static::updating(function (Ticket $t) {
            if ($t->isDirty('priority_id')) {
                // kebijakan: hitung ulang dari SEKARANG (jelas di UI)
                $minutes = SlaResolver::resolveMinutesFor($t);
                if ($minutes) {
                    $t->resolve_due_at = now()->addMinutes($minutes);
                    $t->is_resolve_breached = false; // reset flag jika perlu
                }
            }
        });
    }
    
    // opsi helper
    public function markResolved(): void
    {
        $this->resolved_at = now();
        $this->status = 'resolved';
        $this->save();
    }
    
    public function checkResolveBreach(): void
    {
        if (!$this->resolved_at && $this->resolve_due_at && now()->greaterThan($this->resolve_due_at)) {
            $this->is_resolve_breached = true;
            $this->save();
        }
    }

    public const TERMINAL_STATUSES = ['resolved','cancelled','closed'];

    public function scopeActive($q)
    {
        // anggap semua status selain terminal = aktif
        return $q->whereNotIn('status', self::TERMINAL_STATUSES);
        // atau versi waktu:
        // return $q->whereNull('resolved_at')->whereNot('status','cancelled');
    }
}
