@extends('layouts.app')
@section('title', 'Edit Health Case')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('health-cases.index') }}" class="text-rc">Health Cases</a></li>
                <li class="breadcrumb-item"><a href="{{ route('health-cases.show', $healthCase) }}" class="text-rc">{{ Str::limit($healthCase->title, 30) }}</a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol>
        </nav>

        <div class="card">
            <div class="card-header-rc p-3">
                <h5 class="mb-0 text-white fw-bold">
                    <i class="bi bi-pencil me-2"></i>Edit Health Case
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

                <form method="POST" action="{{ route('health-cases.update', $healthCase) }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold">Problem Title <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title"
                               value="{{ old('title', $healthCase->title) }}"
                               class="form-control @error('title') is-invalid @enderror" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label for="plant_id" class="form-label fw-semibold">Affected Plant <span class="text-muted small">(optional)</span></label>
                            <select id="plant_id" name="plant_id" class="form-select @error('plant_id') is-invalid @enderror">
                                <option value="">-- Not linked to a specific plant --</option>
                                @foreach($plants as $plant)
                                    <option value="{{ $plant->id }}"
                                        {{ (string) old('plant_id', $healthCase->plant_id) === (string) $plant->id ? 'selected' : '' }}>
                                        {{ $plant->name }}{{ $plant->species ? " ({$plant->species})" : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('plant_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label for="status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="open" {{ old('status', $healthCase->status) === 'open' ? 'selected' : '' }}>Open</option>
                                <option value="resolved" {{ old('status', $healthCase->status) === 'resolved' ? 'selected' : '' }}>Resolved</option>
                            </select>
                            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="symptoms" class="form-label fw-semibold">Symptoms & Environment <span class="text-danger">*</span></label>
                        <textarea id="symptoms" name="symptoms" rows="5"
                                  class="form-control @error('symptoms') is-invalid @enderror" required>{{ old('symptoms', $healthCase->symptoms) }}</textarea>
                        @error('symptoms')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-rc">
                            <i class="bi bi-check2-circle me-1"></i>Save Changes
                        </button>
                        <a href="{{ route('health-cases.show', $healthCase) }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
