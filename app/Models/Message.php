<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use HasFactory;

    protected $table = 'messages';

    protected $fillable = [
        'sender_id',
        'receiver_id',
        'message',
        'image_url',
        'is_read'
    ];
    protected $appends = ['timestamp'];
    protected $casts = [
        'sender_id' => 'integer',
        'receiver_id' => 'integer',
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
    public function getTimestampAttribute()
    {
        // created_at is a Carbon instance
        return $this->created_at ? $this->created_at->timestamp * 1000 : 0;
    }
}
