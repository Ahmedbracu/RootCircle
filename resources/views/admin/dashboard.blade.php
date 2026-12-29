@extends('layouts.app')
@section('title', 'Admin Dashboard')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-0 text-rc">Admin Dashboard</h3>
        <p class="text-muted mb-0">RootCircle moderation &amp; management panel</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.users') }}" class="btn btn-rc-outline btn-sm">
            <i class="bi bi-people me-1"></i>Users
        </a>
        <a href="{{ route('admin.posts') }}" class="btn btn-rc-outline btn-sm">
            <i class="bi bi-images me-1"></i>Posts
        </a>
        <a href="{{ route('admin.reports') }}" class="btn btn-rc-outline btn-sm">
            <i class="bi bi-flag me-1"></i>Reports
            @if($stats['pending_reports'] > 0)
                <span class="badge bg-danger ms-1">{{ $stats['pending_reports'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.help') }}" class="btn btn-rc-outline btn-sm">
            <i class="bi bi-life-preserver me-1"></i>Help Requests
            @if(($stats['open_help'] ?? 0) > 0)
                <span class="badge bg-warning text-dark ms-1">{{ $stats['open_help'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.nurseries') }}" class="btn btn-rc-outline btn-sm">
            <i class="bi bi-shop me-1"></i>Nurseries
            @if($stats['pending_nurseries'] > 0)
                <span class="badge bg-warning text-dark ms-1">{{ $stats['pending_nurseries'] }}</span>
            @endif
        </a>
    </div>
</div>

{{-- Stats --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card p-4 text-center h-100">
            <div class="fs-1 fw-bold text-rc">{{ $stats['users'] }}</div>
            <div class="text-muted">Registered Users</div>
            <a href="{{ route('admin.users') }}" class="btn btn-rc btn-sm mt-2">Manage Users</a>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card p-4 text-center h-100">
            <div class="fs-1 fw-bold text-rc">{{ $stats['posts'] }}</div>
            <div class="text-muted">Plant Posts</div>
            <a href="{{ route('admin.posts') }}" class="btn btn-rc btn-sm mt-2">Manage Posts</a>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card p-4 text-center h-100">
            <div class="fs-1 fw-bold {{ $stats['pending_reports'] > 0 ? 'text-danger' : 'text-rc' }}">
                {{ $stats['pending_reports'] }}
            </div>
            <div class="text-muted">Pending Reports</div>
            <a href="{{ route('admin.reports') }}" class="btn btn-rc btn-sm mt-2">Review Reports</a>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card p-4 text-center h-100">
            <div class="fs-1 fw-bold {{ $stats['pending_nurseries'] > 0 ? 'text-warning' : 'text-rc' }}">
                {{ $stats['pending_nurseries'] }}
            </div>
            <div class="text-muted">Pending Nurseries</div>
            <a href="{{ route('admin.nurseries') }}" class="btn btn-rc btn-sm mt-2">Verify Nurseries</a>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    {{-- Pending Reports --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header-rc p-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 text-white fw-bold"><i class="bi bi-flag me-2"></i>Pending Reports</h6>
                <a href="{{ route('admin.reports') }}" class="text-white small text-decoration-none">View all →</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead class="table-light">
                            <tr><th>Reporter</th><th>Target</th><th>Reason</th><th>When</th></tr>
                        </thead>
                        <tbody>
                            @forelse($recentReports as $report)
                            <tr>
                                <td class="small fw-semibold">{{ $report->reporter?->name ?? 'Deleted user' }}</td>
                                <td class="small">
                                    <span class="badge bg-secondary">{{ class_basename($report->reportable_type) }} #{{ $report->reportable_id }}</span>
                                </td>
                                <td class="small">{{ Str::limit($report->reason, 35) }}</td>
                                <td class="text-muted small">{{ $report->created_at->diffForHumans() }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No pending reports.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Pending Nursery Verifications --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header-rc p-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 text-white fw-bold"><i class="bi bi-shop me-2"></i>Pending Nursery Requests</h6>
                <a href="{{ route('admin.nurseries') }}" class="text-white small text-decoration-none">View all →</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead class="table-light">
                            <tr><th>Nursery</th><th>Owner</th><th>Submitted</th></tr>
                        </thead>
                        <tbody>
                            @forelse($pendingNurseries as $nursery)
                            <tr>
                                <td class="small fw-semibold">{{ $nursery->nursery_name }}</td>
                                <td class="small text-muted">{{ $nursery->user?->name ?? '—' }}</td>
                                <td class="text-muted small">{{ $nursery->created_at->diffForHumans() }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">No pending nursery requests.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Recent Users --}}
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header-rc p-3">
                <h6 class="mb-0 text-white fw-bold"><i class="bi bi-people me-2"></i>Recent Users</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr><th>Name</th><th>Email</th><th>Joined</th></tr>
                        </thead>
                        <tbody>
                            @forelse($recentUsers as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td class="text-muted small">{{ $user->email }}</td>
                                <td class="text-muted small">{{ $user->created_at->diffForHumans() }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-center text-muted">No users yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Posts --}}
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header-rc p-3">
                <h6 class="mb-0 text-white fw-bold"><i class="bi bi-images me-2"></i>Recent Posts</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr><th>Author</th><th>Caption</th><th>Posted</th></tr>
                        </thead>
                        <tbody>
                            @forelse($recentPosts as $post)
                            <tr>
                                <td>{{ $post->user->name }}</td>
                                <td class="small">{{ Str::limit($post->caption, 40) }}</td>
                                <td class="text-muted small">{{ $post->created_at->diffForHumans() }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-center text-muted">No posts yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
