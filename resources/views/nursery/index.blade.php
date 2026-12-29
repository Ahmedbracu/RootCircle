@extends('layouts.app')
@section('title', 'Nursery Directory')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-rc mb-0"><i class="bi bi-shop me-2"></i>Nurseries & Reviews</h3>
        <p class="text-muted small mb-0">Discover local nurseries, check verification status, and read community reviews.</p>
    </div>
    <div class="d-flex gap-2">
        @if(auth()->user()?->role !== 'admin')
            @if($myNursery)
                <a href="{{ route('nursery.manage') }}" class="btn btn-rc">
                    <i class="bi bi-gear me-1"></i>Manage My Nursery
                </a>
            @else
                <a href="{{ route('nursery.apply') }}" class="btn btn-rc">
                    <i class="bi bi-plus-circle me-1"></i>Register a Nursery
                </a>
            @endif
        @endif
    </div>
</div>

{{-- Search & Filters --}}
<div class="card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('nurseries.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Search</label>
                <input type="text" name="q" value="{{ $query }}" class="form-control"
                       placeholder="Search by nursery name, location, or description...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Verification</label>
                <select name="status" class="form-select">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Nurseries</option>
                    <option value="verified" {{ $status === 'verified' ? 'selected' : '' }}>Verified Only</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending Verification</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Sort By</label>
                <select name="sort" class="form-select">
                    <option value="top_rated" {{ $sort === 'top_rated' ? 'selected' : '' }}>Top Rated</option>
                    <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Newest</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-rc w-100">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
                @if($query !== '' || $status !== 'all' || $sort !== 'top_rated')
                    <a href="{{ route('nurseries.index') }}" class="btn btn-outline-secondary" title="Clear filters">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

@if($nurseries->isEmpty())
    <div class="card">
        <div class="card-body text-center py-5">
            <div style="font-size:3rem;"><i class="bi bi-shop text-rc"></i></div>
            <h5 class="fw-bold text-rc mt-2">No nurseries found</h5>
            <p class="text-muted mb-3">Try adjusting your search or register the first nursery on RootCircle.</p>
            @if(auth()->user()?->role !== 'admin' && !$myNursery)
                <a href="{{ route('nursery.apply') }}" class="btn btn-rc">
                    <i class="bi bi-plus-circle me-1"></i>Register a Nursery
                </a>
            @endif
        </div>
    </div>
@else
    <div class="row g-4">
        @foreach($nurseries as $nursery)
            @php
                $avg = $nursery->reviews_avg_rating ? round((float) $nursery->reviews_avg_rating, 1) : 0;
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 d-flex flex-column">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h5 class="fw-bold text-rc mb-0">
                                <a href="{{ route('nurseries.show', $nursery) }}" class="text-decoration-none text-rc">
                                    {{ $nursery->nursery_name }}
                                </a>
                            </h5>
                            @if($nursery->verified)
                                <span class="badge bg-success flex-shrink-0">
                                    <i class="bi bi-patch-check-fill me-1"></i>Verified
                                </span>
                            @else
                                <span class="badge bg-warning text-dark flex-shrink-0">Pending</span>
                            @endif
                        </div>

                        <div class="mb-2">
                            @if($nursery->reviews_count > 0)
                                <span class="text-warning">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="bi bi-star{{ $i <= round($avg) ? '-fill' : '' }}"></i>
                                    @endfor
                                </span>
                                <span class="fw-semibold small ms-1">{{ number_format($avg, 1) }}</span>
                                <span class="text-muted small">({{ $nursery->reviews_count }} {{ Str::plural('review', $nursery->reviews_count) }})</span>
                            @else
                                <span class="text-muted small"><i class="bi bi-star me-1"></i>No reviews yet</span>
                            @endif
                        </div>

                        @if($nursery->address)
                            <p class="small text-muted mb-2">
                                <i class="bi bi-geo-alt text-rc me-1"></i>{{ Str::limit($nursery->address, 70) }}
                            </p>
                        @endif

                        <p class="small text-muted flex-grow-1 mb-3">
                            {{ $nursery->description ? Str::limit($nursery->description, 110) : 'No description provided yet.' }}
                        </p>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-auto">
                            <small class="text-muted">
                                By <a href="{{ route('users.profile', $nursery->user) }}" class="text-rc text-decoration-none fw-semibold">{{ $nursery->user->name }}</a>
                            </small>
                            <a href="{{ route('nurseries.show', $nursery) }}" class="btn btn-rc btn-sm">
                                View & Reviews →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $nurseries->links() }}
    </div>
@endif
@endsection
