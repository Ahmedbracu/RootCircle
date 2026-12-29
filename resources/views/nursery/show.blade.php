@extends('layouts.app')
@section('title', $nursery->nursery_name)

@push('styles')
<style>
    .star-rating-input { display: inline-flex; flex-direction: row-reverse; gap: 4px; }
    .star-rating-input input { display: none; }
    .star-rating-input label { font-size: 1.75rem; color: #ced4da; cursor: pointer; transition: color .15s; }
    .star-rating-input label:hover,
    .star-rating-input label:hover ~ label,
    .star-rating-input input:checked ~ label { color: #f59e0b; }
</style>
@endpush

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('nurseries.index') }}" class="text-rc">Nurseries</a></li>
        <li class="breadcrumb-item active">{{ $nursery->nursery_name }}</li>
    </ol>
</nav>

<div class="row g-4">
    {{-- Left column: Nursery profile info & rating breakdown --}}
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header-rc p-4">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="fs-2"><i class="bi bi-shop text-rc"></i></span>
                    <div>
                        <h4 class="text-white fw-bold mb-0">{{ $nursery->nursery_name }}</h4>
                        @if($nursery->verified)
                            <span class="badge bg-light text-success mt-1">
                                <i class="bi bi-patch-check-fill me-1"></i>Verified Nursery
                            </span>
                        @else
                            <span class="badge bg-warning text-dark mt-1">
                                <i class="bi bi-hourglass-split me-1"></i>Pending Verification
                            </span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card-body p-4">
                <h6 class="fw-bold text-rc mb-1"><i class="bi bi-geo-alt me-1"></i>Location</h6>
                <p class="text-muted small mb-3">{{ $nursery->address ?: 'No address listed.' }}</p>

                <h6 class="fw-bold text-rc mb-1"><i class="bi bi-info-circle me-1"></i>About</h6>
                <p class="text-muted small mb-3">{{ $nursery->description ?: 'No description provided yet.' }}</p>

                <ul class="list-unstyled small text-muted mb-3">
                    <li class="mb-1">
                        <i class="bi bi-person text-rc me-2"></i>
                        Owner: <a href="{{ route('users.profile', $nursery->user) }}" class="text-rc fw-semibold text-decoration-none">{{ $nursery->user->name }}</a>
                    </li>
                    @if($nursery->verified && $nursery->verified_at)
                        <li class="mb-1">
                            <i class="bi bi-patch-check text-success me-2"></i>
                            Verified {{ $nursery->verified_at->format('d M Y') }}
                        </li>
                    @endif
                    <li>
                        <i class="bi bi-clock text-rc me-2"></i>
                        Listed {{ $nursery->created_at->diffForHumans() }}
                    </li>
                </ul>

                @if($isOwner)
                    <a href="{{ route('nursery.manage') }}" class="btn btn-rc w-100">
                        <i class="bi bi-gear me-1"></i>Manage Business Info
                    </a>
                @endif
            </div>
        </div>

        {{-- Rating Summary --}}
        <div class="card">
            <div class="card-body p-4">
                <h6 class="fw-bold text-rc mb-3"><i class="bi bi-star-fill text-warning me-2"></i>Rating Summary</h6>
                <div class="text-center mb-3">
                    <div class="display-5 fw-bold text-rc">{{ number_format($averageRating, 1) }}</div>
                    <div class="text-warning fs-5">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="bi bi-star{{ $i <= round($averageRating) ? '-fill' : '' }}"></i>
                        @endfor
                    </div>
                    <div class="small text-muted">{{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}</div>
                </div>

                @foreach($ratingCounts as $star => $count)
                    @php $pct = $reviewCount > 0 ? round(($count / $reviewCount) * 100) : 0; @endphp
                    <div class="d-flex align-items-center gap-2 mb-1 small">
                        <span style="width:32px;" class="text-muted fw-semibold">{{ $star }} <i class="bi bi-star-fill text-warning"></i></span>
                        <div class="progress flex-grow-1" style="height:8px;">
                            <div class="progress-bar bg-warning" style="width: {{ $pct }}%;"></div>
                        </div>
                        <span style="width:28px;" class="text-end text-muted">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Right column: Review Form + Reviews List --}}
    <div class="col-lg-8">
        @if(!$isOwner)
            <div class="card mb-4">
                <div class="card-header-rc p-3">
                    <h6 class="mb-0 text-white fw-bold">
                        <i class="bi bi-pencil-square me-2"></i>
                        {{ $myReview ? 'Edit Your Review' : 'Write a Review' }}
                    </h6>
                </div>
                <div class="card-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST"
                          action="{{ $myReview ? route('nurseries.reviews.update', [$nursery, $myReview]) : route('nurseries.reviews.store', $nursery) }}">
                        @csrf
                        @if($myReview)
                            @method('PUT')
                        @endif

                        <div class="mb-3">
                            <label class="form-label fw-semibold d-block mb-1">Your Rating <span class="text-danger">*</span></label>
                            <div class="star-rating-input">
                                @php $selectedRating = (int) old('rating', $myReview?->rating ?? 5); @endphp
                                @for($star = 5; $star >= 1; $star--)
                                    <input type="radio" id="star{{ $star }}" name="rating" value="{{ $star }}"
                                           {{ $selectedRating === $star ? 'checked' : '' }} required>
                                    <label for="star{{ $star }}" title="{{ $star }} {{ Str::plural('star', $star) }}">
                                        <i class="bi bi-star-fill"></i>
                                    </label>
                                @endfor
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="review_body" class="form-label fw-semibold">Written Review <span class="text-muted small">(optional)</span></label>
                            <textarea id="review_body" name="body" rows="3"
                                      class="form-control @error('body') is-invalid @enderror"
                                      placeholder="Share your experience with plant quality, service, or communication...">{{ old('body', $myReview?->body) }}</textarea>
                            @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-rc">
                                <i class="bi bi-send me-1"></i>{{ $myReview ? 'Update Review' : 'Post Review' }}
                            </button>
                        </div>
                    </form>

                    @if($myReview)
                        <form method="POST" action="{{ route('nurseries.reviews.destroy', [$nursery, $myReview]) }}"
                              class="mt-2" onsubmit="return confirm('Delete your review?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-trash me-1"></i>Delete My Review
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        <h5 class="fw-bold text-rc mb-3">
            <i class="bi bi-chat-square-quote me-2"></i>Customer Reviews
            <span class="badge bg-rc-light text-rc ms-1" style="font-size:.8rem;">{{ $reviewCount }}</span>
        </h5>

        @if($reviews->isEmpty())
            <div class="card">
                <div class="card-body text-center py-5">
                    <div style="font-size:2.5rem;">⭐</div>
                    <p class="text-muted mt-2 mb-0">
                        {{ $isOwner ? 'No customer reviews yet. Share your nursery profile to start collecting feedback!' : 'No reviews yet. Be the first to rate this nursery!' }}
                    </p>
                </div>
            </div>
        @else
            <div class="d-flex flex-column gap-3">
                @foreach($reviews as $review)
                    <div class="card">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    @if($review->reviewer->profile_picture)
                                        <img src="{{ '/' . $review->reviewer->profile_picture }}" class="avatar-sm" alt="avatar">
                                    @else
                                        <div class="avatar-sm bg-rc-light d-flex align-items-center justify-content-center"><i class="bi bi-flower2 text-rc"></i></div>
                                    @endif
                                    <div>
                                        <a href="{{ route('users.profile', $review->reviewer) }}" class="fw-bold text-rc text-decoration-none">
                                            {{ $review->reviewer->name }}
                                        </a>
                                        <div class="small text-muted">{{ $review->created_at->diffForHumans() }}</div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-warning">
                                        @for($i = 1; $i <= 5; $i++)
                                            <i class="bi bi-star{{ $i <= $review->rating ? '-fill' : '' }}"></i>
                                        @endfor
                                    </span>
                                    @if($review->reviewer_id === auth()->id() || auth()->user()?->role === 'admin')
                                        <form method="POST" action="{{ route('nurseries.reviews.destroy', [$nursery, $review]) }}"
                                              onsubmit="return confirm('Delete this review?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete review">
                                                <i class="bi bi-trash" style="font-size:.8rem;"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            @if($review->body)
                                <p class="mb-0 mt-2">{{ $review->body }}</p>
                            @else
                                <p class="mb-0 mt-2 text-muted fst-italic small">No written comment provided.</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
