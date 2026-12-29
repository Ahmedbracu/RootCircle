@extends('layouts.app')
@section('title', 'Plant Requests')

@push('styles')
<style>
.pr-hero {
    background: linear-gradient(135deg, var(--rc-green) 0%, var(--rc-green-mid) 100%);
    border-radius: 16px;
    padding: 1.5rem 2rem;
    color: #fff;
    margin-bottom: 1.5rem;
}
.pr-tab {
    border-radius: 50px;
    padding: .38rem 1rem;
    font-weight: 600;
    font-size: .85rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    transition: .15s;
}
.pr-tab.active {
    background: #fff;
    color: var(--rc-green);
}
.pr-tab:not(.active) {
    background: rgba(255,255,255,.18);
    color: #fff;
}
.pr-tab:not(.active):hover {
    background: rgba(255,255,255,.32);
    color: #fff;
}
.pr-card {
    transition: transform .15s ease, box-shadow .15s ease;
}
.pr-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(0,0,0,.1);
}
</style>
@endpush

@section('content')
<div class="pr-hero">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-bag-heart me-2"></i>Plant & Seed Requests</h4>
            <p class="mb-0 opacity-75 mt-1">Looking for a specific plant or seed? Ask the community or help fellow growers.</p>
        </div>
        <a href="{{ route('plant-requests.create') }}" class="btn btn-light fw-bold text-rc">
            <i class="bi bi-plus-circle me-1"></i>New Request
        </a>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex flex-wrap gap-2">
            @foreach([
                'open'      => ['label' => 'Open',         'icon' => 'bi-broadcast'],
                'fulfilled' => ['label' => 'Fulfilled',    'icon' => 'bi-check-circle'],
                'all'       => ['label' => 'All',          'icon' => 'bi-grid'],
                'mine'      => ['label' => 'My Requests',  'icon' => 'bi-person'],
                'responses' => ['label' => 'My Responses', 'icon' => 'bi-reply'],
            ] as $key => $meta)
                <a href="{{ route('plant-requests.index', array_filter(['tab' => $key, 'q' => $search])) }}"
                   class="pr-tab {{ $tab === $key ? 'active' : '' }}">
                    <i class="bi {{ $meta['icon'] }}"></i>{{ $meta['label'] }}
                    <span class="badge rounded-pill"
                          style="{{ $tab === $key ? 'background:var(--rc-green);color:#fff;' : 'background:rgba(255,255,255,.28);color:#fff;' }}">
                        {{ $counts[$key] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('plant-requests.index') }}" class="d-flex gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="text" name="q" class="form-control form-control-sm rounded-pill px-3"
                   placeholder="Filter by keyword…" value="{{ $search }}" style="min-width:200px;">
            <button type="submit" class="btn btn-sm btn-light text-rc fw-semibold rounded-pill px-3">
                <i class="bi bi-search"></i>
            </button>
        </form>
    </div>
</div>

@if($plantRequests->isEmpty())
    <div class="card p-5 text-center">
        <div style="font-size:3.5rem;"><i class="bi bi-flower2 text-rc"></i></div>
        <h5 class="text-muted mt-3">No plant requests found</h5>
        <p class="text-muted mb-3">
            @if($search !== '')
                Try clearing your keyword filter or switching tabs.
            @else
                Be the first to request a plant cutting, sapling, or seed variety!
            @endif
        </p>
        <div class="d-flex justify-content-center gap-2">
            @if($search !== '')
                <a href="{{ route('plant-requests.index', ['tab' => $tab]) }}" class="btn btn-rc-outline">Clear Search</a>
            @endif
            <a href="{{ route('plant-requests.create') }}" class="btn btn-rc">
                <i class="bi bi-plus-circle me-1"></i>Post a Request
            </a>
        </div>
    </div>
@else
    <div class="row g-3">
        @foreach($plantRequests as $req)
            @php
                $badgeClass = match ($req->status) {
                    'open'      => 'bg-success',
                    'fulfilled' => 'bg-primary',
                    'closed'    => 'bg-secondary',
                    default     => 'bg-secondary',
                };
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="card pr-card h-100 d-flex flex-column">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge {{ $badgeClass }}">{{ ucfirst($req->status) }}</span>
                            <small class="text-muted">{{ $req->created_at->diffForHumans() }}</small>
                        </div>

                        <h5 class="fw-bold text-rc mb-2">
                            <a href="{{ route('plant-requests.show', $req) }}" class="text-decoration-none text-rc">
                                {{ $req->requested_plant_or_seed }}
                            </a>
                        </h5>

                        <p class="text-muted small flex-grow-1 mb-3">
                            {{ $req->description ? Str::limit($req->description, 120) : 'No extra details provided.' }}
                        </p>

                        <div class="d-flex align-items-center gap-2 pt-2 border-top">
                            @if($req->requester->profile_picture)
                                <img src="{{ '/' . $req->requester->profile_picture }}" class="avatar-sm" style="width:32px;height:32px;" alt="avatar">
                            @else
                                <div class="avatar-sm bg-rc-light d-flex align-items-center justify-content-center" style="width:32px;height:32px;font-size:.9rem;"><i class="bi bi-flower1 text-rc"></i></div>
                            @endif
                            <div class="small flex-grow-1 overflow-hidden">
                                <div class="fw-semibold text-truncate">{{ $req->requester->name }}</div>
                                <div class="text-muted" style="font-size:.72rem;">
                                    <i class="bi bi-reply me-1"></i>{{ $req->responses_count }} {{ Str::plural('response', $req->responses_count) }}
                                </div>
                            </div>
                            <a href="{{ route('plant-requests.show', $req) }}" class="btn btn-sm btn-rc">
                                View
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="d-flex justify-content-center mt-4">
        {{ $plantRequests->links() }}
    </div>
@endif
@endsection
