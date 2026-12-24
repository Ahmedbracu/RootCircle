<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ListingImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class ListingController extends Controller
{
    private const MAX_IMAGES = 5;

    /**
     * Browse marketplace listings (sale, exchange, adoption).
     */
    public function index(Request $request): View
    {
        $type   = $request->query('type', 'all');
        $status = $request->query('status', 'all');
        $query  = trim((string) $request->query('q', ''));

        $allowedTypes    = ['sale', 'exchange', 'adoption'];
        $allowedStatuses = ['available', 'reserved', 'sold', 'exchanged', 'adopted', 'closed'];

        $listings = Listing::with(['user', 'images'])
            ->withCount(['exchangeRequests', 'adoptionRequests'])
            ->whereIn('type', $allowedTypes)
            ->when(in_array($type, $allowedTypes, true), fn ($q) => $q->where('type', $type))
            ->when(in_array($status, $allowedStatuses, true), fn ($q) => $q->where('status', $status))
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('title', 'like', "%{$query}%")
                        ->orWhere('description', 'like', "%{$query}%");
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('listings.index', compact('listings', 'type', 'status', 'query'));
    }

    /**
     * Show the authenticated user's own listings.
     */
    public function myListings(Request $request): View
    {
        $type = $request->query('type', 'all');
        $allowedTypes = ['sale', 'exchange', 'adoption'];

        $listings = Auth::user()
            ->listings()
            ->with('images')
            ->withCount([
                'exchangeRequests',
                'exchangeRequests as pending_exchange_count' => fn ($q) => $q->where('status', 'pending'),
                'adoptionRequests',
                'adoptionRequests as pending_adoption_count' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->whereIn('type', $allowedTypes)
            ->when(in_array($type, $allowedTypes, true), fn ($q) => $q->where('type', $type))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('listings.mine', compact('listings', 'type'));
    }

    /**
     * Show the form to create a new listing.
     */
    public function create(Request $request): View
    {
        $defaultType = $request->query('type', 'sale');
        if (!in_array($defaultType, ['sale', 'exchange', 'adoption'], true)) {
            $defaultType = 'sale';
        }

        return view('listings.create', compact('defaultType'));
    }

    /**
     * Store a newly created listing and its images.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type'        => ['required', 'in:sale,exchange,adoption'],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'price'       => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'images'      => ['nullable', 'array', 'max:' . self::MAX_IMAGES],
            'images.*'    => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $listing = Auth::user()->listings()->create([
            'type'        => $validated['type'],
            'title'       => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price'       => $validated['type'] === 'sale' ? ($validated['price'] ?? null) : null,
            'status'      => 'available',
        ]);

        $this->storeImages($request, $listing);

        return redirect()->route('listings.show', $listing)
            ->with('success', 'Listing published successfully! 🌿');
    }

    /**
     * Show a single listing along with exchange/adoption request controls.
     */
    public function show(Listing $listing): View
    {
        $listing->load(['user', 'images']);

        $isOwner = $listing->user_id === Auth::id();

        $exchangeRequests = collect();
        $myExchangeRequest = null;

        if ($listing->type === 'exchange') {
            if ($isOwner) {
                $exchangeRequests = $listing->exchangeRequests()
                    ->with('requester')
                    ->latest()
                    ->get();
            } else {
                $myExchangeRequest = $listing->exchangeRequests()
                    ->where('requester_id', Auth::id())
                    ->first();
            }
        }

        $adoptionRequests = collect();
        $myAdoptionRequest = null;

        if ($listing->type === 'adoption') {
            if ($isOwner) {
                $adoptionRequests = $listing->adoptionRequests()
                    ->with('requester')
                    ->latest()
                    ->get();
            } else {
                $myAdoptionRequest = $listing->adoptionRequests()
                    ->where('requester_id', Auth::id())
                    ->first();
            }
        }

        return view('listings.show', compact(
            'listing',
            'isOwner',
            'exchangeRequests',
            'myExchangeRequest',
            'adoptionRequests',
            'myAdoptionRequest'
        ));
    }

    /**
     * Show the form to edit a listing (owner only).
     */
    public function edit(Listing $listing): View
    {
        $this->authoriseOwner($listing);
        $listing->load('images');

        return view('listings.edit', compact('listing'));
    }

    /**
     * Update a listing (owner only).
     */
    public function update(Request $request, Listing $listing): RedirectResponse
    {
        $this->authoriseOwner($listing);

        $validated = $request->validate([
            'type'        => ['required', 'in:sale,exchange,adoption'],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'price'       => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'status'      => ['required', 'in:available,reserved,sold,exchanged,adopted,closed'],
            'images'      => ['nullable', 'array', 'max:' . self::MAX_IMAGES],
            'images.*'    => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $newCount = $request->hasFile('images') ? count($request->file('images')) : 0;
        $existingCount = $listing->images()->count();

        if ($existingCount + $newCount > self::MAX_IMAGES) {
            return back()
                ->withInput()
                ->withErrors(['images' => 'A listing can have at most ' . self::MAX_IMAGES . ' images. Please remove some existing images first.']);
        }

        $listing->update([
            'type'        => $validated['type'],
            'title'       => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price'       => $validated['type'] === 'sale' ? ($validated['price'] ?? null) : null,
            'status'      => $validated['status'],
        ]);

        $this->storeImages($request, $listing);

        return redirect()->route('listings.show', $listing)
            ->with('success', 'Listing updated successfully.');
    }

    /**
     * Delete a listing and its images from disk (owner only).
     */
    public function destroy(Listing $listing): RedirectResponse
    {
        $this->authoriseOwner($listing);

        foreach ($listing->images as $image) {
            $this->deleteImageFile($image->image_url);
        }

        $listing->delete();

        return redirect()->route('listings.mine')
            ->with('success', 'Listing deleted.');
    }

    /**
     * Remove a single image from a listing (owner only).
     */
    public function destroyImage(Listing $listing, ListingImage $image): RedirectResponse
    {
        $this->authoriseOwner($listing);

        if ($image->listing_id !== $listing->id) {
            abort(404);
        }

        $this->deleteImageFile($image->image_url);
        $image->delete();

        return back()->with('success', 'Image removed.');
    }

    /**
     * Persist uploaded listing images directly under public/uploads/listings/.
     */
    private function storeImages(Request $request, Listing $listing): void
    {
        if (!$request->hasFile('images')) {
            return;
        }

        $uploadDir = public_path('uploads/listings');
        if (!File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }

        foreach ($request->file('images') as $file) {
            $filename = uniqid('listing_', true) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);

            $listing->images()->create([
                'image_url' => 'uploads/listings/' . $filename,
            ]);
        }
    }

    private function deleteImageFile(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }

    private function authoriseOwner(Listing $listing): void
    {
        if ($listing->user_id !== Auth::id()) {
            abort(403);
        }
    }
}
