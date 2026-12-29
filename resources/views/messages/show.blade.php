@extends('layouts.app')
@section('title', 'Chat with ' . $partner->name)

@push('styles')
<style>
.chat-sidebar-item.active {
    background-color: #d8f3dc;
    border-left: 4px solid var(--rc-green);
}
.chat-thread {
    height: 460px;
    overflow-y: auto;
    background-color: #f8fdf9;
    padding: 1.25rem;
}
.msg-bubble {
    max-width: 75%;
    border-radius: 14px;
    padding: .65rem .95rem;
    word-wrap: break-word;
    white-space: pre-line;
}
.msg-mine {
    background-color: var(--rc-green);
    color: #fff;
    border-bottom-right-radius: 4px;
}
.msg-theirs {
    background-color: #fff;
    color: #212529;
    border: 1px solid #e2eee6;
    border-bottom-left-radius: 4px;
}
</style>
@endpush

@section('content')
<div class="mb-3">
    <a href="{{ route('messages.index') }}" class="text-decoration-none text-rc small">
        <i class="bi bi-arrow-left me-1"></i>Back to Inbox
    </a>
</div>

<div class="row g-3">
    {{-- ── Sidebar Conversations (desktop) ── --}}
    <div class="col-lg-4 d-none d-lg-block">
        <div class="card h-100">
            <div class="card-header bg-white border-bottom p-3">
                <h6 class="mb-0 fw-bold text-rc"><i class="bi bi-chat-dots me-2"></i>Conversations</h6>
            </div>
            <div class="list-group list-group-flush" style="max-height: 540px; overflow-y: auto;">
                @forelse($conversations as $conv)
                    @php $cPartner = $conv['partner']; @endphp
                    <a href="{{ route('messages.show', $cPartner) }}"
                       class="list-group-item list-group-item-action chat-sidebar-item p-3 d-flex align-items-center gap-2 {{ $cPartner->id === $partner->id ? 'active' : '' }}">
                        @if($cPartner->profile_picture)
                            <img src="{{ '/' . $cPartner->profile_picture }}" class="avatar-sm" style="width:36px;height:36px;" alt="avatar">
                        @else
                            <div class="avatar-sm bg-rc-light d-flex align-items-center justify-content-center" style="width:36px;height:36px;"><i class="bi bi-flower1 text-rc"></i></div>
                        @endif
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold small text-truncate">{{ $cPartner->name }}</span>
                                @if($conv['unread_count'] > 0)
                                    <span class="badge bg-success rounded-pill">{{ $conv['unread_count'] }}</span>
                                @endif
                            </div>
                            <div class="text-muted text-truncate" style="font-size:.75rem;">
                                {{ $conv['last_message']->body }}
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="p-3 text-muted small text-center">No prior conversations yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ── Active Chat Window ── --}}
    <div class="col-lg-8">
        <div class="card overflow-hidden">
            {{-- Header --}}
            <div class="card-header-rc p-3 d-flex align-items-center justify-content-between">
                <a href="{{ route('users.profile', $partner) }}" class="d-flex align-items-center gap-2 text-white text-decoration-none">
                    @if($partner->profile_picture)
                        <img src="{{ '/' . $partner->profile_picture }}" class="avatar-sm" style="border:2px solid #fff;" alt="avatar">
                    @else
                        <div class="avatar-sm bg-white d-flex align-items-center justify-content-center"><i class="bi bi-flower1 text-rc"></i></div>
                    @endif
                    <div>
                        <div class="fw-bold">{{ $partner->name }}</div>
                        @if($partner->location)
                            <div class="small text-white-50"><i class="bi bi-geo-alt me-1"></i>{{ $partner->location }}</div>
                        @endif
                    </div>
                </a>
                <a href="{{ route('users.profile', $partner) }}" class="btn btn-light btn-sm">
                    View Profile
                </a>
            </div>

            {{-- Messages Thread --}}
            <div class="chat-thread" id="chatThread">
                @if($thread->isEmpty())
                    <div class="h-100 d-flex flex-column justify-content-center align-items-center text-muted text-center">
                        <div style="font-size:3rem;"><i class="bi bi-chat-left-text text-rc"></i></div>
                        <p class="mt-2 mb-0">Say hello to <strong>{{ $partner->name }}</strong>!</p>
                    </div>
                @else
                    @foreach($thread as $msg)
                        @php $isMine = $msg->sender_id === auth()->id(); @endphp
                        <div class="d-flex flex-column mb-3 {{ $isMine ? 'align-items-end' : 'align-items-start' }}">
                            <div class="d-flex align-items-end gap-2 {{ $isMine ? 'flex-row-reverse' : '' }}" style="max-width: 100%;">
                                <div class="msg-bubble {{ $isMine ? 'msg-mine' : 'msg-theirs' }}">{{ $msg->body }}</div>
                                @if($isMine)
                                    <form method="POST" action="{{ route('messages.destroy', $msg) }}"
                                          onsubmit="return confirm('Delete this message?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm p-0 text-muted" title="Delete message">
                                            <i class="bi bi-trash" style="font-size:.8rem;"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                            <div class="text-muted mt-1" style="font-size:.7rem;">
                                {{ $msg->created_at->format('M j, g:i A') }}
                                @if($isMine)
                                    · {{ $msg->isRead() ? 'Read' : 'Sent' }}
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- Composer --}}
            <div class="card-footer bg-white p-3 border-top">
                @if($errors->any())
                    <div class="alert alert-danger py-2 small mb-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('messages.store', $partner) }}" class="d-flex gap-2 align-items-end">
                    @csrf
                    <textarea name="body"
                              rows="2"
                              class="form-control"
                              placeholder="Write a message to {{ $partner->name }}…"
                              maxlength="2000"
                              required>{{ old('body') }}</textarea>
                    <button type="submit" class="btn btn-rc px-4 py-2">
                        <i class="bi bi-send"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const thread = document.getElementById('chatThread');
if (thread) {
    thread.scrollTop = thread.scrollHeight;
}
</script>
@endpush
