@extends('layouts.app')
@section('title', 'Dashboard')

@push('styles')
<style>
    .sidebar-sticky { position: sticky; top: 1rem; }
    .sidebar-link {
        display: flex;
        align-items: center;
        gap: .65rem;
        padding: .55rem .75rem;
        border-radius: 8px;
        color: #212529;
        text-decoration: none;
        font-weight: 500;
        font-size: .92rem;
        transition: background-color .15s ease;
    }
    .sidebar-link:hover { background-color: #d8f3dc; color: var(--rc-green); }
    .sidebar-link i { width: 20px; text-align: center; font-size: 1.05rem; color: var(--rc-green); }
    .composer-pill {
        background-color: #f1f5f3;
        border-radius: 999px;
        padding: .6rem 1rem;
        color: #6c757d;
        text-decoration: none;
        display: block;
        flex-grow: 1;
        transition: background-color .15s ease;
    }
    .composer-pill:hover { background-color: #e4ece7; color: #495057; }
    .feed-like-btn.liked { color: #e74c3c !important; border-color: #e74c3c !important; }
    .feed-img { width: 100%; max-height: 440px; object-fit: cover; border-radius: 8px; }
</style>
@endpush

@section('content')
@php
    $me = auth()->user();
    $dashUnreadMessages = $me->unreadMessagesCount();
    $dashUnreadNotifications = $me->unreadNotificationsCount();
@endphp

<div class="row g-4">

    {{-- ══════════ LEFT SIDEBAR: Profile + Shortcuts ══════════ --}}
    <div class="col-lg-3">
        <div class="sidebar-sticky d-flex flex-column gap-3">

            {{-- Mini profile card --}}
            <div class="card p-3 text-center">
                <a href="{{ route('profile.show') }}" class="text-decoration-none text-dark">
                    @if($me->profile_picture)
                        <img src="{{ chr(47) . $me->profile_picture }}"
                             class="rounded-circle mb-2 border border-3"
                             style="width:72px; height:72px; object-fit:cover; border-color: var(--rc-green-light) !important;"
                             alt="{{ $me->name }}">
                    @else
                        <div class="rounded-circle bg-rc-light text-rc d-flex align-items-center justify-content-center mx-auto mb-2"
                             style="width:72px; height:72px; font-size:2rem;">
                            <i class="bi bi-person"></i>
                        </div>
                    @endif
                    <h6 class="fw-bold mb-0">{{ $me->name }}</h6>
                </a>
                @if($me->location)
                    <div class="text-muted small mt-1">
                        <i class="bi bi-geo-alt me-1 text-rc"></i>{{ $me->location }}
                    </div>
                @endif

                <hr class="my-3">

                <div class="row g-2 text-center">
                    <div class="col-6">
                        <div class="bg-light rounded p-2">
                            <div class="fw-bold text-rc">{{ $stats['posts'] }}</div>
                            <div class="text-muted" style="font-size:.72rem;">Posts</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="bg-light rounded p-2">
                            <div class="fw-bold text-rc">{{ $stats['plants'] }}</div>
                            <div class="text-muted" style="font-size:.72rem;">Plants</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="bg-light rounded p-2">
                            <div class="fw-bold text-rc">{{ $stats['collections'] }}</div>
                            <div class="text-muted" style="font-size:.72rem;">Collections</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="bg-light rounded p-2">
                            <div class="fw-bold text-rc">{{ $stats['growth_logs'] }}</div>
                            <div class="text-muted" style="font-size:.72rem;">Growth Logs</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Navigation shortcuts --}}
            <div class="card p-2">
                <a href="{{ route('feed.index') }}" class="sidebar-link">
                    <i class="bi bi-rss"></i> My Feed
                </a>
                <a href="{{ route('posts.index') }}" class="sidebar-link">
                    <i class="bi bi-images"></i> Plant Posts
                </a>
                <a href="{{ route('collections.index') }}" class="sidebar-link">
                    <i class="bi bi-collection"></i> My Garden
                </a>
                <a href="{{ route('listings.index') }}" class="sidebar-link">
                    <i class="bi bi-bag"></i> Marketplace
                </a>
                <a href="{{ route('exchanges.index') }}" class="sidebar-link">
                    <i class="bi bi-arrow-left-right"></i> Exchanges
                </a>
                <a href="{{ route('adoptions.index') }}" class="sidebar-link">
                    <i class="bi bi-house-heart"></i> Adoptions
                </a>
                <a href="{{ route('plant-requests.index') }}" class="sidebar-link">
                    <i class="bi bi-bag-heart"></i> Plant Requests
                </a>
                <a href="{{ route('health-cases.index') }}" class="sidebar-link">
                    <i class="bi bi-heart-pulse"></i> Health Cases
                </a>
                <a href="{{ route('nurseries.index') }}" class="sidebar-link">
                    <i class="bi bi-shop"></i> Nurseries
                </a>
                <a href="{{ route('search.index') }}" class="sidebar-link">
                    <i class="bi bi-search"></i> Search &amp; Discover
                </a>
                <a href="{{ route('help.index') }}" class="sidebar-link">
                    <i class="bi bi-life-preserver"></i> Ask Help
                </a>
            </div>

        </div>
    </div>

    {{-- ══════════ CENTER COLUMN: Composer + Community Feed ══════════ --}}
    <div class="col-lg-6">

        {{-- Composer box --}}
        <div class="card p-3 mb-3">
            <div class="d-flex align-items-center gap-2 mb-3">
                @if($me->profile_picture)
                    <img src="{{ chr(47) . $me->profile_picture }}" class="avatar-sm flex-shrink-0" alt="{{ $me->name }}">
                @else
                    <div class="avatar-sm bg-rc-light text-rc d-flex align-items-center justify-content-center flex-shrink-0">
                        <i class="bi bi-person"></i>
                    </div>
                @endif
                <a href="{{ route('posts.create') }}" class="composer-pill">
                    Share what's growing today, {{ Str::words($me->name, 1, '') }}...
                </a>
            </div>
            <div class="d-flex justify-content-around border-top pt-2 gap-2">
                <a href="{{ route('posts.create') }}" class="btn btn-sm btn-light flex-grow-1 text-muted fw-semibold">
                    <i class="bi bi-image text-rc me-1"></i>Photo Post
                </a>
                <a href="{{ route('collections.index') }}" class="btn btn-sm btn-light flex-grow-1 text-muted fw-semibold">
                    <i class="bi bi-flower1 text-rc me-1"></i>Log Plant
                </a>
                <a href="{{ route('health-cases.create') }}" class="btn btn-sm btn-light flex-grow-1 text-muted fw-semibold">
                    <i class="bi bi-heart-pulse text-danger me-1"></i>Health Issue
                </a>
            </div>
        </div>

        {{-- Feed heading --}}
        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
            <h6 class="fw-bold text-rc mb-0">Community Activity</h6>
            <a href="{{ route('posts.index') }}" class="small text-rc text-decoration-none fw-semibold">See all posts</a>
        </div>

        {{-- Community post cards --}}
        @forelse($recentPosts as $post)
            @php $liked = $post->isLikedBy($me); @endphp
            <div class="card mb-3">
                <div class="card-body p-3">
                    {{-- Author header --}}
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <a href="{{ route('users.profile', $post->user) }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
                            @if($post->user->profile_picture)
                                <img src="{{ chr(47) . $post->user->profile_picture }}" class="avatar-sm" alt="{{ $post->user->name }}">
                            @else
                                <div class="avatar-sm bg-rc-light text-rc d-flex align-items-center justify-content-center">
                                    <i class="bi bi-flower1"></i>
                                </div>
                            @endif
                            <div>
                                <div class="fw-semibold small">{{ $post->user->name }}</div>
                                <div class="text-muted" style="font-size:.75rem;">
                                    {{ $post->created_at->diffForHumans() }}
                                    @if($post->user->location)
                                        &middot; {{ $post->user->location }}
                                    @endif
                                </div>
                            </div>
                        </a>
                    </div>

                    {{-- Caption --}}
                    <p class="mb-2">{{ $post->caption }}</p>

                    {{-- Image --}}
                    @if($post->image_url)
                        <img src="{{ chr(47) . $post->image_url }}" class="feed-img mb-2" alt="plant photo">
                    @endif

                    {{-- Action bar --}}
                    <div class="d-flex align-items-center gap-2 border-top pt-2 mt-2">
                        <button type="button"
                                class="btn btn-sm btn-outline-secondary flex-grow-1 feed-like-btn {{ $liked ? 'liked' : '' }}"
                                onclick="toggleFeedLike({{ $post->id }}, this)">
                            <i class="bi bi-heart{{ $liked ? '-fill' : '' }} me-1"></i>
                            <span class="like-count">{{ $post->likes_count }}</span> Like
                        </button>
                        <a href="{{ route('posts.index') }}" class="btn btn-sm btn-outline-secondary flex-grow-1">
                            <i class="bi bi-chat me-1"></i>{{ $post->comments_count }} Comments
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="card p-5 text-center">
                <div class="text-rc mb-2" style="font-size:2.5rem;"><i class="bi bi-flower2"></i></div>
                <h6 class="fw-bold mb-1">No community posts yet</h6>
                <p class="text-muted small mb-3">Be the first to share a photo of what you're growing.</p>
                <a href="{{ route('posts.create') }}" class="btn btn-rc btn-sm">Create First Post</a>
            </div>
        @endforelse
    </div>

    {{-- ══════════ RIGHT SIDEBAR: Alerts, Plants, Nurseries ══════════ --}}
    <div class="col-lg-3">
        <div class="sidebar-sticky d-flex flex-column gap-3">

            {{-- Inbox & Alerts --}}
            <div class="card p-3">
                <h6 class="fw-bold text-rc mb-2">Updates</h6>
                <a href="{{ route('messages.index') }}" class="d-flex justify-content-between align-items-center sidebar-link px-2">
                    <span><i class="bi bi-envelope me-2"></i>Messages</span>
                    @if($dashUnreadMessages > 0)
                        <span class="badge bg-danger rounded-pill">{{ $dashUnreadMessages }}</span>
                    @endif
                </a>
                <a href="{{ route('notifications.index') }}" class="d-flex justify-content-between align-items-center sidebar-link px-2">
                    <span><i class="bi bi-bell me-2"></i>Notifications</span>
                    @if($dashUnreadNotifications > 0)
                        <span class="badge bg-warning text-dark rounded-pill">{{ $dashUnreadNotifications }}</span>
                    @endif
                </a>
            </div>

            {{-- Recently Added Plants --}}
            <div class="card p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold text-rc mb-0">My Recent Plants</h6>
                    <a href="{{ route('collections.index') }}" class="small text-rc text-decoration-none">All</a>
                </div>
                @forelse($recentPlants as $plant)
                    <a href="{{ route('plants.show', $plant) }}"
                       class="d-flex align-items-center gap-2 text-decoration-none text-dark p-2 rounded hover-bg {{ !$loop->last ? 'border-bottom' : '' }}">
                        @if($plant->photo_url)
                            <img src="{{ chr(47) . $plant->photo_url }}"
                                 class="rounded flex-shrink-0"
                                 style="width:42px; height:42px; object-fit:cover;" alt="{{ $plant->name }}">
                        @else
                            <div class="rounded bg-rc-light text-rc flex-shrink-0 d-flex align-items-center justify-content-center"
                                 style="width:42px; height:42px;">
                                <i class="bi bi-flower1"></i>
                            </div>
                        @endif
                        <div class="overflow-hidden">
                            <div class="fw-semibold small text-truncate">{{ $plant->name }}</div>
                            <div class="text-muted text-truncate" style="font-size:.75rem;">
                                {{ $plant->species ?: $plant->collection->name }}
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="text-center py-3">
                        <div class="text-rc mb-1" style="font-size:1.8rem;"><i class="bi bi-flower2"></i></div>
                        <p class="text-muted small mb-2">No plants added yet.</p>
                        <a href="{{ route('collections.create') }}" class="btn btn-rc btn-sm w-100">Create Collection</a>
                    </div>
                @endforelse
            </div>

            {{-- Nurseries card --}}
            <div class="card p-3">
                <h6 class="fw-bold text-rc mb-2">Nurseries</h6>
                <p class="text-muted small mb-2">Explore verified nurseries or manage your nursery profile.</p>
                <div class="d-grid gap-2">
                    <a href="{{ route('nurseries.index') }}" class="btn btn-rc btn-sm">Browse Nurseries</a>
                    @if($me->role !== 'admin')
                        <a href="{{ $me->nurseryProfile ? route('nursery.manage') : route('nursery.apply') }}"
                           class="btn btn-rc-outline btn-sm">
                            {{ $me->nurseryProfile ? 'Manage My Nursery' : 'Register Nursery' }}
                        </a>
                    @endif
                </div>
            </div>

        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function toggleFeedLike(postId, btn) {
    fetch(`/posts/${postId}/like`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        }
    })
    .then(r => r.json())
    .then(data => {
        btn.querySelector('.like-count').textContent = data.count;
        const icon = btn.querySelector('i');
        if (data.liked) {
            btn.classList.add('liked');
            icon.className = 'bi bi-heart-fill me-1';
        } else {
            btn.classList.remove('liked');
            icon.className = 'bi bi-heart me-1';
        }
    });
}
</script>
@endpush
