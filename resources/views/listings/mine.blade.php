@extends('layouts.app')
@section('title', 'My Listings')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-rc mb-0"><i class="bi bi-tag me-2"></i>My Listings</h3>
        <p class="text-muted mb-0">Manage your plants and seeds listed for sale, exchange, or adoption</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('listings.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-shop me-1"></i>Browse Marketplace
        </a>
        <a href="{{ route('listings.create') }}" class="btn btn-rc btn-sm">
            <i class="bi bi-plus-circle me-1"></i>New Listing
        </a>
    </div>
</div>

<ul class="nav nav-pills mb-4 gap-2">
    @foreach(['all' => 'All', 'sale' => 'For Sale', 'exchange' => 'Exchange', 'adoption' => 'Adoption'] as $tabKey => $tabLabel)
        <li class="nav-item">
            <a class="nav-link {{ $type === $tabKey ? 'active bg-success' : 'bg-white text-dark border' }}"
               href="{{ route('listings.mine', ['type' => $tabKey]) }}">
                {{ $tabLabel }}
            </a>
        </li>
    @endforeach
</ul>

@if($listings->isEmpty())
    <div class="card text-center py-5">
        <div style="font-size:3.5rem;"><i class="bi bi-flower3 text-rc"></i></div>
        <h5 class="text-muted mt-3">You haven't created any listings yet</h5>
        <p class="text-muted">List a plant or seeds to sell, trade, or rehome.</p>
        <div>
            <a href="{{ route('listings.create') }}" class="btn btn-rc">
                <i class="bi bi-plus-circle me-1"></i>Create Your First Listing
            </a>
        </div>
    </div>
@else
    <div class="card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Listing</th>
                        <th>Type</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Requests</th>
                        <th>Posted</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($listings as $listing)
                        @php
                            $cover = $listing->images->first();
                            $typeBadge = match($listing->type) {
                                'sale' => ['class' => 'bg-success', 'label' => 'Sale'],
                                'exchange' => ['class' => 'bg-primary', 'label' => 'Exchange'],
                                'adoption' => ['class' => 'bg-warning text-dark', 'label' => 'Adoption'],
                                default => ['class' => 'bg-secondary', 'label' => ucfirst($listing->type)],
                            };
                            $statusClass = $listing->status === 'available' ? 'bg-rc-light text-rc' : 'bg-secondary-subtle text-secondary';
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    @if($cover)
                                        <img src="{{ chr(47) . $cover->image_url }}"
                                             class="rounded"
                                             style="width:52px; height:52px; object-fit:cover;"
                                             alt="{{ $listing->title }}">
                                    @else
                                        <div class="rounded bg-rc-light d-flex align-items-center justify-content-center"
                                             style="width:52px; height:52px; font-size:1.3rem;"><i class="bi bi-flower2 text-rc"></i></div>
                                    @endif
                                    <div>
                                        <a href="{{ route('listings.show', $listing) }}" class="fw-semibold text-decoration-none text-dark">
                                            {{ $listing->title }}
                                        </a>
                                        <div class="small text-muted">{{ $listing->images->count() }} photo(s)</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge {{ $typeBadge['class'] }}">{{ $typeBadge['label'] }}</span></td>
                            <td>
                                @if($listing->type === 'sale')
                                    {{ !is_null($listing->price) ? '$' . number_format((float) $listing->price, 2) : 'Negotiable' }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $statusClass }}">{{ ucfirst($listing->status) }}</span></td>
                            <td>
                                @if($listing->type === 'exchange')
                                    <span>{{ $listing->exchange_requests_count }} total</span>
                                    @if($listing->pending_exchange_count > 0)
                                        <span class="badge bg-warning text-dark ms-1">{{ $listing->pending_exchange_count }} pending</span>
                                    @endif
                                @elseif($listing->type === 'adoption')
                                    <span>{{ $listing->adoption_requests_count }} total</span>
                                    @if($listing->pending_adoption_count > 0)
                                        <span class="badge bg-warning text-dark ms-1">{{ $listing->pending_adoption_count }} pending</span>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $listing->created_at->diffForHumans() }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('listings.show', $listing) }}" class="btn btn-sm btn-outline-secondary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('listings.edit', $listing) }}" class="btn btn-sm btn-rc-outline" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('listings.destroy', $listing) }}"
                                          onsubmit="return confirm('Delete this listing?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-center mt-4">
        {{ $listings->links() }}
    </div>
@endif
@endsection
