@extends('layouts.app')
@section('title', 'Nursery Verification Requests')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-rc mb-0"><i class="bi bi-shop me-2"></i>Nursery Verification</h3>
        <p class="text-muted mb-0">Review and approve nursery verification requests</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-sm">← Back</a>
</div>

{{-- Status filter tabs --}}
<ul class="nav nav-pills mb-4 gap-2">
    <li class="nav-item">
        <a class="nav-link {{ $status === 'pending' ? 'active' : 'text-rc border' }}"
           style="{{ $status === 'pending' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.nurseries', ['status' => 'pending']) }}">
            Pending <span class="badge bg-warning text-dark ms-1">{{ $counts['pending'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $status === 'verified' ? 'active' : 'text-rc border' }}"
           style="{{ $status === 'verified' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.nurseries', ['status' => 'verified']) }}">
            Verified <span class="badge bg-secondary ms-1">{{ $counts['verified'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $status === 'all' ? 'active' : 'text-rc border' }}"
           style="{{ $status === 'all' ? 'background-color: var(--rc-green);' : '' }}"
           href="{{ route('admin.nurseries', ['status' => 'all']) }}">
            All <span class="badge bg-secondary ms-1">{{ $counts['all'] }}</span>
        </a>
    </li>
</ul>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Nursery Name</th>
                        <th>Owner</th>
                        <th>Address</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($nurseries as $nursery)
                    <tr>
                        <td class="fw-semibold">{{ $nursery->nursery_name }}</td>
                        <td class="small">
                            <div>{{ $nursery->user?->name ?? '—' }}</div>
                            <div class="text-muted">{{ $nursery->user?->email ?? '' }}</div>
                        </td>
                        <td class="small text-muted">{{ $nursery->address ?? '—' }}</td>
                        <td class="small">{{ Str::limit($nursery->description, 80) ?: '—' }}</td>
                        <td>
                            @if($nursery->verified)
                                <span class="badge bg-success">Verified ✓</span>
                                <div class="text-muted" style="font-size:.75rem;">
                                    {{ $nursery->verified_at?->format('d M Y') }}
                                </div>
                            @else
                                <span class="badge bg-warning text-dark">Pending</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                @if(!$nursery->verified)
                                    <form method="POST" action="{{ route('admin.nurseries.verify', $nursery) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-rc">
                                            <i class="bi bi-patch-check me-1"></i>Verify
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.nurseries.reject', $nursery) }}"
                                          onsubmit="return confirm('Reject and remove this verification request?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger">Reject</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.nurseries.reject', $nursery) }}"
                                          onsubmit="return confirm('Revoke verification for {{ addslashes($nursery->nursery_name) }}?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger">Revoke</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            No {{ $status === 'all' ? '' : $status }} nursery requests found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-3">{{ $nurseries->links() }}</div>
@endsection
