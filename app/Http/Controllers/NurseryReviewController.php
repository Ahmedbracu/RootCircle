<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\NurseryProfile;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NurseryReviewController extends Controller
{
    /**
     * Store a new rating and review for a nursery.
     */
    public function store(Request $request, NurseryProfile $nursery): RedirectResponse
    {
        if ($nursery->user_id === Auth::id()) {
            return back()->with('error', 'You cannot review your own nursery.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body'   => ['nullable', 'string', 'max:2000'],
        ]);

        $alreadyReviewed = Review::where('reviewer_id', Auth::id())
            ->where('nursery_id', $nursery->id)
            ->exists();

        if ($alreadyReviewed) {
            return back()->with('error', 'You have already reviewed this nursery. You can edit your existing review below.');
        }

        Review::create([
            'reviewer_id' => Auth::id(),
            'nursery_id'  => $nursery->id,
            'rating'      => $validated['rating'],
            'body'        => $validated['body'] ?? null,
        ]);

        AppNotification::notify(
            $nursery->user_id,
            'nursery_review',
            Auth::user()->name . " left a {$validated['rating']}-star review on {$nursery->nursery_name}.",
            route('nurseries.show', $nursery)
        );

        return redirect()->route('nurseries.show', $nursery)
            ->with('success', 'Thank you! Your review has been posted.');
    }

    /**
     * Update an existing review (reviewer only).
     */
    public function update(Request $request, NurseryProfile $nursery, Review $review): RedirectResponse
    {
        if ($review->nursery_id !== $nursery->id) {
            abort(404);
        }

        if ($review->reviewer_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body'   => ['nullable', 'string', 'max:2000'],
        ]);

        $review->update([
            'rating' => $validated['rating'],
            'body'   => $validated['body'] ?? null,
        ]);

        return redirect()->route('nurseries.show', $nursery)
            ->with('success', 'Your review has been updated.');
    }

    /**
     * Delete a review (reviewer or admin).
     */
    public function destroy(NurseryProfile $nursery, Review $review): RedirectResponse
    {
        if ($review->nursery_id !== $nursery->id) {
            abort(404);
        }

        if ($review->reviewer_id !== Auth::id() && Auth::user()->role !== 'admin') {
            abort(403);
        }

        $review->delete();

        return redirect()->route('nurseries.show', $nursery)
            ->with('success', 'Review deleted.');
    }
}
