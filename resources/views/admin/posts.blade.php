@extends('layouts.app')
@section('title', 'Manage Posts')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-rc mb-0"><i class="bi bi-images me-2"></i>Manage Posts</h3>
        <p class="text-muted mb-0">
            {{ $counts['active'] }} active &middot; {{ $counts['removed'] }} removed
        </p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-sm">← Back</a>
</div>

{{-- Tabs --}}
<ul class="nav nav-pills mb-4 gap-2">
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'active' ? 'active' : 'text-rc border' }}"
           style="{{ $tab === 'active' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.posts', ['tab' => 'active']) }}">
            Active Posts <span class="badge bg-light text-dark ms-1">{{ $counts['active'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'removed' ? 'active' : 'text-rc border' }}"
           style="{{ $tab === 'removed' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.posts', ['tab' => 'removed']) }}">
            Removed Posts <span class="badge bg-danger ms-1">{{ $counts['removed'] }}</span>
        </a>
    </li>
</ul>

<div class="row g-3">
    @forelse($posts as $post)
    <div class="col-md-4">
        <div class="card h-100 {{ $tab === 'removed' ? 'border border-danger-subtle' : '' }}">
            @if($post->image_url)
                <img src="{{ chr(47) . $post->image_url }}"
                     class="card-img-top" style="height:180px; object-fit:cover; {{ $tab === 'removed' ? 'opacity:.65;' : '' }}" alt="post">
            @endif
            <div class="card-body d-flex flex-column">
                <p class="card-text flex-grow-1 small">{{ Str::limit($post->caption, 80) }}</p>
                <div class="text-muted small mb-2">
                    <i class="bi bi-person me-1"></i>{{ $post->user?->name ?? 'Deleted user' }}<br>
                    <i class="bi bi-clock me-1"></i>
                    @if($tab === 'removed')
                        Removed {{ $post->deleted_at?->diffForHumans() }}
                    @else
                        {{ $post->created_at->diffForHumans() }}
                    @endif
                </div>

                @if($tab === 'active')
                    <form method="POST" action="{{ route('admin.posts.delete', $post) }}"
                          onsubmit="return confirm('Remove this post? The author will be notified and can appeal via Ask Help.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger w-100">
                            <i class="bi bi-trash me-1"></i>Remove Post
                        </button>
                    </form>
                @else
                    <div class="d-grid gap-2">
                        <form method="POST" action="{{ route('admin.posts.restore', $post->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-rc w-100">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Revive Post
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.posts.force-delete', $post->id) }}"
                              onsubmit="return confirm('Permanently delete this post and its image? This cannot be undone.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger w-100">
                                <i class="bi bi-x-circle me-1"></i>Delete Permanently
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
    @empty
    <div class="col-12 text-center py-5 text-muted">
        {{ $tab === 'removed' ? 'No removed posts.' : 'No posts yet.' }}
    </div>
    @endforelse
</div>

<div class="mt-4">{{ $posts->links() }}</div>
@endsection
