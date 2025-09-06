<?php

namespace App\Models;

use App\Scopes\BlockedUsersScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Block;
use Illuminate\Support\Facades\Auth;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'fullname',
        'username',
        'email',
        'password',
        'gender',
        'age',
        'verification_photo',
        'profile',
        'coverphoto', 
        'purpose', 
        'job', 
        'interests', 
        'education', 
        'about',
        'is_verified',
        'is_admin',
        'is_suspended',
        'is_premium',
        'premium_plan',
        'premium_expiry'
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
            'is_verified' => 'boolean',
            'interests' => 'array'
        ];
    }

    protected $appends = ['profile_url', 'is_blocked'];

    public function getVerificationPhotoUrlAttribute(){
        return $this->verification_photo ? asset('storage/verification_photos/' . $this->verification_photo) : null;
    }

    public function isAdmin(){
        return $this->role === 'admin';
    }

    public function photos(){
        return $this->hasMany(UserPhoto::class);
    }

    public function matches()
    {
        return $this->hasMany(MatchProfile::class, 'user_id');
    }

    public function matchedUsers(){
        return $this->hasManyThrough(
            User::class,
            MatchProfile::class,
            'user_id',
            'id',
            'id',
            'matched_user_id'
        );
    }

    public function interests(){
        return $this->belongsToMany(Interest::class, 'user_interests','user_id','interest_id');
    }

    public function sentMessages(){
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages(){
        return $this->hasMany(Message::class, 'receiver_id');
    }

    public function getProfileUrlAttribute()
    {
        if ($this->photos && $this->photos->count() > 0) {
            $photoPath = $this->photos->first()->path;
            return asset('storage/' . ltrim($photoPath, '/'));
        }

        return asset('images/default_avatar.png');
    }

    // ----------------- is_blocked accessor -----------------
    public function getIsBlockedAttribute()
    {
        $currentUser = Auth::user();
        if (!$currentUser) {
            return false;
        }

        return Block::where(function ($q) use ($currentUser) {
            $q->where('blocker_id', $currentUser->id)
              ->where('blocked_id', $this->id);
        })->orWhere(function ($q) use ($currentUser) {
            $q->where('blocker_id', $this->id)
              ->where('blocked_id', $currentUser->id);
        })->exists();
    }

    // ----------------- block relationships -----------------
    public function blocks()
    {
        return $this->hasMany(Block::class, 'blocker_id');
    }

    public function blockedBy()
    {
        return $this->hasMany(Block::class, 'blocked_id');
    }

    protected static function booted()
    {
        static::addGlobalScope(new BlockedUsersScope);
    }

    // Premium
    public function isPremium()
    {
        return $this->is_premium && $this->premium_expiry && now()->lessThan($this->premium_expiry);
    }
}
