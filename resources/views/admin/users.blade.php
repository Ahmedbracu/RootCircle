@extends('layouts.app')
@section('title', 'Manage Users')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-rc mb-0"><i class="bi bi-people me-2"></i>Manage Users</h3>
        <p class="text-muted mb-0">{{ $users->total() }} registered users</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-sm">← Back</a>
</div>

{{-- Search & Filter --}}
<form method="GET" action="{{ route('admin.users') }}" class="card p-3 mb-3">
    <div class="row g-2 align-items-center">
        <div class="col-md-6">
            <input type="text" name="search" value="{{ request('search') }}"
                   class="form-control form-control-sm" placeholder="Search by name or email...">
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select form-select-sm">
                <option value="">All roles</option>
                <option value="user" {{ request('role') === 'user' ? 'selected' : '' }}>User</option>
                <option value="nursery" {{ request('role') === 'nursery' ? 'selected' : '' }}>Nursery</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-rc btn-sm flex-grow-1">Filter</button>
            @if(request()->hasAny(['search', 'role']))
                <a href="{{ route('admin.users') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            @endif
        </div>
    </div>
</form>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Location</th>
                        <th>Posts</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($user->profile_picture)
                                    <img src="{{ chr(47) . $user->profile_picture }}" class="avatar-sm" alt="">
                                @else
                                    <div class="avatar-sm bg-rc-light d-flex align-items-center justify-content-center"><i class="bi bi-flower1 text-rc"></i></div>
                                @endif
                                <span class="fw-semibold">{{ $user->name }}</span>
                            </div>
                        </td>
                        <td class="text-muted small">{{ $user->email }}</td>
                        <td class="text-muted small">{{ $user->location ?? '—' }}</td>
                        <td>{{ $user->posts()->count() }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.role', $user) }}" class="d-flex align-items-center gap-1">
                                @csrf @method('PATCH')
                                <select name="role" class="form-select form-select-sm" style="width:auto;"
                                        onchange="this.form.submit()">
                                    <option value="user" {{ $user->role === 'user' ? 'selected' : '' }}>user</option>
                                    <option value="nursery" {{ $user->role === 'nursery' ? 'selected' : '' }}>nursery</option>
                                </select>
                            </form>
                        </td>
                        <td class="text-muted small">{{ $user->created_at->format('d M Y') }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.delete', $user) }}"
                                  onsubmit="return confirm('Delete {{ addslashes($user->name) }}? This cannot be undone.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Delete User">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-3">{{ $users->links() }}</div>
@endsection
