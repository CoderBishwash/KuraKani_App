<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'reporter_id',
        'reported_user_id',
        'reported_message_id', // optional for future message reporting
        'reason',
        'details',
    ];

    // Relationship to the user who reported
    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    // Relationship to the user being reported
    public function reportedUser()
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    // Optional: relationship to reported message
    public function reportedMessage()
    {
        return $this->belongsTo(Message::class, 'reported_message_id');
    }
}
