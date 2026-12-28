@extends('layouts.app')
@section('title', 'Edit Plant Request')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <a href="{{ route('plant-requests.show', $plantRequest) }}" class="text-decoration-none text-rc small mb-3 d-inline-block">
            <i class="bi bi-arrow-left me-1"></i>Back to Request
        </a>

        <div class="card">
            <div class="card-header-rc p-3">
                <h5 class="mb-0 fw-bold"><i class="bi bi-pencil me-2"></i>Edit Plant Request</h5>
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

                <form method="POST" action="{{ route('plant-requests.update', $plantRequest) }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="requested_plant_or_seed" class="form-label fw-semibold">
                            Plant or Seed Name <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               name="requested_plant_or_seed"
                               id="requested_plant_or_seed"
                               class="form-control @error('requested_plant_or_seed') is-invalid @enderror"
                               value="{{ old('requested_plant_or_seed', $plantRequest->requested_plant_or_seed) }}"
                               maxlength="255"
                               required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Details & Preferences</label>
                        <textarea name="description"
                                  id="description"
                                  rows="5"
                                  class="form-control @error('description') is-invalid @enderror"
                                  maxlength="2000">{{ old('description', $plantRequest->description) }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label for="status" class="form-label fw-semibold">Status</label>
                        <select name="status" id="status" class="form-select">
                            @foreach(['open' => 'Open', 'fulfilled' => 'Fulfilled', 'closed' => 'Closed'] as $value => $label)
                                <option value="{{ $value }}" {{ old('status', $plantRequest->status) === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-rc">
                            <i class="bi bi-check-lg me-1"></i>Save Changes
                        </button>
                        <a href="{{ route('plant-requests.show', $plantRequest) }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
