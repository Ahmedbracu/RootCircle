<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Custom app notification model (stored in our own `notifications` table).
 * Named AppNotification to avoid colliding with Laravel's built-in
 * \Illuminate\Notifications\DatabaseNotification.
 */
class AppNotification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'user_id',
        'type',
        'data',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data'    => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): void
    {
        if (! $this->read_at) {
            $this->update(['read_at' => now()]);
        }
    }

    /**
     * Create a notification for a user (skips self-notifications by default).
     */
    public static function notify(
        int $userId,
        string $type,
        string $message,
        ?string $url = null,
        array $extra = [],
        bool $allowSelf = false
    ): ?self {
        $actor = Auth::user();

        if (! $allowSelf && $actor && $userId === $actor->id) {
            return null;
        }

        $payload = array_merge([
            'message'    => $message,
            'url'        => $url,
            'actor_id'   => $actor?->id,
            'actor_name' => $actor?->name,
        ], $extra);

        return self::create([
            'user_id' => $userId,
            'type'    => $type,
            'data'    => $payload,
        ]);
    }

    public function messageText(): string
    {
        return (string) ($this->data['message'] ?? 'You have a new update on RootCircle.');
    }

    public function targetUrl(): ?string
    {
        $url = $this->data['url'] ?? null;

        return is_string($url) && $url !== '' ? $url : null;
    }

    public function iconClass(): string
    {
        return match ($this->type) {
            'post_liked'             => 'bi-heart-fill text-danger',
            'post_commented'         => 'bi-chat-dots-fill text-rc',
            'new_follower'           => 'bi-person-plus-fill text-rc',
            'new_message'            => 'bi-envelope-fill text-primary',
            'plant_request_response' => 'bi-bag-heart-fill text-rc',
            'plant_request_accepted' => 'bi-check-circle-fill text-success',
            'plant_request_declined' => 'bi-x-circle-fill text-secondary',
            'exchange_request'       => 'bi-arrow-left-right text-rc',
            'exchange_accepted'      => 'bi-check-circle-fill text-success',
            'exchange_declined'      => 'bi-x-circle-fill text-secondary',
            'adoption_request'       => 'bi-house-heart-fill text-rc',
            'adoption_accepted'      => 'bi-check-circle-fill text-success',
            'adoption_declined'      => 'bi-x-circle-fill text-secondary',
            'health_case_reply'      => 'bi-heart-pulse-fill text-warning',
            'nursery_review'         => 'bi-star-fill text-warning',
            'nursery_verified'       => 'bi-patch-check-fill text-success',
            'nursery_rejected'       => 'bi-shield-x text-danger',
            'report_resolved'        => 'bi-check-circle-fill text-success',
            'report_dismissed'       => 'bi-info-circle-fill text-secondary',
            'post_removed'           => 'bi-trash-fill text-danger',
            'post_restored'          => 'bi-arrow-counterclockwise text-success',
            'help_reply'             => 'bi-life-preserver text-rc',
            default                  => 'bi-bell-fill text-rc',
        };
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'post_liked'             => 'Post Like',
            'post_commented'         => 'Comment',
            'new_follower'           => 'New Follower',
            'new_message'            => 'Private Message',
            'plant_request_response' => 'Plant Request',
            'plant_request_accepted' => 'Request Accepted',
            'plant_request_declined' => 'Request Declined',
            'exchange_request'       => 'Exchange Offer',
            'exchange_accepted'      => 'Exchange Accepted',
            'exchange_declined'      => 'Exchange Declined',
            'adoption_request'       => 'Adoption Request',
            'adoption_accepted'      => 'Adoption Accepted',
            'adoption_declined'      => 'Adoption Declined',
            'health_case_reply'      => 'Health Case Reply',
            'nursery_review'         => 'Nursery Review',
            'nursery_verified'       => 'Nursery Verified',
            'nursery_rejected'       => 'Nursery Update',
            'report_resolved'        => 'Report Resolved',
            'report_dismissed'       => 'Report Dismissed',
            'post_removed'           => 'Post Removed',
            'post_restored'          => 'Post Restored',
            'help_reply'             => 'Admin Help Reply',
            default                  => 'Update',
        };
    }
}
