@extends('layouts.app')
@section('title', 'Plant Marketplace')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-rc mb-0"><i class="bi bi-shop me-2"></i>Plant Marketplace</h3>
        <p class="text-muted mb-0">Buy, exchange, or adopt plants and seeds from the community.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('listings.mine') }}" class="btn btn-rc-outline btn-sm">
            <i class="bi bi-tag me-1"></i>My Listings
        </a>
        <a href="{{ route('exchanges.index') }}" class="btn btn-rc-outline btn-sm">
            <i class="bi bi-arrow-left-right me-1"></i>Exchanges
        </a>
        <a href="{{ route('adoptions.index') }}" class="btn btn-rc-outline btn-sm">
            <i class="bi bi-heart me-1"></i>Adoptions
        </a>
        <a href="{{ route('listings.create', ['type' => in_array($type, ['sale', 'exchange', 'adoption']) ? $type : 'sale']) }}" class="btn btn-rc btn-sm">
            <i class="bi bi-plus-circle me-1"></i>New Listing
        </a>
    </div>
</div>

{{-- Filter bar --}}
<div class="card p-3 mb-4">
    <form method="GET" action="{{ route('listings.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="q" class="form-label small fw-semibold text-muted mb-1">Search</label>
            <input type="text" id="q" name="q" value="{{ $query }}" class="form-control"
                   placeholder="Search plants, seeds, descriptions…">
        </div>
        <div class="col-6 col-md-3">
            <label for="type" class="form-label small fw-semibold text-muted mb-1">Type</label>
            <select id="type" name="type" class="form-select">
                <option value="all" {{ $type === 'all' ? 'selected' : '' }}>All Listings</option>
                <option value="sale" {{ $type === 'sale' ? 'selected' : '' }}>For Sale</option>
                <option value="exchange" {{ $type === 'exchange' ? 'selected' : '' }}>For Exchange</option>
                <option value="adoption" {{ $type === 'adoption' ? 'selected' : '' }}>For Adoption</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="status" class="form-label small fw-semibold text-muted mb-1">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
                <option value="available" {{ $status === 'available' ? 'selected' : '' }}>Available</option>
                <option value="reserved" {{ $status === 'reserved' ? 'selected' : '' }}>Reserved</option>
                <option value="sold" {{ $status === 'sold' ? 'selected' : '' }}>Sold</option>
                <option value="exchanged" {{ $status === 'exchanged' ? 'selected' : '' }}>Exchanged</option>
                <option value="adopted" {{ $status === 'adopted' ? 'selected' : '' }}>Adopted</option>
                <option value="closed" {{ $status === 'closed' ? 'selected' : '' }}>Closed</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-rc w-100">
                <i class="bi bi-funnel me-1"></i>Filter
            </button>
            @if($query !== '' || $type !== 'all' || $status !== 'all')
                <a href="{{ route('listings.index') }}" class="btn btn-outline-secondary" title="Clear filters">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Quick type tabs --}}
<ul class="nav nav-pills mb-4 gap-2">
    @foreach(['all' => 'All', 'sale' => 'For Sale', 'exchange' => 'Exchange', 'adoption' => 'Adoption'] as $tabKey => $tabLabel)
        <li class="nav-item">
            <a class="nav-link {{ $type === $tabKey ? 'active bg-success' : 'bg-white text-dark border' }}"
               href="{{ route('listings.index', array_filter(['type' => $tabKey, 'status' => $status !== 'all' ? $status : null, 'q' => $query !== '' ? $query : null])) }}">
                {{ $tabLabel }}
            </a>
        </li>
    @endforeach
</ul>

@if($listings->isEmpty())
    <div class="card text-center py-5">
        <div style="font-size:4rem;"><i class="bi bi-flower2 text-rc"></i></div>
        <h5 class="text-muted mt-3">No listings found</h5>
        <p class="text-muted mb-3">
            @if($query !== '' || $type !== 'all' || $status !== 'all')
                Try adjusting your filters or create a new listing.
            @else
                Be the first to share a plant or seed listing with the community!
            @endif
        </p>
        <div>
            <a href="{{ route('listings.create') }}" class="btn btn-rc">
                <i class="bi bi-plus-circle me-1"></i>Create First Listing
            </a>
        </div>
    </div>
@else
    <div class="row g-4">
        @foreach($listings as $listing)
            @php
                $cover = $listing->images->first();
                $typeBadge = match($listing->type) {
                    'sale' => ['class' => 'bg-success', 'label' => 'For Sale'],
                    'exchange' => ['class' => 'bg-primary', 'label' => 'Exchange'],
                    'adoption' => ['class' => 'bg-warning text-dark', 'label' => 'Adoption'],
                    default => ['class' => 'bg-secondary', 'label' => ucfirst($listing->type)],
                };
                $statusClass = $listing->status === 'available' ? 'bg-rc-light text-rc' : 'bg-secondary-subtle text-secondary';
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 overflow-hidden">
                    <a href="{{ route('listings.show', $listing) }}" class="text-decoration-none">
                        @if($cover)
                            <img src="{{ chr(47) . $cover->image_url }}"
                                 class="card-img-top"
                                 style="height:220px; object-fit:cover;"
                                 alt="{{ $listing->title }}">
                        @else
                            <div class="d-flex align-items-center justify-content-center bg-rc-light"
                                 style="height:220px; font-size:3.5rem;">
                                <i class="bi {{ $listing->type === 'adoption' ? 'bi-house-heart' : ($listing->type === 'exchange' ? 'bi-arrow-left-right' : 'bi-bag') }} text-rc"></i>
                            </div>
                        @endif
                    </a>

                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="badge {{ $typeBadge['class'] }}">{{ $typeBadge['label'] }}</span>
                            <span class="badge {{ $statusClass }}">{{ ucfirst($listing->status) }}</span>
                        </div>

                        <h5 class="card-title mb-1">
                            <a href="{{ route('listings.show', $listing) }}" class="text-decoration-none text-dark fw-bold">
                                {{ $listing->title }}
                            </a>
                        </h5>

                        @if($listing->type === 'sale')
                            <div class="fw-bold text-rc fs-5 mb-2">
                                @if(!is_null($listing->price))
                                    ${{ number_format((float) $listing->price, 2) }}
                                @else
                                    Contact for price
                                @endif
                            </div>
                        @endif

                        @if($listing->description)
                            <p class="card-text text-muted small flex-grow-1">
                                {{ \Illuminate\Support\Str::limit($listing->description, 110) }}
                            </p>
                        @else
                            <div class="flex-grow-1"></div>
                        @endif

                        <div class="d-flex align-items-center justify-content-between pt-2 mt-2 border-top">
                            <a href="{{ route('users.profile', $listing->user) }}"
                               class="d-flex align-items-center gap-2 text-decoration-none text-muted small">
                                @if($listing->user->profile_picture)
                                    <img src="{{ chr(47) . $listing->user->profile_picture }}"
                                         class="rounded-circle"
                                         style="width:26px; height:26px; object-fit:cover;"
                                         alt="{{ $listing->user->name }}">
                                @else
                                    <i class="bi bi-person-circle fs-6"></i>
                                @endif
                                <span>{{ $listing->user->name }}</span>
                            </a>

                            <div class="d-flex align-items-center gap-2">
                                @if($listing->type === 'exchange')
                                    <span class="small text-muted" title="Exchange offers">
                                        <i class="bi bi-arrow-left-right"></i> {{ $listing->exchange_requests_count }}
                                    </span>
                                @elseif($listing->type === 'adoption')
                                    <span class="small text-muted" title="Adoption requests">
                                        <i class="bi bi-heart"></i> {{ $listing->adoption_requests_count }}
                                    </span>
                                @endif
                                <a href="{{ route('listings.show', $listing) }}" class="btn btn-rc btn-sm">View</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="d-flex justify-content-center mt-4">
        {{ $listings->links() }}
    </div>
@endif
@endsection
