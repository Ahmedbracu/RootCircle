@extends('layouts.app')
@section('title', $healthCase->title)

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('health-cases.index') }}" class="text-rc">Health Cases</a></li>
        <li class="breadcrumb-item active">{{ Str::limit($healthCase->title, 40) }}</li>
    </ol>
</nav>

<div class="row g-4">
    {{-- Left column: Case summary & owner actions --}}
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header-rc p-3 d-flex justify-content-between align-items-center">
                <span class="text-white fw-bold"><i class="bi bi-heart-pulse me-2"></i>Health Case</span>
                @if($healthCase->status === 'open')
                    <span class="badge bg-warning text-dark">Open</span>
                @else
                    <span class="badge bg-light text-success"><i class="bi bi-check-circle-fill me-1"></i>Resolved</span>
                @endif
            </div>
            <div class="card-body p-4">
                <h5 class="fw-bold text-rc mb-2">{{ $healthCase->title }}</h5>

                <div class="d-flex align-items-center gap-2 mb-3">
                    @if($healthCase->user->profile_picture)
                        <img src="{{ '/' . $healthCase->user->profile_picture }}" class="avatar-sm" alt="avatar">
                    @else
                        <div class="avatar-sm bg-rc-light d-flex align-items-center justify-content-center"><i class="bi bi-flower1 text-rc"></i></div>
                    @endif
                    <div class="small">
                        <a href="{{ route('users.profile', $healthCase->user) }}" class="fw-semibold text-rc text-decoration-none">
                            {{ $healthCase->user->name }}
                        </a>
                        @if($healthCase->user->nurseryProfile?->verified)
                            <i class="bi bi-patch-check-fill text-success" title="Verified Nursery"></i>
                        @endif
                        <div class="text-muted">Reported {{ $healthCase->created_at->diffForHumans() }}</div>
                    </div>
                </div>

                @if($healthCase->plant)
                    <div class="p-3 bg-rc-light rounded-3 mb-3">
                        <div class="small text-muted mb-1">Affected Plant</div>
                        <div class="d-flex align-items-center gap-2">
                            @if($healthCase->plant->photo_url)
                                <img src="{{ '/' . $healthCase->plant->photo_url }}"
                                     class="rounded-circle flex-shrink-0"
                                     style="width:42px; height:42px; object-fit:cover;" alt="{{ $healthCase->plant->name }}">
                            @else
                                <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width:42px; height:42px;"><i class="bi bi-flower3 text-rc"></i></div>
                            @endif
                            <div class="overflow-hidden">
                                <div class="fw-bold text-rc text-truncate">{{ $healthCase->plant->name }}</div>
                                @if($healthCase->plant->species)
                                    <div class="small text-muted fst-italic text-truncate">{{ $healthCase->plant->species }}</div>
                                @endif
                            </div>
                        </div>
                        @if($isOwner)
                            <a href="{{ route('plants.show', $healthCase->plant) }}" class="btn btn-rc btn-sm w-100 mt-2">
                                Open Plant Page →
                            </a>
                        @endif
                    </div>
                @endif

                <h6 class="fw-bold text-rc mb-1"><i class="bi bi-clipboard2-pulse me-1"></i>Reported Symptoms</h6>
                <p class="small mb-3" style="white-space:pre-line;">{{ $healthCase->symptoms }}</p>

                <ul class="list-unstyled small text-muted mb-3">
                    <li class="mb-1"><i class="bi bi-camera text-rc me-2"></i>{{ $healthCase->updates->count() }} progress {{ Str::plural('update', $healthCase->updates->count()) }}</li>
                    <li><i class="bi bi-chat-dots text-rc me-2"></i>{{ $healthCase->replies->count() }} advice {{ Str::plural('reply', $healthCase->replies->count()) }}</li>
                </ul>

                @if($isOwner || auth()->user()?->role === 'admin')
                    <div class="d-grid gap-2">
                        @if($isOwner)
                            <form method="POST" action="{{ route('health-cases.status', $healthCase) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $healthCase->status === 'open' ? 'resolved' : 'open' }}">
                                <button type="submit" class="btn {{ $healthCase->status === 'open' ? 'btn-success' : 'btn-outline-warning' }} btn-sm w-100">
                                    @if($healthCase->status === 'open')
                                        <i class="bi bi-check-circle me-1"></i>Mark as Resolved
                                    @else
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reopen Case
                                    @endif
                                </button>
                            </form>
                            <a href="{{ route('health-cases.edit', $healthCase) }}" class="btn btn-rc btn-sm">
                                <i class="bi bi-pencil me-1"></i>Edit Case
                            </a>
                        @endif
                        <form method="POST" action="{{ route('health-cases.destroy', $healthCase) }}"
                              onsubmit="return confirm('Delete this health case and all updates/replies?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                <i class="bi bi-trash me-1"></i>Delete Case
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Right column: Updates timeline + Community advice replies --}}
    <div class="col-lg-8">
        {{-- Add Progress Update (Owner only) --}}
        @if($isOwner)
            <div class="card mb-4">
                <div class="card-header-rc p-3">
                    <h6 class="mb-0 text-white fw-bold"><i class="bi bi-camera me-2"></i>Add Progress Update</h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('health-cases.updates.store', $healthCase) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label for="update_photo" class="form-label fw-semibold">Photo <span class="text-muted small">(optional)</span></label>
                                <input type="file" id="update_photo" name="photo"
                                       class="form-control @error('photo') is-invalid @enderror"
                                       accept="image/jpeg,image/png,image/webp">
                                @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-7">
                                <label for="update_note" class="form-label fw-semibold">Update Note</label>
                                <textarea id="update_note" name="note" rows="2"
                                          class="form-control @error('note') is-invalid @enderror"
                                          placeholder="What treatment did you try? Any improvement?">{{ old('note') }}</textarea>
                                @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-rc btn-sm">
                                    <i class="bi bi-plus-circle me-1"></i>Post Update
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Updates Timeline --}}
        <h5 class="fw-bold text-rc mb-3">
            <i class="bi bi-clock-history me-2"></i>Progress Updates
            <span class="badge bg-rc-light text-rc ms-1" style="font-size:.8rem;">{{ $healthCase->updates->count() }}</span>
        </h5>

        @if($healthCase->updates->isEmpty())
            <div class="card mb-5">
                <div class="card-body text-center py-4">
                    <div style="font-size:2rem;"><i class="bi bi-camera text-rc"></i></div>
                    <p class="text-muted small mt-2 mb-0">No progress updates posted yet.</p>
                </div>
            </div>
        @else
            <div class="position-relative ps-4 mb-5" style="border-left: 3px solid #52b788;">
                @foreach($healthCase->updates as $update)
                    <div class="mb-3 position-relative">
                        <div class="position-absolute bg-white rounded-circle border border-2 d-flex align-items-center justify-content-center"
                             style="width:28px; height:28px; left:-41px; top:8px; border-color:#52b788 !important; font-size:.8rem;">
                            <i class="bi {{ $update->photo_url ? 'bi-camera' : 'bi-journal-text' }} text-rc"></i>
                        </div>
                        <div class="card">
                            @if($update->photo_url)
                                <img src="{{ '/' . $update->photo_url }}" class="card-img-top"
                                     style="max-height:300px; object-fit:cover; border-radius:12px 12px 0 0;" alt="Health update photo">
                            @endif
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <small class="text-muted">
                                        <i class="bi bi-calendar2-check text-rc me-1"></i>
                                        {{ $update->created_at->format('d M Y, h:i A') }}
                                        ({{ $update->created_at->diffForHumans() }})
                                    </small>
                                    @if($isOwner || auth()->user()?->role === 'admin')
                                        <form method="POST" action="{{ route('health-cases.updates.destroy', [$healthCase, $update]) }}"
                                              onsubmit="return confirm('Remove this update?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                                <i class="bi bi-trash" style="font-size:.8rem;"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                                @if($update->note)
                                    <p class="small mb-0 mt-2" style="white-space:pre-line;">{{ $update->note }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Community Advice & Replies --}}
        <h5 class="fw-bold text-rc mb-3">
            <i class="bi bi-chat-dots me-2"></i>Advice & Discussion
            <span class="badge bg-rc-light text-rc ms-1" style="font-size:.8rem;">{{ $healthCase->replies->count() }}</span>
        </h5>

        <div class="card mb-4">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('health-cases.replies.store', $healthCase) }}">
                    @csrf
                    <label for="reply_body" class="form-label fw-semibold">Share Advice or Diagnosis</label>
                    <textarea id="reply_body" name="body" rows="3"
                              class="form-control mb-3 @error('body') is-invalid @enderror"
                              placeholder="Suggest possible causes, treatments, watering adjustments, or pest control tips..." required>{{ old('body') }}</textarea>
                    @error('body')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                    <button type="submit" class="btn btn-rc">
                        <i class="bi bi-send me-1"></i>Post Advice
                    </button>
                </form>
            </div>
        </div>

        @if($healthCase->replies->isEmpty())
            <div class="card">
                <div class="card-body text-center py-4">
                    <div style="font-size:2rem;"><i class="bi bi-chat-dots text-rc"></i></div>
                    <p class="text-muted small mt-2 mb-0">No replies yet. Help out by sharing your plant care advice above!</p>
                </div>
            </div>
        @else
            <div class="d-flex flex-column gap-3">
                @foreach($healthCase->replies as $reply)
                    @php
                        $replyIsVerifiedNursery = $reply->user->nurseryProfile?->verified;
                    @endphp
                    <div class="card {{ $replyIsVerifiedNursery ? 'border-success border-1' : '' }}">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    @if($reply->user->profile_picture)
                                        <img src="{{ '/' . $reply->user->profile_picture }}" class="avatar-sm" alt="avatar">
                                    @else
                                        <div class="avatar-sm bg-rc-light d-flex align-items-center justify-content-center"><i class="bi bi-flower2 text-rc"></i></div>
                                    @endif
                                    <div>
                                        <a href="{{ route('users.profile', $reply->user) }}" class="fw-bold text-rc text-decoration-none">
                                            {{ $reply->user->name }}
                                        </a>
                                        @if($replyIsVerifiedNursery)
                                            <a href="{{ route('nurseries.show', $reply->user->nurseryProfile) }}"
                                               class="badge bg-success text-decoration-none ms-1">
                                                <i class="bi bi-patch-check-fill me-1"></i>Verified Nursery
                                            </a>
                                        @endif
                                        @if($reply->user_id === $healthCase->user_id)
                                            <span class="badge bg-rc-light text-rc ms-1">Author</span>
                                        @endif
                                        <div class="small text-muted">{{ $reply->created_at->diffForHumans() }}</div>
                                    </div>
                                </div>

                                @if($reply->user_id === auth()->id() || $isOwner || auth()->user()?->role === 'admin')
                                    <form method="POST" action="{{ route('health-cases.replies.destroy', [$healthCase, $reply]) }}"
                                          onsubmit="return confirm('Delete this reply?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                            <i class="bi bi-trash" style="font-size:.8rem;"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <p class="mb-0 small" style="white-space:pre-line;">{{ $reply->body }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
