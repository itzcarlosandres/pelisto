<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'torrent_id', 'user_ip', 'reason', 'comment', 'status',
    ];

    public function torrent()
    {
        return $this->belongsTo(Torrent::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
