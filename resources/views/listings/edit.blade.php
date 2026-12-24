@extends('layouts.app')
@section('title', 'Edit Listing')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h3 class="fw-bold text-rc mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Listing</h3>
            <a href="{{ route('listings.show', $listing) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back to Listing
            </a>
        </div>

        <div class="card mb-4">
            <div class="card-header-rc p-3">
                <h6 class="mb-0 text-white fw-bold">{{ $listing->title }}</h6>
            </div>
            <div class="card-body p-4">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('listings.update', $listing) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="type" class="form-label fw-semibold">Listing Type <span class="text-danger">*</span></label>
                            @php $selectedType = old('type', $listing->type); @endphp
                            <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" required>
                                <option value="sale" {{ $selectedType === 'sale' ? 'selected' : '' }}>🛍️ For Sale</option>
                                <option value="exchange" {{ $selectedType === 'exchange' ? 'selected' : '' }}>🔄 For Exchange</option>
                                <option value="adoption" {{ $selectedType === 'adoption' ? 'selected' : '' }}>🏡 For Adoption / Rehoming</option>
                            </select>
                            @error('type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                            @php $selectedStatus = old('status', $listing->status); @endphp
                            <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                                @foreach(['available', 'reserved', 'sold', 'exchanged', 'adopted', 'closed'] as $st)
                                    <option value="{{ $st }}" {{ $selectedStatus === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" value="{{ old('title', $listing->title) }}"
                               class="form-control @error('title') is-invalid @enderror" maxlength="255" required>
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3" id="price-group">
                        <label for="price" class="form-label fw-semibold">Price (USD)</label>
                        <input type="number" step="0.01" min="0" name="price" id="price" value="{{ old('price', $listing->price) }}"
                               class="form-control @error('price') is-invalid @enderror"
                               placeholder="0.00 (leave empty if negotiable)">
                        @error('price')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Description</label>
                        <textarea name="description" id="description" rows="4"
                                  class="form-control @error('description') is-invalid @enderror"
                                  maxlength="3000">{{ old('description', $listing->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="images" class="form-label fw-semibold">
                            Add More Photos
                            <span class="text-muted small">(currently {{ $listing->images->count() }}/5)</span>
                        </label>
                        <input type="file" name="images[]" id="images" multiple accept=".jpg,.jpeg,.png,.webp"
                               class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror"
                               {{ $listing->images->count() >= 5 ? 'disabled' : '' }}>
                        @error('images')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @error('images.*')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('listings.show', $listing) }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-rc">
                            <i class="bi bi-save me-1"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if($listing->images->isNotEmpty())
        <div class="card">
            <div class="card-header bg-white fw-bold text-rc">
                <i class="bi bi-images me-2"></i>Current Photos
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach($listing->images as $image)
                        <div class="col-6 col-md-4 col-lg-3">
                            <div class="position-relative">
                                <img src="{{ chr(47) . $image->image_url }}"
                                     class="img-fluid rounded border w-100"
                                     style="height:130px; object-fit:cover;"
                                     alt="Listing photo">
                                <form method="POST"
                                      action="{{ route('listings.images.destroy', [$listing, $image]) }}"
                                      class="position-absolute top-0 end-0 m-1"
                                      onsubmit="return confirm('Remove this photo?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm py-0 px-1" title="Remove photo">
                                        <i class="bi bi-x"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const typeSelect = document.getElementById('type');
    const priceGroup = document.getElementById('price-group');
    const priceInput = document.getElementById('price');

    const togglePrice = () => {
        const isSale = typeSelect.value === 'sale';
        priceGroup.style.display = isSale ? '' : 'none';
        if (!isSale) {
            priceInput.value = '';
        }
    };

    typeSelect.addEventListener('change', togglePrice);
    togglePrice();
});
</script>
@endpush
