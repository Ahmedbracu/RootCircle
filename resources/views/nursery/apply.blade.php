@extends('layouts.app')
@section('title', 'Apply for Nursery Verification')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header-rc p-3">
                <h5 class="mb-0 text-white fw-bold">
                    <i class="bi bi-shop me-2"></i>Nursery Verification Request
                </h5>
            </div>
            <div class="card-body p-4">
                @if($nursery && $nursery->verified)
                    <div class="alert alert-success mb-3">
                        <i class="bi bi-patch-check-fill me-2"></i>
                        Your nursery <strong>{{ $nursery->nursery_name }}</strong> is already verified!
                    </div>
                    <a href="{{ route('nursery.manage') }}" class="btn btn-rc">
                        <i class="bi bi-gear me-1"></i>Manage Nursery Details
                    </a>
                @else
                    @if($nursery && !$nursery->verified)
                        <div class="alert alert-warning">
                            <i class="bi bi-hourglass-split me-2"></i>
                            Your request for <strong>{{ $nursery->nursery_name }}</strong> is pending admin review. You can update the details below.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('nursery.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nursery Name *</label>
                            <input type="text" name="nursery_name"
                                   value="{{ old('nursery_name', $nursery?->nursery_name) }}"
                                   class="form-control @error('nursery_name') is-invalid @enderror"
                                   placeholder="e.g. GreenLeaf Botanicals" required>
                            @error('nursery_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Address *</label>
                            <textarea name="address" rows="2"
                                      class="form-control @error('address') is-invalid @enderror"
                                      placeholder="Full nursery address" required>{{ old('address', $nursery?->address) }}</textarea>
                            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Description</label>
                            <textarea name="description" rows="3"
                                      class="form-control @error('description') is-invalid @enderror"
                                      placeholder="What plants or services does your nursery offer?">{{ old('description', $nursery?->description) }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-rc">
                                <i class="bi bi-send me-1"></i>{{ $nursery ? 'Update Request' : 'Submit Request' }}
                            </button>
                            <a href="{{ route('profile.show') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
