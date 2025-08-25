<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class TicketAttachment extends Model
{
    use HasFactory;

    protected $fillable = ['ticket_id', 'file_path'];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    // ✅ URL publik untuk lampiran
    public function getPublicUrlAttribute()
    {
        $disk = config('filesystems.default'); // misalnya 'public' atau 's3'
        $fs   = Storage::disk($disk);

        // kalau pakai S3 private bisa pakai temporaryUrl
        if ($disk === 's3') {
            return $fs->url($this->file_path); 
            // atau $fs->temporaryUrl($this->file_path, now()->addMinutes(15));
        }

        return $fs->url($this->file_path); // untuk lokal/public disk
    }

    // ✅ cek apakah file gambar
    public function getIsImageAttribute()
    {
        $ext = strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
    }
}
