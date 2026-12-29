@extends('layouts.app')
@section('title', $plantRequest->requested_plant_or_seed)

@section('content')
@php
    $isOwner = $plantRequest->requester_id === auth()->id();
    $statusBadge = match ($plantRequest->status) {
        'open'      => 'bg-success',
        'fulfilled' => 'bg-primary',
        'closed'    => 'bg-secondary',
        default     => 'bg-secondary',
    };
@endphp

<div class="row justify-content-center">
    <div class="col-lg-9">
        <a href="{{ route('plant-requests.index') }}" class="text-decoration-none text-rc small mb-3 d-inline-block">
            <i class="bi bi-arrow-left me-1"></i>Back to Plant Requests
        </a>

        {{-- ── Request Details Card ── --}}
        <div class="card mb-4">
            <div class="card-header-rc p-4">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                    <div>
                        <span class="badge {{ $statusBadge }} mb-2">{{ ucfirst($plantRequest->status) }}</span>
                        <h3 class="fw-bold mb-1 text-white">{{ $plantRequest->requested_plant_or_seed }}</h3>
                        <div class="text-white-50 small">
                            Requested by
                            <a href="{{ route('users.profile', $plantRequest->requester) }}" class="text-white fw-semibold text-decoration-underline">
                                {{ $plantRequest->requester->name }}
                            </a>
                            · {{ $plantRequest->created_at->diffForHumans() }}
                        </div>
                    </div>

                    <div class="d-flex gap-2 flex-wrap">
                        @if($isOwner)
                            <a href="{{ route('plant-requests.edit', $plantRequest) }}" class="btn btn-light btn-sm">
                                <i class="bi bi-pencil me-1"></i>Edit
                            </a>
                            <form method="POST" action="{{ route('plant-requests.destroy', $plantRequest) }}"
                                  onsubmit="return confirm('Delete this plant request?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-light btn-sm">
                                    <i class="bi bi-trash me-1"></i>Delete
                                </button>
                            </form>
                        @else
                            <a href="{{ route('messages.show', $plantRequest->requester) }}" class="btn btn-light btn-sm">
                                <i class="bi bi-envelope me-1"></i>Message Requester
                            </a>
                            @if(auth()->user()->role === 'admin')
                                <form method="POST" action="{{ route('plant-requests.destroy', $plantRequest) }}"
                                      onsubmit="return confirm('Delete this plant request as admin?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="bi bi-trash me-1"></i>Remove
                                    </button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>
            </div>

            <div class="card-body p-4">
                <h6 class="fw-bold text-rc mb-2"><i class="bi bi-card-text me-1"></i>Request Details</h6>
                <p class="text-muted mb-0" style="white-space: pre-line;">
                    {{ $plantRequest->description ?: 'No additional details were provided.' }}
                </p>

                @if($isOwner)
                    <hr>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="small fw-semibold text-muted me-1">Update status:</span>
                        @foreach(['open' => ['Open', 'btn-outline-success'], 'fulfilled' => ['Fulfilled', 'btn-outline-primary'], 'closed' => ['Closed', 'btn-outline-secondary']] as $val => [$label, $cls])
                            @if($plantRequest->status !== $val)
                                <form method="POST" action="{{ route('plant-requests.status', $plantRequest) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $val }}">
                                    <button type="submit" class="btn btn-sm {{ $cls }}">Mark {{ $label }}</button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- ── Response Submission Form (for other users on open requests) ── --}}
        @if(!$isOwner && $plantRequest->status === 'open')
            <div class="card mb-4">
                <div class="card-header bg-white border-bottom p-3">
                    <h6 class="mb-0 fw-bold text-rc"><i class="bi bi-reply me-2"></i>Respond to This Request</h6>
                </div>
                <div class="card-body p-4">
                    @if($userAlreadyResponded)
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-info-circle me-2"></i>You already have a pending response on this request. You can withdraw it below if you'd like to send a different offer.
                        </div>
                    @else
                        @if($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0 small">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('plant-requests.responses.store', $plantRequest) }}">
                            @csrf
                            <div class="mb-3">
                                <label for="message" class="form-label fw-semibold">Your Offer / Message <span class="text-danger">*</span></label>
                                <textarea name="message"
                                          id="message"
                                          rows="3"
                                          class="form-control"
                                          placeholder="Let {{ $plantRequest->requester->name }} know what you have available, condition, or pickup/shipping options…"
                                          maxlength="1500"
                                          required>{{ old('message') }}</textarea>
                            </div>

                            @if($userListings->isNotEmpty())
                                <div class="mb-3">
                                    <label for="listing_id" class="form-label fw-semibold">Attach One of Your Listings (optional)</label>
                                    <select name="listing_id" id="listing_id" class="form-select">
                                        <option value="">— No listing attached —</option>
                                        @foreach($userListings as $listing)
                                            <option value="{{ $listing->id }}" {{ (string) old('listing_id') === (string) $listing->id ? 'selected' : '' }}>
                                                {{ $listing->title }} ({{ ucfirst($listing->type) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <button type="submit" class="btn btn-rc">
                                <i class="bi bi-send me-1"></i>Send Response
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        {{-- ── Responses List ── --}}
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-rc mb-0">
                <i class="bi bi-chat-square-text me-2"></i>Responses ({{ $plantRequest->responses->count() }})
            </h5>
        </div>

        @if($plantRequest->responses->isEmpty())
            <div class="card p-4 text-center text-muted">
                <div style="font-size:2.5rem;"><i class="bi bi-chat-dots text-rc"></i></div>
                <p class="mb-0 mt-2">No responses yet.</p>
            </div>
        @else
            <div class="d-flex flex-column gap-3">
                @foreach($plantRequest->responses as $response)
                    @php
                        $rBadge = match ($response->status) {
                            'accepted' => 'bg-success',
                            'declined' => 'bg-secondary',
                            default    => 'bg-warning text-dark',
                        };
                    @endphp
                    <div class="card">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-3 mb-3 flex-wrap">
                                <a href="{{ route('users.profile', $response->responder) }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark flex-grow-1">
                                    @if($response->responder->profile_picture)
                                        <img src="{{ '/' . $response->responder->profile_picture }}" class="avatar-sm" alt="avatar">
                                    @else
                                        <div class="avatar-sm bg-rc-light d-flex align-items-center justify-content-center"><i class="bi bi-flower1 text-rc"></i></div>
                                    @endif
                                    <div>
                                        <div class="fw-semibold">{{ $response->responder->name }}</div>
                                        <div class="text-muted small">{{ $response->created_at->diffForHumans() }}</div>
                                    </div>
                                </a>
                                <span class="badge {{ $rBadge }}">{{ ucfirst($response->status) }}</span>
                            </div>

                            <p class="mb-3" style="white-space: pre-line;">{{ $response->message }}</p>

                            @if($response->listing)
                                <div class="p-3 bg-rc-light rounded-3 mb-3 d-flex align-items-center gap-3">
                                    @if($response->listing->images->isNotEmpty())
                                        <img src="{{ '/' . $response->listing->images->first()->image_url }}"
                                             class="rounded" style="width:56px;height:56px;object-fit:cover;" alt="listing">
                                    @else
                                        <div class="bg-white rounded d-flex align-items-center justify-content-center" style="width:56px;height:56px;"><i class="bi bi-flower3 text-rc"></i></div>
                                    @endif
                                    <div class="flex-grow-1">
                                        <div class="small text-muted">Attached Listing</div>
                                        <div class="fw-semibold text-rc">{{ $response->listing->title }}</div>
                                    </div>
                                    <a href="{{ route('listings.show', $response->listing) }}" class="btn btn-sm btn-rc">
                                        View Listing
                                    </a>
                                </div>
                            @endif

                            <div class="d-flex gap-2 flex-wrap align-items-center">
                                @if($response->responder_id !== auth()->id())
                                    <a href="{{ route('messages.show', $response->responder) }}" class="btn btn-sm btn-rc-outline">
                                        <i class="bi bi-envelope me-1"></i>Message
                                    </a>
                                @endif

                                @if($isOwner && $response->status === 'pending')
                                    <form method="POST" action="{{ route('plant-requests.responses.accept', $response) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="bi bi-check-lg me-1"></i>Accept
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('plant-requests.responses.decline', $response) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-x-lg me-1"></i>Decline
                                        </button>
                                    </form>
                                @endif

                                @if(($response->responder_id === auth()->id() && $response->status === 'pending') || auth()->user()->role === 'admin')
                                    <form method="POST" action="{{ route('plant-requests.responses.destroy', $response) }}"
                                          class="ms-auto" onsubmit="return confirm('Remove this response?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash me-1"></i>{{ $response->responder_id === auth()->id() ? 'Withdraw' : 'Remove' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
