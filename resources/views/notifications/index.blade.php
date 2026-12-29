@extends('layouts.app')
@section('title', 'Notifications')

@push('styles')
<style>
.notif-hero {
    background: linear-gradient(135deg, var(--rc-green) 0%, var(--rc-green-mid) 100%);
    border-radius: 16px;
    padding: 1.5rem 2rem;
    color: #fff;
    margin-bottom: 1.5rem;
}
.notif-tab {
    border-radius: 50px;
    padding: .38rem 1rem;
    font-weight: 600;
    font-size: .85rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: .35rem;
}
.notif-tab.active {
    background: #fff;
    color: var(--rc-green);
}
.notif-tab:not(.active) {
    background: rgba(255,255,255,.18);
    color: #fff;
}
.notif-item.unread {
    background-color: #eaf6ee;
    border-left: 4px solid var(--rc-green);
}
.notif-icon-wrap {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #f1f8f4;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
}
</style>
@endpush

@section('content')
<div class="notif-hero">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-bell me-2"></i>Notifications & Updates</h4>
            <p class="mb-0 opacity-75 mt-1">Stay up to date with likes, comments, requests, messages, and reviews.</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            @if($counts['unread'] > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn-light btn-sm fw-semibold text-rc">
                        <i class="bi bi-check2-all me-1"></i>Mark All Read
                    </button>
                </form>
            @endif
            @if($counts['read'] > 0)
                <form method="POST" action="{{ route('notifications.clear-read') }}"
                      onsubmit="return confirm('Remove all read notifications?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-trash me-1"></i>Clear Read
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="d-flex gap-2 mt-3">
        <a href="{{ route('notifications.index', ['tab' => 'all']) }}"
           class="notif-tab {{ $tab === 'all' ? 'active' : '' }}">
            All
            <span class="badge rounded-pill"
                  style="{{ $tab === 'all' ? 'background:var(--rc-green);color:#fff;' : 'background:rgba(255,255,255,.28);color:#fff;' }}">
                {{ $counts['all'] }}
            </span>
        </a>
        <a href="{{ route('notifications.index', ['tab' => 'unread']) }}"
           class="notif-tab {{ $tab === 'unread' ? 'active' : '' }}">
            Unread
            <span class="badge rounded-pill"
                  style="{{ $tab === 'unread' ? 'background:var(--rc-green);color:#fff;' : 'background:rgba(255,255,255,.28);color:#fff;' }}">
                {{ $counts['unread'] }}
            </span>
        </a>
    </div>
</div>

@if($notifications->isEmpty())
    <div class="card p-5 text-center text-muted">
        <div style="font-size:3.5rem;"><i class="bi bi-bell text-rc"></i></div>
        <h5 class="mt-3">{{ $tab === 'unread' ? "You're all caught up!" : 'No notifications yet' }}</h5>
        <p class="mb-0">
            {{ $tab === 'unread' ? 'There are no unread notifications right now.' : 'Activity from your posts, requests, messages, and nurseries will appear here.' }}
        </p>
    </div>
@else
    <div class="card overflow-hidden">
        <div class="list-group list-group-flush">
            @foreach($notifications as $notification)
                @php $unread = !$notification->isRead(); @endphp
                <div class="list-group-item notif-item p-3 d-flex align-items-center gap-3 flex-wrap {{ $unread ? 'unread' : '' }}">
                    <div class="notif-icon-wrap">
                        <i class="bi {{ $notification->iconClass() }}"></i>
                    </div>

                    <div class="flex-grow-1" style="min-width: 220px;">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge bg-rc-light text-rc" style="font-size:.7rem;">
                                {{ $notification->typeLabel() }}
                            </span>
                            @if($unread)
                                <span class="badge bg-success" style="font-size:.65rem;">New</span>
                            @endif
                            <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small>
                        </div>

                        <div class="{{ $unread ? 'fw-semibold text-dark' : 'text-dark' }}">
                            {{ $notification->messageText() }}
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        @if($notification->targetUrl())
                            <a href="{{ route('notifications.visit', $notification) }}" class="btn btn-sm btn-rc">
                                View
                            </a>
                        @endif

                        @if($unread)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-rc-outline" title="Mark as read">
                                    <i class="bi bi-check2"></i>
                                </button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('notifications.destroy', $notification) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete notification">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="d-flex justify-content-center mt-4">
        {{ $notifications->links() }}
    </div>
@endif
@endsection
