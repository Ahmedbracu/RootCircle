<?php

namespace App\Http\Controllers;

use App\Models\NurseryProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NurseryProfileController extends Controller
{
    public function create(): View
    {
        $nursery = Auth::user()->nurseryProfile;

        return view('nursery.apply', compact('nursery'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user->nurseryProfile && $user->nurseryProfile->verified) {
            return redirect()->route('profile.show')
                ->with('success', 'Your nursery is already verified.');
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

        return redirect()->route('profile.show')
            ->with('success', 'Nursery verification request submitted! An admin will review it.');
    }
}
