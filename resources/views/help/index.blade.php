@extends('layouts.app')
@section('title', 'Ask Help')

@section('content')
<div class="row justify-content-center g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header-rc p-3">
                <h5 class="mb-0 text-white fw-bold">
                    <i class="bi bi-life-preserver me-2"></i>Ask Help
                </h5>
            </div>
            <div class="card-body p-4">
                <p class="text-muted small mb-3">
                    Have a question, account issue, or want an admin to review a removed post? Send us a message below.
                </p>

                <form method="POST" action="{{ route('help.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="subject" class="form-label fw-semibold">Subject *</label>
                        <input id="subject" type="text" name="subject" value="{{ old('subject') }}"
                               class="form-control @error('subject') is-invalid @enderror"
                               placeholder="e.g. Request to review my removed post" required maxlength="255">
                        @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @if($removedPosts->isNotEmpty())
                        <div class="mb-3">
                            <label for="post_id" class="form-label fw-semibold">Related Removed Post (optional)</label>
                            <select id="post_id" name="post_id" class="form-select">
                                <option value="">None / General issue</option>
                                @foreach($removedPosts as $removedPost)
                                    <option value="{{ $removedPost->id }}" {{ old('post_id') == $removedPost->id ? 'selected' : '' }}>
                                        Post #{{ $removedPost->id }} — {{ Str::limit($removedPost->caption, 45) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="message" class="form-label fw-semibold">Message *</label>
                        <textarea id="message" name="message" rows="4"
                                  class="form-control @error('message') is-invalid @enderror"
                                  placeholder="Describe your issue or why your post should be revived..."
                                  required maxlength="2000">{{ old('message') }}</textarea>
                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <button type="submit" class="btn btn-rc w-100">
                        <i class="bi bi-send me-1"></i>Send Help Request
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <h5 class="fw-bold text-rc mb-3">
            <i class="bi bi-inbox me-2"></i>My Help Requests
        </h5>

        @forelse($requests as $req)
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <h6 class="fw-bold mb-0">{{ $req->subject }}</h6>
                        <span class="badge bg-{{ $req->status === 'resolved' ? 'success' : 'warning text-dark' }}">
                            {{ ucfirst($req->status) }}
                        </span>
                    </div>

                    <p class="small text-muted mb-2">{{ $req->message }}</p>

                    @if($req->post)
                        <div class="p-2 bg-light rounded small mb-2 d-flex align-items-center gap-2">
                            @if($req->post->image_url)
                                <img src="{{ chr(47) . $req->post->image_url }}"
                                     style="width:44px; height:44px; object-fit:cover; border-radius:6px;" alt="post">
                            @endif
                            <div>
                                <div class="fw-semibold">
                                    Post #{{ $req->post->id }}
                                    @if($req->post->trashed())
                                        <span class="badge bg-danger ms-1">Removed</span>
                                    @else
                                        <span class="badge bg-success ms-1">Active</span>
                                    @endif
                                </div>
                                <div class="text-muted">{{ Str::limit($req->post->caption, 70) }}</div>
                            </div>
                        </div>
                    @endif

                    @if($req->admin_reply)
                        <div class="p-2 rounded bg-rc-light small mt-2">
                            <div class="fw-semibold text-rc">
                                <i class="bi bi-shield-check me-1"></i>Admin Reply:
                            </div>
                            <div>{{ $req->admin_reply }}</div>
                        </div>
                    @endif

                    <div class="text-muted mt-2" style="font-size:.75rem;">
                        Submitted {{ $req->created_at->diffForHumans() }}
                        @if($req->resolved_at)
                            &middot; Resolved {{ $req->resolved_at->diffForHumans() }}
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="card p-5 text-center text-muted">
                <div class="text-rc mb-2" style="font-size:2.2rem;"><i class="bi bi-chat-square-text"></i></div>
                <p class="mb-0">You haven't submitted any help requests yet.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
