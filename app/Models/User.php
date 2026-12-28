<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'bio',
        'profile_picture',
        'location',
        'gardening_interests',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'   => 'datetime',
            'password'            => 'hashed',
            'gardening_interests' => 'array',
        ];
    }

    // ── Social ────────────────────────────────────────────────
    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function likes()
    {
        return $this->hasMany(Like::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    // ── Follows ───────────────────────────────────────────────
    public function following()
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'following_id')
                    ->withTimestamps();
    }

    public function followers()
    {
        return $this->belongsToMany(User::class, 'follows', 'following_id', 'follower_id')
                    ->withTimestamps();
    }

    // ── Plants ────────────────────────────────────────────────
    public function plantCollections()
    {
        return $this->hasMany(PlantCollection::class);
    }

    public function plants()
    {
        return $this->hasMany(Plant::class);
    }

    // ── Nursery ───────────────────────────────────────────────
    public function nurseryProfile()
    {
        return $this->hasOne(NurseryProfile::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    // ── Marketplace ───────────────────────────────────────────
    public function listings()
    {
        return $this->hasMany(Listing::class);
    }

    public function exchangeRequests()
    {
        return $this->hasMany(ExchangeRequest::class, 'requester_id');
    }

    public function adoptionRequests()
    {
        return $this->hasMany(AdoptionRequest::class, 'requester_id');
    }

    public function plantRequests()
    {
        return $this->hasMany(PlantRequest::class, 'requester_id');
    }

    public function plantRequestResponses()
    {
        return $this->hasMany(PlantRequestResponse::class, 'responder_id');
    }

    // ── Messaging ─────────────────────────────────────────────
    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    public function unreadMessagesCount(): int
    {
        return $this->receivedMessages()->whereNull('read_at')->count();
    }

    // ── Notifications ─────────────────────────────────────────
    public function appNotifications()
    {
        return $this->hasMany(AppNotification::class);
    }

    public function unreadNotificationsCount(): int
    {
        return $this->appNotifications()->whereNull('read_at')->count();
    }

    // ── Health ────────────────────────────────────────────────
    public function healthCases()
    {
        return $this->hasMany(HealthCase::class);
    }

    public function healthCaseReplies()
    {
        return $this->hasMany(HealthCaseReply::class);
    }

    // ── Reports ───────────────────────────────────────────────
    public function reports()
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }
}
