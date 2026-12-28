<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Listing;
use App\Models\PlantRequest;
use App\Models\PlantRequestResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PlantRequestResponseController extends Controller
{
    /**
     * Submit a response/offer to another user's open plant request.
     */
    public function store(Request $request, PlantRequest $plantRequest): RedirectResponse
    {
        if ($plantRequest->requester_id === Auth::id()) {
            return back()->with('error', 'You cannot respond to your own plant request.');
        }

        if ($plantRequest->status !== 'open') {
            return back()->with('error', 'This plant request is no longer open for responses.');
        }

        $validated = $request->validate([
            'message'    => ['required', 'string', 'max:1500'],
            'listing_id' => ['nullable', 'exists:listings,id'],
        ]);

        $listingId = $validated['listing_id'] ?? null;
        if ($listingId) {
            $ownsListing = Listing::where('id', $listingId)
                ->where('user_id', Auth::id())
                ->exists();

            if (! $ownsListing) {
                return back()->withErrors(['listing_id' => 'You can only attach one of your own listings.'])->withInput();
            }
        }

        $alreadyPending = PlantRequestResponse::where('plant_request_id', $plantRequest->id)
            ->where('responder_id', Auth::id())
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            return back()->with('error', 'You already have a pending response on this request.');
        }

        PlantRequestResponse::create([
            'plant_request_id' => $plantRequest->id,
            'responder_id'     => Auth::id(),
            'listing_id'       => $listingId,
            'message'          => $validated['message'],
            'status'           => 'pending',
        ]);

        AppNotification::notify(
            $plantRequest->requester_id,
            'plant_request_response',
            Auth::user()->name . " responded to your request for \"{$plantRequest->requested_plant_or_seed}\".",
            route('plant-requests.show', $plantRequest)
        );

        return redirect()->route('plant-requests.show', $plantRequest)
            ->with('success', 'Your response has been sent!');
    }

    /**
     * Accept a response (requester only). Marks request as fulfilled and declines other pending responses.
     */
    public function accept(PlantRequestResponse $response): RedirectResponse
    {
        $plantRequest = $response->plantRequest;

        if ($plantRequest->requester_id !== Auth::id()) {
            abort(403);
        }

        if ($response->status !== 'pending') {
            return back()->with('error', 'Only pending responses can be accepted.');
        }

        $declinedResponderIds = [];

        DB::transaction(function () use ($response, $plantRequest, &$declinedResponderIds): void {
            $response->update(['status' => 'accepted']);

            $otherPending = $plantRequest->responses()
                ->where('id', '!=', $response->id)
                ->where('status', 'pending')
                ->get();

            $declinedResponderIds = $otherPending->pluck('responder_id')->unique()->all();

            $plantRequest->responses()
                ->where('id', '!=', $response->id)
                ->where('status', 'pending')
                ->update(['status' => 'declined']);

            $plantRequest->update(['status' => 'fulfilled']);
        });

        AppNotification::notify(
            $response->responder_id,
            'plant_request_accepted',
            Auth::user()->name . " accepted your response for \"{$plantRequest->requested_plant_or_seed}\"!",
            route('plant-requests.show', $plantRequest)
        );

        foreach ($declinedResponderIds as $responderId) {
            AppNotification::notify(
                (int) $responderId,
                'plant_request_declined',
                "The request for \"{$plantRequest->requested_plant_or_seed}\" was fulfilled by another offer.",
                route('plant-requests.show', $plantRequest)
            );
        }

        return back()->with('success', 'Response accepted! Request is now marked as fulfilled.');
    }

    /**
     * Decline a response (requester only).
     */
    public function decline(PlantRequestResponse $response): RedirectResponse
    {
        $plantRequest = $response->plantRequest;

        if ($plantRequest->requester_id !== Auth::id()) {
            abort(403);
        }

        if ($response->status !== 'pending') {
            return back()->with('error', 'Only pending responses can be declined.');
        }

        $response->update(['status' => 'declined']);

        AppNotification::notify(
            $response->responder_id,
            'plant_request_declined',
            Auth::user()->name . " declined your response for \"{$plantRequest->requested_plant_or_seed}\".",
            route('plant-requests.show', $plantRequest)
        );

        return back()->with('success', 'Response declined.');
    }

    /**
     * Withdraw a pending response (responder only) or remove as admin.
     */
    public function destroy(PlantRequestResponse $response): RedirectResponse
    {
        $user = Auth::user();

        if ($response->responder_id !== $user->id && $user->role !== 'admin') {
            abort(403);
        }

        if ($response->status !== 'pending' && $user->role !== 'admin') {
            return back()->with('error', 'Only pending responses can be withdrawn.');
        }

        $response->delete();

        return back()->with('success', 'Response withdrawn.');
    }
}
