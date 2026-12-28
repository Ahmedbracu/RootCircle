<?php

namespace App\Http\Controllers;

use App\Models\AdoptionRequest;
use App\Models\AppNotification;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdoptionRequestController extends Controller
{
    /**
     * Show incoming/sent adoption requests and the user's adoption listings.
     */
    public function index(): View
    {
        $userId = Auth::id();

        $incomingRequests = AdoptionRequest::with(['listing.images', 'requester'])
            ->whereHas('listing', fn ($q) => $q->where('user_id', $userId)->where('type', 'adoption'))
            ->latest()
            ->get();

        $sentRequests = AdoptionRequest::with(['listing.images', 'listing.user'])
            ->where('requester_id', $userId)
            ->latest()
            ->get();

        $myAdoptionListings = Auth::user()
            ->listings()
            ->with('images')
            ->withCount([
                'adoptionRequests',
                'adoptionRequests as pending_adoption_count' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->where('type', 'adoption')
            ->latest()
            ->get();

        return view('adoptions.index', compact('incomingRequests', 'sentRequests', 'myAdoptionListings'));
    }

    /**
     * Submit an adoption request for an adoption listing.
     */
    public function store(Request $request, Listing $listing): RedirectResponse
    {
        if ($listing->type !== 'adoption') {
            return back()->with('error', 'This listing is not available for adoption.');
        }

        if ($listing->user_id === Auth::id()) {
            return back()->with('error', 'You cannot request to adopt your own plant.');
        }

        if ($listing->status !== 'available') {
            return back()->with('error', 'This plant is no longer available for adoption.');
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1500'],
        ]);

        $alreadyExists = AdoptionRequest::where('listing_id', $listing->id)
            ->where('requester_id', Auth::id())
            ->exists();

        if ($alreadyExists) {
            return back()->with('error', 'You have already submitted an adoption request for this plant.');
        }

        AdoptionRequest::create([
            'listing_id'   => $listing->id,
            'requester_id' => Auth::id(),
            'status'       => 'pending',
            'message'      => $validated['message'],
        ]);

        AppNotification::notify(
            $listing->user_id,
            'adoption_request',
            Auth::user()->name . " submitted an adoption request for \"{$listing->title}\".",
            route('adoptions.index')
        );

        return back()->with('success', 'Adoption request submitted! The owner will review your request.');
    }

    /**
     * Accept an incoming adoption request (listing owner only).
     */
    public function accept(AdoptionRequest $adoptionRequest): RedirectResponse
    {
        $listing = $adoptionRequest->listing;

        if ($listing->user_id !== Auth::id()) {
            abort(403);
        }

        if ($adoptionRequest->status !== 'pending') {
            return back()->with('error', 'Only pending adoption requests can be accepted.');
        }

        $declinedRequesterIds = [];

        DB::transaction(function () use ($adoptionRequest, $listing, &$declinedRequesterIds): void {
            $adoptionRequest->update(['status' => 'accepted']);

            $declinedRequesterIds = $listing->adoptionRequests()
                ->where('id', '!=', $adoptionRequest->id)
                ->where('status', 'pending')
                ->pluck('requester_id')
                ->unique()
                ->all();

            $listing->adoptionRequests()
                ->where('id', '!=', $adoptionRequest->id)
                ->where('status', 'pending')
                ->update(['status' => 'declined']);

            $listing->update(['status' => 'adopted']);
        });

        AppNotification::notify(
            $adoptionRequest->requester_id,
            'adoption_accepted',
            Auth::user()->name . " accepted your adoption request for \"{$listing->title}\"!",
            route('adoptions.index')
        );

        foreach ($declinedRequesterIds as $requesterId) {
            AppNotification::notify(
                (int) $requesterId,
                'adoption_declined',
                "The adoption listing \"{$listing->title}\" was adopted by another grower.",
                route('adoptions.index')
            );
        }

        return back()->with('success', 'Adoption request accepted! Other pending requests were declined and the listing is now marked as adopted.');
    }

    /**
     * Decline an incoming adoption request (listing owner only).
     */
    public function decline(AdoptionRequest $adoptionRequest): RedirectResponse
    {
        $listing = $adoptionRequest->listing;

        if ($listing->user_id !== Auth::id()) {
            abort(403);
        }

        if ($adoptionRequest->status !== 'pending') {
            return back()->with('error', 'Only pending adoption requests can be declined.');
        }

        $adoptionRequest->update(['status' => 'declined']);

        AppNotification::notify(
            $adoptionRequest->requester_id,
            'adoption_declined',
            Auth::user()->name . " declined your adoption request for \"{$listing->title}\".",
            route('adoptions.index')
        );

        return back()->with('success', 'Adoption request declined.');
    }

    /**
     * Withdraw a pending adoption request (requester only).
     */
    public function destroy(AdoptionRequest $adoptionRequest): RedirectResponse
    {
        if ($adoptionRequest->requester_id !== Auth::id()) {
            abort(403);
        }

        if ($adoptionRequest->status !== 'pending') {
            return back()->with('error', 'Only pending adoption requests can be withdrawn.');
        }

        $adoptionRequest->delete();

        return back()->with('success', 'Adoption request withdrawn.');
    }
}
