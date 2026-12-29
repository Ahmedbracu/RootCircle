@extends('layouts.app')
@section('title', 'Plant Health Cases')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-rc mb-0"><i class="bi bi-heart-pulse me-2"></i>Plant Health Cases</h3>
        <p class="text-muted small mb-0">Report plant problems, share recovery updates, and get advice from the community.</p>
    </div>
    <a href="{{ route('health-cases.create') }}" class="btn btn-rc">
        <i class="bi bi-plus-circle me-1"></i>Report Health Issue
    </a>
</div>

{{-- Filter tabs + search --}}
<div class="card mb-4">
    <div class="card-body p-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <ul class="nav nav-pills gap-1">
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 {{ $status === 'all' ? 'active bg-success' : 'text-rc' }}"
                       href="{{ route('health-cases.index', array_filter(['status' => 'all', 'q' => $query])) }}">
                        All <span class="badge bg-light text-dark ms-1">{{ $counts['all'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 {{ $status === 'open' ? 'active bg-warning text-dark' : 'text-rc' }}"
                       href="{{ route('health-cases.index', array_filter(['status' => 'open', 'q' => $query])) }}">
                        Open <span class="badge bg-light text-dark ms-1">{{ $counts['open'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 {{ $status === 'resolved' ? 'active bg-success' : 'text-rc' }}"
                       href="{{ route('health-cases.index', array_filter(['status' => 'resolved', 'q' => $query])) }}">
                        Resolved <span class="badge bg-light text-dark ms-1">{{ $counts['resolved'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 {{ $status === 'mine' ? 'active bg-success' : 'text-rc' }}"
                       href="{{ route('health-cases.index', array_filter(['status' => 'mine', 'q' => $query])) }}">
                        My Cases <span class="badge bg-light text-dark ms-1">{{ $counts['mine'] }}</span>
                    </a>
                </li>
            </ul>

            <form method="GET" action="{{ route('health-cases.index') }}" class="d-flex gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="text" name="q" value="{{ $query }}" class="form-control form-control-sm"
                       placeholder="Search symptoms or title..." style="min-width:220px;">
                <button type="submit" class="btn btn-rc btn-sm">
                    <i class="bi bi-search"></i>
                </button>
                @if($query !== '')
                    <a href="{{ route('health-cases.index', ['status' => $status]) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </form>
        </div>
    </div>
</div>

@if($cases->isEmpty())
    <div class="card">
        <div class="card-body text-center py-5">
            <div style="font-size:3rem;"><i class="bi bi-heart-pulse text-rc"></i></div>
            <h5 class="fw-bold text-rc mt-2">No health cases found</h5>
            <p class="text-muted mb-3">
                {{ $status === 'mine' ? "You haven't reported any plant health issues yet." : 'No cases match your current filter.' }}
            </p>
            <a href="{{ route('health-cases.create') }}" class="btn btn-rc">
                <i class="bi bi-plus-circle me-1"></i>Report First Issue
            </a>
        </div>
    </div>
@else
    <div class="row g-4">
        @foreach($cases as $case)
            @php
                $coverPhoto = $case->updates->firstWhere('photo_url', '!=', null)?->photo_url ?? $case->plant?->photo_url;
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 d-flex flex-column">
                    @if($coverPhoto)
                        <img src="{{ '/' . $coverPhoto }}" class="card-img-top"
                             style="height:180px; object-fit:cover; border-radius:12px 12px 0 0;" alt="{{ $case->title }}">
                    @else
                        <div class="d-flex align-items-center justify-content-center bg-rc-light"
                             style="height:140px; font-size:3rem; border-radius:12px 12px 0 0;"><i class="bi bi-heart-pulse text-rc"></i></div>
                    @endif

                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h6 class="fw-bold text-rc mb-0">
                                <a href="{{ route('health-cases.show', $case) }}" class="text-decoration-none text-rc">
                                    {{ Str::limit($case->title, 55) }}
                                </a>
                            </h6>
                            @if($case->status === 'open')
                                <span class="badge bg-warning text-dark flex-shrink-0">Open</span>
                            @else
                                <span class="badge bg-success flex-shrink-0">Resolved</span>
                            @endif
                        </div>

                        @if($case->plant)
                            <div class="small text-muted mb-2">
                                <i class="bi bi-flower1 text-rc me-1"></i>{{ $case->plant->name }}
                                @if($case->plant->species)
                                    <span class="fst-italic">({{ $case->plant->species }})</span>
                                @endif
                            </div>
                        @endif

                        <p class="small text-muted flex-grow-1 mb-3">{{ Str::limit($case->symptoms, 110) }}</p>

                        <div class="d-flex justify-content-between align-items-center small text-muted pt-2 border-top mt-auto">
                            <div>
                                <span class="me-2"><i class="bi bi-camera me-1"></i>{{ $case->updates_count }}</span>
                                <span><i class="bi bi-chat-dots me-1"></i>{{ $case->replies_count }}</span>
                            </div>
                            <span>{{ $case->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="mt-2 d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                By <a href="{{ route('users.profile', $case->user) }}" class="text-rc text-decoration-none fw-semibold">{{ $case->user->name }}</a>
                            </small>
                            <a href="{{ route('health-cases.show', $case) }}" class="btn btn-rc btn-sm py-0">
                                View Case →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $cases->links() }}
    </div>
@endif
@endsection
