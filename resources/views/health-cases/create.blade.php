@extends('layouts.app')
@section('title', 'Report Health Case')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('health-cases.index') }}" class="text-rc">Health Cases</a></li>
                <li class="breadcrumb-item active">Report Issue</li>
            </ol>
        </nav>

        <div class="card">
            <div class="card-header-rc p-3">
                <h5 class="mb-0 text-white fw-bold">
                    <i class="bi bi-heart-pulse me-2"></i>Report a Plant Health Problem
                </h5>
            </div>
            <div class="card-body p-4">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('health-cases.store') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold">Problem Title <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" value="{{ old('title') }}"
                               class="form-control @error('title') is-invalid @enderror"
                               placeholder="e.g. Yellowing lower leaves on Monstera" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="plant_id" class="form-label fw-semibold">
                            Affected Plant from My Garden <span class="text-muted small">(optional)</span>
                        </label>
                        <select id="plant_id" name="plant_id" class="form-select @error('plant_id') is-invalid @enderror">
                            <option value="">-- Not linked to a specific plant --</option>
                            @foreach($plants as $plant)
                                <option value="{{ $plant->id }}"
                                    {{ (string) old('plant_id', $selectedPlantId) === (string) $plant->id ? 'selected' : '' }}>
                                    {{ $plant->name }}{{ $plant->species ? " ({$plant->species})" : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('plant_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="symptoms" class="form-label fw-semibold">Symptoms & Environment <span class="text-danger">*</span></label>
                        <textarea id="symptoms" name="symptoms" rows="4"
                                  class="form-control @error('symptoms') is-invalid @enderror"
                                  placeholder="Describe what you see (spots, wilting, pests, root smell), watering routine, light level, and when it started..." required>{{ old('symptoms') }}</textarea>
                        @error('symptoms')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold text-rc mb-3"><i class="bi bi-camera me-1"></i>Initial Photo Update <span class="text-muted small fw-normal">(optional)</span></h6>

                    <div class="mb-3">
                        <label for="photo" class="form-label fw-semibold">Upload Photo</label>
                        <input type="file" id="photo" name="photo"
                               class="form-control @error('photo') is-invalid @enderror"
                               accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG, PNG, or WebP up to 5 MB. Clear close-ups help others diagnose faster!</div>
                        @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label for="update_note" class="form-label fw-semibold">Photo Note <span class="text-muted small">(optional)</span></label>
                        <input type="text" id="update_note" name="update_note" value="{{ old('update_note') }}"
                               class="form-control @error('update_note') is-invalid @enderror"
                               placeholder="e.g. Underside of affected leaf taken today">
                        @error('update_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-rc">
                            <i class="bi bi-send me-1"></i>Submit Health Case
                        </button>
                        <a href="{{ route('health-cases.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
