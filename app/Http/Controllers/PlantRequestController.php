<?php

namespace App\Http\Controllers;

use App\Models\PlantRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PlantRequestController extends Controller
{
    /**
     * Browse community plant & seed requests with filtering and search.
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $tab    = $request->input('tab', 'open'); // open | fulfilled | all | mine | responses
        $search = trim((string) $request->input('q', ''));

        $query = PlantRequest::with('requester')
            ->withCount('responses')
            ->latest();

        if ($tab === 'open') {
            $query->where('status', 'open');
        } elseif ($tab === 'fulfilled') {
            $query->where('status', 'fulfilled');
        } elseif ($tab === 'mine') {
            $query->where('requester_id', $userId);
        } elseif ($tab === 'responses') {
            $query->whereHas('responses', fn ($q) => $q->where('responder_id', $userId));
        } else {
            $tab = 'all';
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('requested_plant_or_seed', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $plantRequests = $query->paginate(12)->withQueryString();

        $counts = [
            'open'      => PlantRequest::where('status', 'open')->count(),
            'fulfilled' => PlantRequest::where('status', 'fulfilled')->count(),
            'all'       => PlantRequest::count(),
            'mine'      => PlantRequest::where('requester_id', $userId)->count(),
            'responses' => PlantRequest::whereHas('responses', fn ($q) => $q->where('responder_id', $userId))->count(),
        ];

        return view('plant-requests.index', compact('plantRequests', 'tab', 'search', 'counts'));
    }

    /**
     * Show the form for creating a new plant or seed request.
     */
    public function create(): View
    {
        return view('plant-requests.create');
    }

    /**
     * Store a newly created plant or seed request.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'requested_plant_or_seed' => ['required', 'string', 'max:255'],
            'description'             => ['nullable', 'string', 'max:2000'],
        ]);

        $plantRequest = PlantRequest::create([
            'requester_id'            => Auth::id(),
            'requested_plant_or_seed' => $validated['requested_plant_or_seed'],
            'description'             => $validated['description'] ?? null,
            'status'                  => 'open',
        ]);

        return redirect()->route('plant-requests.show', $plantRequest)
            ->with('success', 'Your plant/seed request has been posted!');
    }

    /**
     * Display a specific plant request and its responses.
     */
    public function show(PlantRequest $plantRequest): View
    {
        $plantRequest->load([
            'requester',
            'responses' => fn ($q) => $q->with(['responder', 'listing.images'])->latest(),
        ]);

        $userListings = collect();
        $userAlreadyResponded = false;

        if (Auth::id() !== $plantRequest->requester_id) {
            $userListings = Auth::user()
                ->listings()
                ->where('status', 'available')
                ->latest()
                ->get();

            $userAlreadyResponded = $plantRequest->responses
                ->contains(fn ($r) => $r->responder_id === Auth::id() && $r->status === 'pending');
        }

        return view('plant-requests.show', compact('plantRequest', 'userListings', 'userAlreadyResponded'));
    }

    /**
     * Show edit form (requester only).
     */
    public function edit(PlantRequest $plantRequest): View
    {
        if ($plantRequest->requester_id !== Auth::id()) {
            abort(403);
        }

        return view('plant-requests.edit', compact('plantRequest'));
    }

    /**
     * Update a plant request (requester only).
     */
    public function update(Request $request, PlantRequest $plantRequest): RedirectResponse
    {
        if ($plantRequest->requester_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'requested_plant_or_seed' => ['required', 'string', 'max:255'],
            'description'             => ['nullable', 'string', 'max:2000'],
            'status'                  => ['nullable', 'in:open,fulfilled,closed'],
        ]);

        $plantRequest->update([
            'requested_plant_or_seed' => $validated['requested_plant_or_seed'],
            'description'             => $validated['description'] ?? null,
            'status'                  => $validated['status'] ?? $plantRequest->status,
        ]);

        return redirect()->route('plant-requests.show', $plantRequest)
            ->with('success', 'Plant request updated.');
    }

    /**
     * Quickly change a plant request's status (requester only).
     */
    public function updateStatus(Request $request, PlantRequest $plantRequest): RedirectResponse
    {
        if ($plantRequest->requester_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:open,fulfilled,closed'],
        ]);

        $plantRequest->update(['status' => $validated['status']]);

        return back()->with('success', 'Request status updated to ' . ucfirst($validated['status']) . '.');
    }

    /**
     * Delete a plant request (requester or admin).
     */
    public function destroy(PlantRequest $plantRequest): RedirectResponse
    {
        if ($plantRequest->requester_id !== Auth::id() && Auth::user()->role !== 'admin') {
            abort(403);
        }

        $plantRequest->delete();

        return redirect()->route('plant-requests.index')
            ->with('success', 'Plant request deleted.');
    }
}
