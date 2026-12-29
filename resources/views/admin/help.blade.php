@extends('layouts.app')
@section('title', 'Help Requests')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-rc mb-0"><i class="bi bi-life-preserver me-2"></i>Help Requests</h3>
        <p class="text-muted mb-0">Review user appeals and questions submitted via Ask Help</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.posts', ['tab' => 'removed']) }}" class="btn btn-rc-outline btn-sm">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Removed Posts
        </a>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-sm">← Back</a>
    </div>
</div>

{{-- Status filter tabs --}}
<ul class="nav nav-pills mb-4 gap-2">
    <li class="nav-item">
        <a class="nav-link {{ $status === 'open' ? 'active' : 'text-rc border' }}"
           style="{{ $status === 'open' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.help', ['status' => 'open']) }}">
            Open <span class="badge bg-warning text-dark ms-1">{{ $counts['open'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $status === 'resolved' ? 'active' : 'text-rc border' }}"
           style="{{ $status === 'resolved' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.help', ['status' => 'resolved']) }}">
            Resolved <span class="badge bg-secondary ms-1">{{ $counts['resolved'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $status === 'all' ? 'active' : 'text-rc border' }}"
           style="{{ $status === 'all' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.help', ['status' => 'all']) }}">
            All <span class="badge bg-secondary ms-1">{{ $counts['all'] }}</span>
        </a>
    </li>
</ul>

@forelse($helpRequests as $req)
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                <div>
                    <span class="badge bg-{{ $req->status === 'resolved' ? 'success' : 'warning text-dark' }} me-2">
                        {{ ucfirst($req->status) }}
                    </span>
                    <strong class="me-2">{{ $req->subject }}</strong>
                    <span class="text-muted small">
                        from <strong>{{ $req->user?->name ?? 'Deleted user' }}</strong>
                        ({{ $req->user?->email ?? '' }})
                        &middot; {{ $req->created_at->diffForHumans() }}
                    </span>
                </div>
                @if($req->resolved_at)
                    <div class="text-muted small">
                        Handled by <strong>{{ $req->resolver?->name ?? 'Admin' }}</strong>
                        ({{ $req->resolved_at->diffForHumans() }})
                    </div>
                @endif
            </div>

            <div class="p-3 bg-light rounded-3 mb-3">
                <p class="mb-0">{{ $req->message }}</p>

                @if($req->post)
                    <hr class="my-2">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            @if($req->post->image_url)
                                <img src="{{ chr(47) . $req->post->image_url }}"
                                     style="width:56px; height:56px; object-fit:cover; border-radius:6px;" alt="post">
                            @endif
                            <div class="small">
                                <div>
                                    <strong>Post #{{ $req->post->id }}</strong>
                                    @if($req->post->trashed())
                                        <span class="badge bg-danger ms-1">Removed</span>
                                    @else
                                        <span class="badge bg-success ms-1">Active</span>
                                    @endif
                                </div>
                                <div class="text-muted">{{ Str::limit($req->post->caption, 100) }}</div>
                            </div>
                        </div>

                        @if($req->post->trashed())
                            <form method="POST" action="{{ route('admin.posts.restore', $req->post->id) }}">
                                @csrf
                                <button class="btn btn-sm btn-rc">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Revive Post
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>

            @if($req->admin_reply)
                <div class="small text-muted mb-2">
                    <i class="bi bi-reply me-1"></i><strong>Admin Reply:</strong> {{ $req->admin_reply }}
                </div>
            @endif

            @if($req->status === 'open')
                <form method="POST" action="{{ route('admin.help.resolve', $req) }}" class="row g-2 align-items-center">
                    @csrf
                    <div class="col-md-9">
                        <input type="text" name="admin_reply" class="form-control form-control-sm"
                               placeholder="Write a reply to notify the user...">
                    </div>
                    <div class="col-md-3 d-grid">
                        <button type="submit" class="btn btn-sm btn-rc">
                            <i class="bi bi-check-lg me-1"></i>Reply &amp; Resolve
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@empty
    <div class="card p-5 text-center text-muted">
        <div class="text-rc mb-2" style="font-size:2.5rem;"><i class="bi bi-life-preserver"></i></div>
        <p class="mb-0">No {{ $status === 'all' ? '' : $status }} help requests found.</p>
    </div>
@endforelse

<div class="mt-3">{{ $helpRequests->links() }}</div>
@endsection
