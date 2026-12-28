<?php

namespace App\Http\Controllers;

use App\Models\HealthCase;
use App\Models\HealthCaseUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class HealthCaseUpdateController extends Controller
{
    /**
     * Add a progress update (photo and/or note) to a health case (owner only).
     */
    public function store(Request $request, HealthCase $healthCase): RedirectResponse
    {
        if ($healthCase->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'note'  => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if (empty($validated['note']) && !$request->hasFile('photo')) {
            return back()->withErrors(['note' => 'Please add a progress note or upload a photo.'])->withInput();
        }

        $photoUrl = null;
        if ($request->hasFile('photo')) {
            $uploadDir = public_path('uploads/health_cases');
            if (!File::isDirectory($uploadDir)) {
                File::makeDirectory($uploadDir, 0755, true);
            }
            $file     = $request->file('photo');
            $filename = uniqid('hc_', true) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $photoUrl = 'uploads/health_cases/' . $filename;
        }

        HealthCaseUpdate::create([
            'health_case_id' => $healthCase->id,
            'photo_url'      => $photoUrl,
            'note'           => $validated['note'] ?? null,
        ]);

        return redirect()->route('health-cases.show', $healthCase)
            ->with('success', 'Progress update added.');
    }

    /**
     * Delete a progress update and its photo from disk (case owner or admin).
     */
    public function destroy(HealthCase $healthCase, HealthCaseUpdate $update): RedirectResponse
    {
        if ($update->health_case_id !== $healthCase->id) {
            abort(404);
        }

        if ($healthCase->user_id !== Auth::id() && Auth::user()->role !== 'admin') {
            abort(403);
        }

        if ($update->photo_url && File::exists(public_path($update->photo_url))) {
            File::delete(public_path($update->photo_url));
        }

        $update->delete();

        return redirect()->route('health-cases.show', $healthCase)
            ->with('success', 'Update removed.');
    }
}
