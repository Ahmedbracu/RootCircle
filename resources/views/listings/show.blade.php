@extends('layouts.app')
@section('title', $listing->title)

@section('content')
@php
    $typeBadge = match($listing->type) {
        'sale' => ['class' => 'bg-success', 'label' => 'For Sale'],
        'exchange' => ['class' => 'bg-primary', 'label' => 'Exchange'],
        'adoption' => ['class' => 'bg-warning text-dark', 'label' => 'Adoption / Rehoming'],
        default => ['class' => 'bg-secondary', 'label' => ucfirst($listing->type)],
    };
    $statusClass = $listing->status === 'available' ? 'bg-rc-light text-rc' : 'bg-secondary-subtle text-secondary';
@endphp

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="{{ route('listings.index', ['type' => in_array($listing->type, ['sale', 'exchange', 'adoption']) ? $listing->type : 'all']) }}"
       class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Marketplace
    </a>
    @if($isOwner)
        <div class="d-flex gap-2">
            <a href="{{ route('listings.edit', $listing) }}" class="btn btn-rc btn-sm">
                <i class="bi bi-pencil me-1"></i>Edit Listing
            </a>
            <form method="POST" action="{{ route('listings.destroy', $listing) }}"
                  onsubmit="return confirm('Delete this listing and all its photos & requests?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash me-1"></i>Delete
                </button>
            </form>
        </div>
    @endif
</div>

<div class="row g-4">
    {{-- Left column: Image gallery --}}
    <div class="col-lg-7">
        <div class="card overflow-hidden">
            @if($listing->images->isNotEmpty())
                @if($listing->images->count() > 1)
                    <div id="listingCarousel" class="carousel slide" data-bs-ride="false">
                        <div class="carousel-inner">
                            @foreach($listing->images as $index => $image)
                                <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                                    <img src="{{ chr(47) . $image->image_url }}"
                                         class="d-block w-100"
                                         style="max-height:460px; object-fit:cover;"
                                         alt="{{ $listing->title }} photo {{ $index + 1 }}">
                                </div>
                            @endforeach
                        </div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#listingCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Previous</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#listingCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Next</span>
                        </button>
                    </div>
                    <div class="d-flex flex-wrap gap-2 p-3 bg-white border-top">
                        @foreach($listing->images as $index => $image)
                            <img src="{{ chr(47) . $image->image_url }}"
                                 role="button"
                                 data-bs-target="#listingCarousel"
                                 data-bs-slide-to="{{ $index }}"
                                 class="rounded border"
                                 style="width:72px; height:72px; object-fit:cover;"
                                 alt="Thumbnail {{ $index + 1 }}">
                        @endforeach
                    </div>
                @else
                    <img src="{{ chr(47) . $listing->images->first()->image_url }}"
                         class="w-100"
                         style="max-height:460px; object-fit:cover;"
                         alt="{{ $listing->title }}">
                @endif
            @else
                <div class="d-flex align-items-center justify-content-center bg-rc-light"
                     style="height:360px; font-size:5rem;">
                    <i class="bi {{ $listing->type === 'adoption' ? 'bi-house-heart' : ($listing->type === 'exchange' ? 'bi-arrow-left-right' : 'bi-bag') }} text-rc"></i>
                </div>
            @endif
        </div>
    </div>

    {{-- Right column: Details & owner/requester actions --}}
    <div class="col-lg-5">
        <div class="card p-4 mb-4">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge {{ $typeBadge['class'] }}">{{ $typeBadge['label'] }}</span>
                <span class="badge {{ $statusClass }}">{{ ucfirst($listing->status) }}</span>
            </div>

            <h3 class="fw-bold mb-2">{{ $listing->title }}</h3>

            @if($listing->type === 'sale')
                <div class="fs-3 fw-bold text-rc mb-3">
                    @if(!is_null($listing->price))
                        ${{ number_format((float) $listing->price, 2) }}
                    @else
                        Contact for price
                    @endif
                </div>
            @endif

            <div class="mb-3">
                <h6 class="fw-bold text-rc small text-uppercase">Description</h6>
                <p class="text-muted mb-0" style="white-space: pre-line;">{{ $listing->description ?: 'No description provided.' }}</p>
            </div>

            <hr>

            {{-- Seller / Owner info --}}
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('users.profile', $listing->user) }}" class="text-decoration-none">
                    @if($listing->user->profile_picture)
                        <img src="{{ chr(47) . $listing->user->profile_picture }}"
                             class="avatar-sm" alt="{{ $listing->user->name }}">
                    @else
                        <div class="avatar-sm bg-rc-light d-flex align-items-center justify-content-center"><i class="bi bi-flower1 text-rc"></i></div>
                    @endif
                </a>
                <div class="flex-grow-1">
                    <a href="{{ route('users.profile', $listing->user) }}" class="fw-semibold text-decoration-none text-dark">
                        {{ $listing->user->name }}
                    </a>
                    <div class="small text-muted">
                        Posted {{ $listing->created_at->diffForHumans() }}
                        @if($listing->user->location)
                            · <i class="bi bi-geo-alt"></i> {{ $listing->user->location }}
                        @endif
                    </div>
                </div>
                <a href="{{ route('users.profile', $listing->user) }}" class="btn btn-rc-outline btn-sm">Profile</a>
            </div>
        </div>

        {{-- Exchange Request Panel (for exchange listings) --}}
        @if($listing->type === 'exchange' && !$isOwner)
            <div class="card p-4">
                <h5 class="fw-bold text-rc mb-3"><i class="bi bi-arrow-left-right me-2"></i>Request Exchange</h5>

                @if($myExchangeRequest)
                    @php
                        $reqBadge = match($myExchangeRequest->status) {
                            'accepted' => 'bg-success',
                            'declined' => 'bg-danger',
                            default => 'bg-warning text-dark',
                        };
                    @endphp
                    <div class="p-3 bg-rc-light rounded-3 mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold small">Your Exchange Offer</span>
                            <span class="badge {{ $reqBadge }}">{{ ucfirst($myExchangeRequest->status) }}</span>
                        </div>
                        <p class="small text-muted mb-1">{{ $myExchangeRequest->message }}</p>
                        <div class="small text-muted">Sent {{ $myExchangeRequest->created_at->diffForHumans() }}</div>
                    </div>
                    @if($myExchangeRequest->status === 'pending')
                        <form method="POST" action="{{ route('exchanges.destroy', $myExchangeRequest) }}"
                              onsubmit="return confirm('Withdraw your exchange offer?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                <i class="bi bi-x-circle me-1"></i>Withdraw Request
                            </button>
                        </form>
                    @endif
                @elseif($listing->status !== 'available')
                    <div class="alert alert-secondary mb-0">
                        This listing is currently <strong>{{ $listing->status }}</strong> and is no longer accepting exchange offers.
                    </div>
                @else
                    <form method="POST" action="{{ route('exchanges.store', $listing) }}">
                        @csrf
                        <div class="mb-3">
                            <label for="exchange_message" class="form-label small fw-semibold">Your Offer Message <span class="text-danger">*</span></label>
                            <textarea name="message" id="exchange_message" rows="3"
                                      class="form-control @error('message') is-invalid @enderror"
                                      placeholder="Describe the plant or seeds you'd like to offer in exchange…"
                                      maxlength="1500" required>{{ old('message') }}</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-rc w-100">
                            <i class="bi bi-send me-1"></i>Send Exchange Offer
                        </button>
                    </form>
                @endif
            </div>
        @endif

        {{-- Adoption Request Panel (for adoption listings) --}}
        @if($listing->type === 'adoption' && !$isOwner)
            <div class="card p-4">
                <h5 class="fw-bold text-rc mb-3"><i class="bi bi-heart me-2"></i>Request Adoption</h5>

                @if($myAdoptionRequest)
                    @php
                        $reqBadge = match($myAdoptionRequest->status) {
                            'accepted' => 'bg-success',
                            'declined' => 'bg-danger',
                            default => 'bg-warning text-dark',
                        };
                    @endphp
                    <div class="p-3 bg-rc-light rounded-3 mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold small">Your Adoption Request</span>
                            <span class="badge {{ $reqBadge }}">{{ ucfirst($myAdoptionRequest->status) }}</span>
                        </div>
                        <p class="small text-muted mb-1">{{ $myAdoptionRequest->message }}</p>
                        <div class="small text-muted">Sent {{ $myAdoptionRequest->created_at->diffForHumans() }}</div>
                    </div>
                    @if($myAdoptionRequest->status === 'pending')
                        <form method="POST" action="{{ route('adoptions.destroy', $myAdoptionRequest) }}"
                              onsubmit="return confirm('Withdraw your adoption request?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                <i class="bi bi-x-circle me-1"></i>Withdraw Request
                            </button>
                        </form>
                    @endif
                @elseif($listing->status !== 'available')
                    <div class="alert alert-secondary mb-0">
                        This plant is currently <strong>{{ $listing->status }}</strong> and is no longer accepting adoption requests.
                    </div>
                @else
                    <form method="POST" action="{{ route('adoptions.store', $listing) }}">
                        @csrf
                        <div class="mb-3">
                            <label for="adoption_message" class="form-label small fw-semibold">Why would you like to adopt this plant? <span class="text-danger">*</span></label>
                            <textarea name="message" id="adoption_message" rows="3"
                                      class="form-control @error('message') is-invalid @enderror"
                                      placeholder="Tell the owner about your care experience, lighting setup, and pickup availability…"
                                      maxlength="1500" required>{{ old('message') }}</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-rc w-100">
                            <i class="bi bi-heart-fill me-1"></i>Submit Adoption Request
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</div>

{{-- Owner management tables for incoming requests --}}
@if($isOwner && $listing->type === 'exchange')
<div class="card mt-4">
    <div class="card-header-rc p-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 text-white fw-bold"><i class="bi bi-arrow-left-right me-2"></i>Incoming Exchange Offers ({{ $exchangeRequests->count() }})</h6>
        <a href="{{ route('exchanges.index') }}" class="btn btn-light btn-sm">All Exchanges</a>
    </div>
    <div class="card-body">
        @if($exchangeRequests->isEmpty())
            <p class="text-muted mb-0">No exchange offers yet for this listing.</p>
        @else
            <div class="list-group list-group-flush">
                @foreach($exchangeRequests as $req)
                    @php
                        $badge = match($req->status) {
                            'accepted' => 'bg-success',
                            'declined' => 'bg-danger',
                            default => 'bg-warning text-dark',
                        };
                    @endphp
                    <div class="list-group-item px-0 py-3">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                                <a href="{{ route('users.profile', $req->requester) }}" class="fw-bold text-decoration-none text-rc">
                                    {{ $req->requester->name }}
                                </a>
                                <span class="badge {{ $badge }} ms-2">{{ ucfirst($req->status) }}</span>
                                <div class="small text-muted">{{ $req->created_at->diffForHumans() }}</div>
                                <p class="mb-0 mt-2">{{ $req->message }}</p>
                            </div>
                            @if($req->status === 'pending')
                                <div class="d-flex gap-2">
                                    <form method="POST" action="{{ route('exchanges.accept', $req) }}"
                                          onsubmit="return confirm('Accept this offer? Other pending offers will be declined and this listing will be marked as exchanged.')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="bi bi-check-lg me-1"></i>Accept
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('exchanges.decline', $req) }}"
                                          onsubmit="return confirm('Decline this exchange offer?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-x-lg me-1"></i>Decline
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endif

@if($isOwner && $listing->type === 'adoption')
<div class="card mt-4">
    <div class="card-header-rc p-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 text-white fw-bold"><i class="bi bi-heart me-2"></i>Incoming Adoption Requests ({{ $adoptionRequests->count() }})</h6>
        <a href="{{ route('adoptions.index') }}" class="btn btn-light btn-sm">All Adoptions</a>
    </div>
    <div class="card-body">
        @if($adoptionRequests->isEmpty())
            <p class="text-muted mb-0">No adoption requests yet for this plant.</p>
        @else
            <div class="list-group list-group-flush">
                @foreach($adoptionRequests as $req)
                    @php
                        $badge = match($req->status) {
                            'accepted' => 'bg-success',
                            'declined' => 'bg-danger',
                            default => 'bg-warning text-dark',
                        };
                    @endphp
                    <div class="list-group-item px-0 py-3">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                                <a href="{{ route('users.profile', $req->requester) }}" class="fw-bold text-decoration-none text-rc">
                                    {{ $req->requester->name }}
                                </a>
                                <span class="badge {{ $badge }} ms-2">{{ ucfirst($req->status) }}</span>
                                <div class="small text-muted">{{ $req->created_at->diffForHumans() }}</div>
                                <p class="mb-0 mt-2">{{ $req->message }}</p>
                            </div>
                            @if($req->status === 'pending')
                                <div class="d-flex gap-2">
                                    <form method="POST" action="{{ route('adoptions.accept', $req) }}"
                                          onsubmit="return confirm('Accept this adoption request? Other pending requests will be declined and this listing will be marked as adopted.')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="bi bi-check-lg me-1"></i>Accept
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('adoptions.decline', $req) }}"
                                          onsubmit="return confirm('Decline this adoption request?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-x-lg me-1"></i>Decline
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endif
@endsection
