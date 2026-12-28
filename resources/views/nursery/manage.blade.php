@extends('layouts.app')
@section('title', 'Manage My Nursery')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-rc mb-0"><i class="bi bi-shop me-2"></i>Manage My Nursery</h3>
        <p class="text-muted small mb-0">Update your business profile, track verification status, and view customer feedback.</p>
    </div>
    <div class="d-flex gap-2">
        @if($nursery)
            <a href="{{ route('nurseries.show', $nursery) }}" class="btn btn-rc-outline">
                <i class="bi bi-eye me-1"></i>View Public Page
            </a>
        @endif
        <a href="{{ route('nurseries.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-grid me-1"></i>All Nurseries
        </a>
    </div>
</div>

<div class="row g-4">
    {{-- Business info form --}}
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header-rc p-3">
                <h6 class="mb-0 text-white fw-bold">
                    <i class="bi bi-building me-2"></i>Business Information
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

                <form method="POST" action="{{ route('nursery.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="nursery_name" class="form-label fw-semibold">Nursery Name <span class="text-danger">*</span></label>
                        <input type="text" id="nursery_name" name="nursery_name"
                               value="{{ old('nursery_name', $nursery?->nursery_name) }}"
                               class="form-control @error('nursery_name') is-invalid @enderror"
                               placeholder="e.g. GreenLeaf Botanicals" required>
                        @error('nursery_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label fw-semibold">Business Address <span class="text-danger">*</span></label>
                        <textarea id="address" name="address" rows="2"
                                  class="form-control @error('address') is-invalid @enderror"
                                  placeholder="Full street address, city, and directions..." required>{{ old('address', $nursery?->address) }}</textarea>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Description <span class="text-muted small">(optional)</span></label>
                        <textarea id="description" name="description" rows="4"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="Share your specialties, opening hours, plant care services, or delivery options...">{{ old('description', $nursery?->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <button type="submit" class="btn btn-rc">
                        <i class="bi bi-check2-circle me-1"></i>{{ $nursery ? 'Save Changes' : 'Create Profile & Request Verification' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Verification status & Ratings summary --}}
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-body p-4">
                <h6 class="fw-bold text-rc mb-3"><i class="bi bi-shield-check me-2"></i>Verification Status</h6>

                @if(!$nursery)
                    <div class="alert alert-secondary mb-0">
                        <i class="bi bi-info-circle me-2"></i>
                        Not registered yet. Complete the business information form to submit a verification request.
                    </div>
                @elseif($nursery->verified)
                    <div class="alert alert-success mb-0">
                        <div class="fw-bold">
                            <i class="bi bi-patch-check-fill me-1"></i>Verified Nursery
                        </div>
                        @if($nursery->verified_at)
                            <div class="small mt-1">Verified on {{ $nursery->verified_at->format('d M Y') }}.</div>
                        @endif
                        <div class="small mt-1">Updating your business details will keep your verified badge intact.</div>
                    </div>
                @else
                    <div class="alert alert-warning mb-3">
                        <div class="fw-bold">
                            <i class="bi bi-hourglass-split me-1"></i>Pending Admin Review
                        </div>
                        <div class="small mt-1">
                            Submitted {{ $nursery->created_at->diffForHumans() }}. An admin will verify your nursery after reviewing your business details.
                        </div>
                    </div>
                    <form method="POST" action="{{ route('nursery.verify-request') }}">
                        @csrf
                        <button type="submit" class="btn btn-rc-outline btn-sm w-100">
                            <i class="bi bi-send me-1"></i>Ping / Resubmit Verification Request
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if($nursery)
            <div class="card">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-rc mb-0"><i class="bi bi-star-fill text-warning me-2"></i>Customer Feedback</h6>
                        <a href="{{ route('nurseries.show', $nursery) }}" class="small text-rc text-decoration-none">See all →</a>
                    </div>

                    <div class="row text-center g-2 mb-3">
                        <div class="col-6">
                            <div class="p-3 bg-rc-light rounded-3">
                                <div class="fs-3 fw-bold text-rc">{{ number_format($averageRating, 1) }}</div>
                                <div class="small text-muted">Avg Rating</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-rc-light rounded-3">
                                <div class="fs-3 fw-bold text-rc">{{ $reviewCount }}</div>
                                <div class="small text-muted">{{ Str::plural('Review', $reviewCount) }}</div>
                            </div>
                        </div>
                    </div>

                    @if($reviews->isNotEmpty())
                        <hr>
                        @foreach($reviews->take(3) as $review)
                            <div class="{{ !$loop->last ? 'mb-3 pb-3 border-bottom' : '' }}">
                                <div class="d-flex justify-content-between align-items-center small">
                                    <span class="fw-semibold text-rc">{{ $review->reviewer->name }}</span>
                                    <span class="text-warning">
                                        @for($i = 1; $i <= 5; $i++)
                                            <i class="bi bi-star{{ $i <= $review->rating ? '-fill' : '' }}"></i>
                                        @endfor
                                    </span>
                                </div>
                                @if($review->body)
                                    <p class="small text-muted mb-0 mt-1">{{ Str::limit($review->body, 100) }}</p>
                                @endif
                            </div>
                        @endforeach
                    @else
                        <p class="small text-muted text-center mb-0">No reviews yet.</p>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
