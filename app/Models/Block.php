<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Block extends Model
{
    use HasFactory;

    protected $fillable = [
        'blocker_id',
        'blocked_id',
        'blocker_name',
        'blocked_name',
    ];
    public function blockedUser()
{
    return $this->belongsTo(User::class, 'blocked_id')->withoutGlobalScopes();
}

}
