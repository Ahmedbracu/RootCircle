@extends('layouts.app')
@section('title', 'Reported Content')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-rc mb-0"><i class="bi bi-flag me-2"></i>Reported Content</h3>
        <p class="text-muted mb-0">Review and moderate flagged posts, comments, and users</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-sm">← Back</a>
</div>

{{-- Status filter tabs --}}
<ul class="nav nav-pills mb-4 gap-2">
    <li class="nav-item">
        <a class="nav-link {{ $status === 'pending' ? 'active bg-rc' : 'text-rc border' }}"
           style="{{ $status === 'pending' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.reports', ['status' => 'pending']) }}">
            Pending <span class="badge bg-danger ms-1">{{ $counts['pending'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $status === 'resolved' ? 'active' : 'text-rc border' }}"
           style="{{ $status === 'resolved' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.reports', ['status' => 'resolved']) }}">
            Resolved <span class="badge bg-secondary ms-1">{{ $counts['resolved'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $status === 'dismissed' ? 'active' : 'text-rc border' }}"
           style="{{ $status === 'dismissed' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.reports', ['status' => 'dismissed']) }}">
            Dismissed <span class="badge bg-secondary ms-1">{{ $counts['dismissed'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $status === 'all' ? 'active' : 'text-rc border' }}"
           style="{{ $status === 'all' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.reports', ['status' => 'all']) }}">
            All <span class="badge bg-secondary ms-1">{{ $counts['all'] }}</span>
        </a>
    </li>
</ul>

@forelse($reports as $report)
    @php
        $badge = match($report->status) {
            'resolved'  => 'success',
            'dismissed' => 'secondary',
            default     => 'danger',
        };
        $typeLabel = class_basename($report->reportable_type);
        $target = $report->reportable;
    @endphp
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                <div>
                    <span class="badge bg-{{ $badge }} me-2">{{ ucfirst($report->status) }}</span>
                    <span class="badge bg-dark me-2">{{ $typeLabel }} #{{ $report->reportable_id }}</span>
                    <span class="text-muted small">
                        Reported by <strong>{{ $report->reporter?->name ?? 'Deleted user' }}</strong>
                        · {{ $report->created_at->diffForHumans() }}
                    </span>
                </div>
                @if($report->resolved_at)
                    <div class="text-muted small">
                        Handled by <strong>{{ $report->resolver?->name ?? 'Admin' }}</strong>
                        ({{ $report->resolved_at->diffForHumans() }})
                    </div>
                @endif
            </div>

            <div class="p-3 bg-light rounded-3 mb-3">
                <div class="small fw-bold text-rc mb-1">Reason:</div>
                <p class="mb-2">{{ $report->reason }}</p>

                <hr class="my-2">
                <div class="small fw-bold text-muted mb-1">Reported Content Preview:</div>
                @if(!$target)
                    <span class="text-muted fst-italic small">This {{ strtolower($typeLabel) }} has already been deleted.</span>
                @elseif($target instanceof \App\Models\Post)
                    <div class="d-flex gap-3 align-items-center">
                        @if($target->image_url)
                            <img src="{{ chr(47) . $target->image_url }}" style="width:70px; height:70px; object-fit:cover; border-radius:8px;" alt="post">
                        @endif
                        <div class="small">
                            <div><strong>Author:</strong> {{ $target->user?->name ?? 'Unknown' }}</div>
                            <div><strong>Caption:</strong> {{ Str::limit($target->caption, 140) }}</div>
                        </div>
                    </div>
                @elseif($target instanceof \App\Models\Comment)
                    <div class="small">
                        <strong>Author:</strong> {{ $target->user?->name ?? 'Unknown' }} —
                        "{{ Str::limit($target->body, 140) }}"
                    </div>
                @elseif($target instanceof \App\Models\User)
                    <div class="small">
                        <strong>User:</strong> {{ $target->name }} ({{ $target->email }})
                        · Role: <span class="badge bg-rc-light text-rc">{{ $target->role }}</span>
                    </div>
                @else
                    <div class="small text-muted">{{ $typeLabel }} #{{ $report->reportable_id }}</div>
                @endif
            </div>

            @if($report->admin_note)
                <div class="small text-muted mb-2">
                    <i class="bi bi-sticky me-1"></i><strong>Admin Note:</strong> {{ $report->admin_note }}
                </div>
            @endif

            @if($report->status === 'pending')
                <form method="POST" action="{{ route('admin.reports.resolve', $report) }}" class="mt-2">
                    @csrf
                    <div class="row g-2 align-items-center">
                        <div class="col-md-6">
                            <input type="text" name="admin_note" class="form-control form-control-sm"
                                   placeholder="Message / note to reporter (e.g. why dismissed or action taken)...">
                        </div>
                        <div class="col-md-6 d-flex gap-2 justify-content-md-end flex-wrap">
                            @if($target)
                                <button type="submit" name="action" value="remove_content"
                                        class="btn btn-sm btn-danger"
                                        onclick="return confirm('Remove the reported {{ strtolower($typeLabel) }} and resolve this report?')">
                                    <i class="bi bi-trash me-1"></i>Remove Content &amp; Resolve
                                </button>
                            @endif
                            <button type="submit" name="action" value="resolve" class="btn btn-sm btn-rc">
                                <i class="bi bi-check-lg me-1"></i>Resolve
                            </button>
                            <button type="submit" name="action" value="dismiss" class="btn btn-sm btn-outline-secondary">
                                Dismiss
                            </button>
                        </div>
                    </div>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="notify_reporter" value="1"
                               id="notify-reporter-{{ $report->id }}" checked>
                        <label class="form-check-label small text-muted" for="notify-reporter-{{ $report->id }}">
                            Send a notification (including the note above) to
                            <strong>{{ $report->reporter?->name ?? 'the reporter' }}</strong>
                        </label>
                    </div>
                </form>
            @endif
        </div>
    </div>
@empty
    <div class="card p-5 text-center text-muted">
        <div style="font-size:2.5rem;"><i class="bi bi-shield-check text-rc"></i></div>
        <p class="mt-2 mb-0">No {{ $status === 'all' ? '' : $status }} reports found.</p>
    </div>
@endforelse

<div class="mt-3">{{ $reports->links() }}</div>
@endsection
