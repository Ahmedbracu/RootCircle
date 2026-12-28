<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\ExchangeRequest;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExchangeRequestController extends Controller
{
    /**
     * Show incoming and sent exchange requests for the authenticated user.
     */
    public function index(): View
    {
        $userId = Auth::id();

        $incomingRequests = ExchangeRequest::with(['listing.images', 'requester'])
            ->whereHas('listing', fn ($q) => $q->where('user_id', $userId)->where('type', 'exchange'))
            ->latest()
            ->get();

        $sentRequests = ExchangeRequest::with(['listing.images', 'listing.user'])
            ->where('requester_id', $userId)
            ->latest()
            ->get();

        $myExchangeListings = Auth::user()
            ->listings()
            ->with('images')
            ->withCount([
                'exchangeRequests',
                'exchangeRequests as pending_exchange_count' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->where('type', 'exchange')
            ->latest()
            ->get();

        return view('exchanges.index', compact('incomingRequests', 'sentRequests', 'myExchangeListings'));
    }

    /**
     * Submit an exchange offer for an exchange listing.
     */
    public function store(Request $request, Listing $listing): RedirectResponse
    {
        if ($listing->type !== 'exchange') {
            return back()->with('error', 'This listing is not open for exchange.');
        }

        if ($listing->user_id === Auth::id()) {
            return back()->with('error', 'You cannot send an exchange request for your own listing.');
        }

        if ($listing->status !== 'available') {
            return back()->with('error', 'This listing is no longer available for exchange.');
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1500'],
        ]);

        $alreadyExists = ExchangeRequest::where('listing_id', $listing->id)
            ->where('requester_id', Auth::id())
            ->exists();

        if ($alreadyExists) {
            return back()->with('error', 'You have already submitted an exchange request for this listing.');
        }

        ExchangeRequest::create([
            'listing_id'   => $listing->id,
            'requester_id' => Auth::id(),
            'status'       => 'pending',
            'message'      => $validated['message'],
        ]);

        AppNotification::notify(
            $listing->user_id,
            'exchange_request',
            Auth::user()->name . " sent an exchange offer for \"{$listing->title}\".",
            route('exchanges.index')
        );

        return back()->with('success', 'Exchange offer sent! The owner can now accept or decline it.');
    }

    /**
     * Accept an incoming exchange offer (listing owner only).
     */
    public function accept(ExchangeRequest $exchangeRequest): RedirectResponse
    {
        $listing = $exchangeRequest->listing;

        if ($listing->user_id !== Auth::id()) {
            abort(403);
        }

        if ($exchangeRequest->status !== 'pending') {
            return back()->with('error', 'Only pending exchange requests can be accepted.');
        }

        $declinedRequesterIds = [];

        DB::transaction(function () use ($exchangeRequest, $listing, &$declinedRequesterIds): void {
            $exchangeRequest->update(['status' => 'accepted']);

            $declinedRequesterIds = $listing->exchangeRequests()
                ->where('id', '!=', $exchangeRequest->id)
                ->where('status', 'pending')
                ->pluck('requester_id')
                ->unique()
                ->all();

            $listing->exchangeRequests()
                ->where('id', '!=', $exchangeRequest->id)
                ->where('status', 'pending')
                ->update(['status' => 'declined']);

            $listing->update(['status' => 'exchanged']);
        });

        AppNotification::notify(
            $exchangeRequest->requester_id,
            'exchange_accepted',
            Auth::user()->name . " accepted your exchange offer for \"{$listing->title}\"!",
            route('exchanges.index')
        );

        foreach ($declinedRequesterIds as $requesterId) {
            AppNotification::notify(
                (int) $requesterId,
                'exchange_declined',
                "The exchange listing \"{$listing->title}\" was completed with another offer.",
                route('exchanges.index')
            );
        }

        return back()->with('success', 'Exchange offer accepted! Other pending offers were declined and the listing is now marked as exchanged.');
    }

    /**
     * Decline an incoming exchange offer (listing owner only).
     */
    public function decline(ExchangeRequest $exchangeRequest): RedirectResponse
    {
        $listing = $exchangeRequest->listing;

        if ($listing->user_id !== Auth::id()) {
            abort(403);
        }

        if ($exchangeRequest->status !== 'pending') {
            return back()->with('error', 'Only pending exchange requests can be declined.');
        }

        $exchangeRequest->update(['status' => 'declined']);

        AppNotification::notify(
            $exchangeRequest->requester_id,
            'exchange_declined',
            Auth::user()->name . " declined your exchange offer for \"{$listing->title}\".",
            route('exchanges.index')
        );

        return back()->with('success', 'Exchange offer declined.');
    }

    /**
     * Withdraw a pending exchange request (requester only).
     */
    public function destroy(ExchangeRequest $exchangeRequest): RedirectResponse
    {
        if ($exchangeRequest->requester_id !== Auth::id()) {
            abort(403);
        }

        if ($exchangeRequest->status !== 'pending') {
            return back()->with('error', 'Only pending exchange requests can be withdrawn.');
        }

        $exchangeRequest->delete();

        return back()->with('success', 'Exchange request withdrawn.');
    }
}
