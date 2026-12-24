@extends('layouts.app')
@section('title', 'Create Listing')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h3 class="fw-bold text-rc mb-0"><i class="bi bi-plus-circle me-2"></i>Create Listing</h3>
            <a href="{{ route('listings.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back to Marketplace
            </a>
        </div>

        <div class="card">
            <div class="card-header-rc p-3">
                <h6 class="mb-0 text-white fw-bold">List a plant or seeds for sale, exchange, or adoption</h6>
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

                <form method="POST" action="{{ route('listings.store') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-3">
                        <label for="type" class="form-label fw-semibold">Listing Type <span class="text-danger">*</span></label>
                        <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" required>
                            @php $selectedType = old('type', $defaultType); @endphp
                            <option value="sale" {{ $selectedType === 'sale' ? 'selected' : '' }}>🛍️ For Sale (Marketplace)</option>
                            <option value="exchange" {{ $selectedType === 'exchange' ? 'selected' : '' }}>🔄 For Exchange (Plant / Seed Trade)</option>
                            <option value="adoption" {{ $selectedType === 'adoption' ? 'selected' : '' }}>🏡 For Adoption / Rehoming</option>
                        </select>
                        @error('type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" value="{{ old('title') }}"
                               class="form-control @error('title') is-invalid @enderror"
                               placeholder="e.g. Healthy Monstera Deliciosa cutting or Heirloom Tomato Seeds"
                               maxlength="255" required>
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3" id="price-group">
                        <label for="price" class="form-label fw-semibold">Price (USD)</label>
                        <input type="number" step="0.01" min="0" name="price" id="price" value="{{ old('price') }}"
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
                                  maxlength="3000"
                                  placeholder="Share details like species, size, care tips, pickup preferences, or what you'd like in exchange…">{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="images" class="form-label fw-semibold">Photos <span class="text-muted small">(optional, up to 5 images, max 5MB each)</span></label>
                        <input type="file" name="images[]" id="images" multiple accept=".jpg,.jpeg,.png,.webp"
                               class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror">
                        @error('images')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @error('images.*')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div id="image-preview" class="d-flex flex-wrap gap-2 mt-2"></div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('listings.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-rc">
                            <i class="bi bi-check-circle me-1"></i>Publish Listing
                        </button>
                    </div>
                </form>
            </div>
        </div>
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

    const imageInput = document.getElementById('images');
    const preview = document.getElementById('image-preview');

    imageInput.addEventListener('change', () => {
        preview.innerHTML = '';
        Array.from(imageInput.files).slice(0, 5).forEach(file => {
            const reader = new FileReader();
            reader.onload = e => {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.width = '96px';
                img.style.height = '96px';
                img.style.objectFit = 'cover';
                img.className = 'rounded border';
                preview.appendChild(img);
            };
            reader.readAsDataURL(file);
        });
    });
});
</script>
@endpush
