@extends('layouts.app')
@section('title', 'New Plant Request')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <a href="{{ route('plant-requests.index') }}" class="text-decoration-none text-rc small mb-3 d-inline-block">
            <i class="bi bi-arrow-left me-1"></i>Back to Plant Requests
        </a>

        <div class="card">
            <div class="card-header-rc p-3">
                <h5 class="mb-0 fw-bold"><i class="bi bi-bag-heart me-2"></i>Request a Plant or Seed</h5>
            </div>
            <div class="card-body p-4">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0 small">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('plant-requests.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="requested_plant_or_seed" class="form-label fw-semibold">
                            Plant or Seed Name <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               name="requested_plant_or_seed"
                               id="requested_plant_or_seed"
                               class="form-control @error('requested_plant_or_seed') is-invalid @enderror"
                               value="{{ old('requested_plant_or_seed') }}"
                               placeholder="e.g., Monstera Thai Constellation cutting, Heirloom Tomato seeds…"
                               maxlength="255"
                               required>
                    </div>

                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold">Details & Preferences</label>
                        <textarea name="description"
                                  id="description"
                                  rows="5"
                                  class="form-control @error('description') is-invalid @enderror"
                                  maxlength="2000"
                                  placeholder="Share preferred size, location for pickup, whether you want to trade/buy/adopt, etc.">{{ old('description') }}</textarea>
                        <div class="form-text">Optional — helps other growers respond with the best match.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-rc">
                            <i class="bi bi-send me-1"></i>Post Request
                        </button>
                        <a href="{{ route('plant-requests.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
