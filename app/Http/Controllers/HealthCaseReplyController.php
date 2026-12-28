<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\HealthCase;
use App\Models\HealthCaseReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HealthCaseReplyController extends Controller
{
    /**
     * Post advice / a reply on a health case.
     */
    public function store(Request $request, HealthCase $healthCase): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        HealthCaseReply::create([
            'health_case_id' => $healthCase->id,
            'user_id'        => Auth::id(),
            'body'           => $validated['body'],
        ]);

        AppNotification::notify(
            $healthCase->user_id,
            'health_case_reply',
            Auth::user()->name . " replied to your health case \"{$healthCase->title}\".",
            route('health-cases.show', $healthCase)
        );

        return redirect()->route('health-cases.show', $healthCase)
            ->with('success', 'Your advice has been posted.');
    }

    /**
     * Delete a reply (reply author, case owner, or admin).
     */
    public function destroy(HealthCase $healthCase, HealthCaseReply $reply): RedirectResponse
    {
        if ($reply->health_case_id !== $healthCase->id) {
            abort(404);
        }

        $user = Auth::user();
        if (
            $reply->user_id !== $user->id
            && $healthCase->user_id !== $user->id
            && $user->role !== 'admin'
        ) {
            abort(403);
        }

        $reply->delete();

        return redirect()->route('health-cases.show', $healthCase)
            ->with('success', 'Reply deleted.');
    }
}
