@extends('layouts.app')
@section('title', 'Messages')

@push('styles')
<style>
.msg-hero {
    background: linear-gradient(135deg, var(--rc-green) 0%, var(--rc-green-mid) 100%);
    border-radius: 16px;
    padding: 1.5rem 2rem;
    color: #fff;
    margin-bottom: 1.5rem;
}
.conv-item {
    transition: background-color .15s;
}
.conv-item:hover {
    background-color: #f1f8f4;
}
.conv-item.unread {
    background-color: #eaf6ee;
}
</style>
@endpush

@section('content')
<div class="msg-hero">
    <h4 class="fw-bold mb-0"><i class="bi bi-envelope me-2"></i>Private Messages</h4>
    <p class="mb-0 opacity-75 mt-1">Chat directly with fellow gardeners, nursery owners, and traders.</p>
</div>

<div class="row g-4">
    {{-- ── Conversation Inbox ── --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-rc"><i class="bi bi-chat-dots me-2"></i>Conversations</h6>
                <span class="badge bg-rc-light text-rc">{{ $conversations->count() }}</span>
            </div>

            @if($conversations->isEmpty())
                <div class="card-body p-5 text-center text-muted">
                    <div style="font-size:3rem;"><i class="bi bi-chat-dots text-rc"></i></div>
                    <h6 class="mt-3">No conversations yet</h6>
                    <p class="small mb-0">Pick a community member on the right or visit someone's profile to start chatting.</p>
                </div>
            @else
                <div class="list-group list-group-flush">
                    @foreach($conversations as $conv)
                        @php
                            $partner = $conv['partner'];
                            $last = $conv['last_message'];
                            $unread = $conv['unread_count'];
                        @endphp
                        <a href="{{ route('messages.show', $partner) }}"
                           class="list-group-item list-group-item-action conv-item p-3 d-flex align-items-center gap-3 {{ $unread > 0 ? 'unread' : '' }}">
                            @if($partner->profile_picture)
                                <img src="{{ '/' . $partner->profile_picture }}" class="avatar-sm flex-shrink-0" alt="avatar">
                            @else
                                <div class="avatar-sm bg-rc-light flex-shrink-0 d-flex align-items-center justify-content-center"><i class="bi bi-flower1 text-rc"></i></div>
                            @endif

                            <div class="flex-grow-1 overflow-hidden">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="{{ $unread > 0 ? 'fw-bold text-dark' : 'fw-semibold text-dark' }} text-truncate">
                                        {{ $partner->name }}
                                    </span>
                                    <small class="text-muted flex-shrink-0">{{ $last->created_at->diffForHumans() }}</small>
                                </div>
                                <div class="d-flex justify-content-between align-items-center gap-2 mt-1">
                                    <div class="small {{ $unread > 0 ? 'fw-semibold text-dark' : 'text-muted' }} text-truncate">
                                        @if($last->sender_id === auth()->id())
                                            <span class="text-rc">You:</span>
                                        @endif
                                        {{ $last->body }}
                                    </div>
                                    @if($unread > 0)
                                        <span class="badge bg-success rounded-pill flex-shrink-0">{{ $unread }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ── Start New Conversation ── --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white border-bottom p-3">
                <h6 class="mb-0 fw-bold text-rc"><i class="bi bi-person-plus me-2"></i>Start New Chat</h6>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('messages.index') }}" class="d-flex gap-2 mb-3">
                    <input type="text" name="q" class="form-control form-control-sm"
                           placeholder="Search users…" value="{{ $search }}">
                    <button type="submit" class="btn btn-sm btn-rc">
                        <i class="bi bi-search"></i>
                    </button>
                </form>

                @if($directoryUsers->isEmpty())
                    <p class="text-muted small mb-0 text-center py-3">No matching users found.</p>
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach($directoryUsers as $member)
                            <div class="d-flex align-items-center gap-2 p-2 rounded border">
                                @if($member->profile_picture)
                                    <img src="{{ '/' . $member->profile_picture }}" class="avatar-sm" style="width:34px;height:34px;" alt="avatar">
                                @else
                                    <div class="avatar-sm bg-rc-light d-flex align-items-center justify-content-center" style="width:34px;height:34px;font-size:.9rem;"><i class="bi bi-flower1 text-rc"></i></div>
                                @endif
                                <div class="flex-grow-1 overflow-hidden">
                                    <div class="fw-semibold small text-truncate">{{ $member->name }}</div>
                                    @if($member->location)
                                        <div class="text-muted text-truncate" style="font-size:.72rem;">
                                            <i class="bi bi-geo-alt"></i> {{ $member->location }}
                                        </div>
                                    @endif
                                </div>
                                <a href="{{ route('messages.show', $member) }}" class="btn btn-sm btn-rc-outline py-0 px-2">
                                    Message
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
