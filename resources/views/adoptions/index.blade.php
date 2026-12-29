@extends('layouts.app')
@section('title', 'Plant Adoption & Rehoming')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-rc mb-0"><i class="bi bi-heart me-2"></i>Plant Adoption & Rehoming</h3>
        <p class="text-muted mb-0">Find loving new homes for your plants and manage adoption requests.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('listings.index', ['type' => 'adoption']) }}" class="btn btn-rc-outline btn-sm">
            <i class="bi bi-search me-1"></i>Browse Adoptable Plants
        </a>
        <a href="{{ route('listings.create', ['type' => 'adoption']) }}" class="btn btn-rc btn-sm">
            <i class="bi bi-plus-circle me-1"></i>List Plant for Adoption
        </a>
    </div>
</div>

{{-- Incoming Adoption Requests --}}
<div class="card mb-4">
    <div class="card-header-rc p-3">
        <h6 class="mb-0 text-white fw-bold">
            <i class="bi bi-inbox me-2"></i>Incoming Adoption Requests ({{ $incomingRequests->count() }})
        </h6>
    </div>
    <div class="card-body">
        @if($incomingRequests->isEmpty())
            <p class="text-muted mb-0">No adoption requests have been received for your listings yet.</p>
        @else
            <div class="list-group list-group-flush">
                @foreach($incomingRequests as $req)
                    @php
                        $cover = $req->listing->images->first();
                        $badge = match($req->status) {
                            'accepted' => 'bg-success',
                            'declined' => 'bg-danger',
                            default => 'bg-warning text-dark',
                        };
                    @endphp
                    <div class="list-group-item px-0 py-3">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                            <div class="d-flex gap-3">
                                @if($cover)
                                    <img src="{{ chr(47) . $cover->image_url }}"
                                         class="rounded flex-shrink-0"
                                         style="width:64px; height:64px; object-fit:cover;"
                                         alt="{{ $req->listing->title }}">
                                @else
                                    <div class="rounded bg-rc-light d-flex align-items-center justify-content-center flex-shrink-0"
                                         style="width:64px; height:64px; font-size:1.5rem;"><i class="bi bi-house-heart text-rc"></i></div>
                                @endif
                                <div>
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <a href="{{ route('listings.show', $req->listing) }}" class="fw-bold text-decoration-none text-dark">
                                            {{ $req->listing->title }}
                                        </a>
                                        <span class="badge {{ $badge }}">{{ ucfirst($req->status) }}</span>
                                    </div>
                                    <div class="small text-muted">
                                        Requested by
                                        <a href="{{ route('users.profile', $req->requester) }}" class="text-rc fw-semibold text-decoration-none">
                                            {{ $req->requester->name }}
                                        </a>
                                        · {{ $req->created_at->diffForHumans() }}
                                    </div>
                                    <p class="mb-0 mt-2 small">{{ $req->message }}</p>
                                </div>
                            </div>

                            @if($req->status === 'pending')
                                <div class="d-flex gap-2">
                                    <form method="POST" action="{{ route('adoptions.accept', $req) }}"
                                          onsubmit="return confirm('Accept this adoption request? Other pending requests will be declined and this listing marked as adopted.')">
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

{{-- My Sent Adoption Requests --}}
<div class="card mb-4">
    <div class="card-header bg-white fw-bold text-rc p-3">
        <i class="bi bi-send me-2"></i>My Adoption Applications ({{ $sentRequests->count() }})
    </div>
    <div class="card-body">
        @if($sentRequests->isEmpty())
            <p class="text-muted mb-0">
                You haven't applied to adopt any plants yet.
                <a href="{{ route('listings.index', ['type' => 'adoption']) }}" class="text-rc fw-semibold">Browse adoptable plants</a>.
            </p>
        @else
            <div class="list-group list-group-flush">
                @foreach($sentRequests as $req)
                    @php
                        $cover = $req->listing->images->first();
                        $badge = match($req->status) {
                            'accepted' => 'bg-success',
                            'declined' => 'bg-danger',
                            default => 'bg-warning text-dark',
                        };
                    @endphp
                    <div class="list-group-item px-0 py-3">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                            <div class="d-flex gap-3">
                                @if($cover)
                                    <img src="{{ chr(47) . $cover->image_url }}"
                                         class="rounded flex-shrink-0"
                                         style="width:64px; height:64px; object-fit:cover;"
                                         alt="{{ $req->listing->title }}">
                                @else
                                    <div class="rounded bg-rc-light d-flex align-items-center justify-content-center flex-shrink-0"
                                         style="width:64px; height:64px; font-size:1.5rem;"><i class="bi bi-flower2 text-rc"></i></div>
                                @endif
                                <div>
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <a href="{{ route('listings.show', $req->listing) }}" class="fw-bold text-decoration-none text-dark">
                                            {{ $req->listing->title }}
                                        </a>
                                        <span class="badge {{ $badge }}">{{ ucfirst($req->status) }}</span>
                                    </div>
                                    <div class="small text-muted">
                                        Owner:
                                        <a href="{{ route('users.profile', $req->listing->user) }}" class="text-rc fw-semibold text-decoration-none">
                                            {{ $req->listing->user->name }}
                                        </a>
                                        · {{ $req->created_at->diffForHumans() }}
                                    </div>
                                    <p class="mb-0 mt-2 small">{{ $req->message }}</p>
                                </div>
                            </div>

                            @if($req->status === 'pending')
                                <form method="POST" action="{{ route('adoptions.destroy', $req) }}"
                                      onsubmit="return confirm('Withdraw this adoption request?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-x-circle me-1"></i>Withdraw
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- My Adoption Listings --}}
<div class="card">
    <div class="card-header bg-white fw-bold text-rc p-3 d-flex justify-content-between align-items-center">
        <span><i class="bi bi-collection me-2"></i>My Plants Listed for Adoption ({{ $myAdoptionListings->count() }})</span>
        <a href="{{ route('listings.create', ['type' => 'adoption']) }}" class="btn btn-rc btn-sm">Add New</a>
    </div>
    <div class="card-body">
        @if($myAdoptionListings->isEmpty())
            <p class="text-muted mb-0">You haven't listed any plants for adoption yet.</p>
        @else
            <div class="row g-3">
                @foreach($myAdoptionListings as $listing)
                    <div class="col-md-6 col-lg-4">
                        <div class="border rounded-3 p-3 h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge {{ $listing->status === 'available' ? 'bg-rc-light text-rc' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ ucfirst($listing->status) }}
                                </span>
                                @if($listing->pending_adoption_count > 0)
                                    <span class="badge bg-warning text-dark">{{ $listing->pending_adoption_count }} pending</span>
                                @endif
                            </div>
                            <h6 class="fw-bold mb-1">{{ $listing->title }}</h6>
                            <p class="small text-muted flex-grow-1 mb-2">{{ $listing->adoption_requests_count }} total request(s)</p>
                            <div class="d-flex gap-2">
                                <a href="{{ route('listings.show', $listing) }}" class="btn btn-rc btn-sm flex-grow-1">Manage</a>
                                <a href="{{ route('listings.edit', $listing) }}" class="btn btn-rc-outline btn-sm">Edit</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
