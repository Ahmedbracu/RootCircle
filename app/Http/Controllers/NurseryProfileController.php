<?php

namespace App\Http\Controllers;

use App\Models\NurseryProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NurseryProfileController extends Controller
{
    /**
     * Browse the nursery directory with search, filter, and rating sorting.
     */
    public function index(Request $request): View
    {
        $query  = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'all'); // all | verified | pending
        $sort   = $request->query('sort', 'top_rated'); // top_rated | latest

        $nurseries = NurseryProfile::with('user')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->when($status === 'verified', fn ($q) => $q->where('verified', true))
            ->when($status === 'pending', fn ($q) => $q->where('verified', false))
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('nursery_name', 'like', "%{$query}%")
                        ->orWhere('address', 'like', "%{$query}%")
                        ->orWhere('description', 'like', "%{$query}%");
                });
            })
            ->when(
                $sort === 'top_rated',
                fn ($q) => $q->orderByDesc('verified')->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count'),
                fn ($q) => $q->latest()
            )
            ->paginate(12)
            ->withQueryString();

        $myNursery = Auth::user()->nurseryProfile;

        return view('nursery.index', compact('nurseries', 'query', 'status', 'sort', 'myNursery'));
    }

    /**
     * Display a nursery profile with its business details, rating breakdown, and reviews.
     */
    public function show(NurseryProfile $nursery): View
    {
        $nursery->load('user');

        $reviews = $nursery->reviews()
            ->with('reviewer')
            ->latest()
            ->get();

        $reviewCount   = $reviews->count();
        $averageRating = $reviewCount > 0 ? round($reviews->avg('rating'), 1) : 0.0;

        $ratingCounts = [];
        for ($star = 5; $star >= 1; $star--) {
            $ratingCounts[$star] = $reviews->where('rating', $star)->count();
        }

        $isOwner  = $nursery->user_id === Auth::id();
        $myReview = $isOwner ? null : $reviews->firstWhere('reviewer_id', Auth::id());

        return view('nursery.show', compact(
            'nursery',
            'reviews',
            'reviewCount',
            'averageRating',
            'ratingCounts',
            'isOwner',
            'myReview'
        ));
    }

    /**
     * Show the application form for nursery verification (existing route preserved).
     */
    public function create(): View
    {
        $nursery = Auth::user()->nurseryProfile;

        return view('nursery.apply', compact('nursery'));
    }

    /**
     * Submit or update a nursery profile and verification request.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user->nurseryProfile && $user->nurseryProfile->verified) {
            return redirect()->route('nursery.manage')
                ->with('success', 'Your nursery is already verified. You can manage your business details here.');
        }

        $validated = $request->validate([
            'nursery_name' => ['required', 'string', 'max:255'],
            'address'      => ['required', 'string', 'max:1000'],
            'description'  => ['nullable', 'string', 'max:2000'],
        ]);

        NurseryProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'nursery_name' => $validated['nursery_name'],
                'address'      => $validated['address'],
                'description'  => $validated['description'] ?? null,
                'verified'     => false,
                'verified_at'  => null,
            ]
        );

        return redirect()->route('nursery.manage')
            ->with('success', 'Nursery verification request submitted! An admin will review it.');
    }

    /**
     * Nursery owner dashboard to manage business info and verification status.
     */
    public function manage(): View
    {
        $nursery = Auth::user()->nurseryProfile;

        $reviews       = collect();
        $reviewCount   = 0;
        $averageRating = 0.0;

        if ($nursery) {
            $reviews = $nursery->reviews()
                ->with('reviewer')
                ->latest()
                ->get();
            $reviewCount   = $reviews->count();
            $averageRating = $reviewCount > 0 ? round($reviews->avg('rating'), 1) : 0.0;
        }

        return view('nursery.manage', compact('nursery', 'reviews', 'reviewCount', 'averageRating'));
    }

    /**
     * Update nursery business information while preserving existing verification status.
     */
    public function update(Request $request): RedirectResponse
    {
        $user    = Auth::user();
        $nursery = $user->nurseryProfile;

        $validated = $request->validate([
            'nursery_name' => ['required', 'string', 'max:255'],
            'address'      => ['required', 'string', 'max:1000'],
            'description'  => ['nullable', 'string', 'max:2000'],
        ]);

        if ($nursery) {
            $nursery->update([
                'nursery_name' => $validated['nursery_name'],
                'address'      => $validated['address'],
                'description'  => $validated['description'] ?? null,
            ]);

            return redirect()->route('nursery.manage')
                ->with('success', 'Nursery business details updated successfully.');
        }

        NurseryProfile::create([
            'user_id'      => $user->id,
            'nursery_name' => $validated['nursery_name'],
            'address'      => $validated['address'],
            'description'  => $validated['description'] ?? null,
            'verified'     => false,
            'verified_at'  => null,
        ]);

        return redirect()->route('nursery.manage')
            ->with('success', 'Nursery profile created and submitted for verification!');
    }

    /**
     * Explicitly submit or refresh a verification request for the current user's nursery.
     */
    public function requestVerification(): RedirectResponse
    {
        $nursery = Auth::user()->nurseryProfile;

        if (!$nursery) {
            return redirect()->route('nursery.apply')
                ->with('error', 'Please fill in your nursery business details first.');
        }

        if ($nursery->verified) {
            return back()->with('success', 'Your nursery is already verified.');
        }

        $nursery->touch();

        return back()->with('success', 'Your verification request is active and awaiting admin review.');
    }
}
