<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reportable_type' => ['required', 'in:post,user,comment'],
            'reportable_id'   => ['required', 'integer'],
            'reason'          => ['required', 'string', 'max:1000'],
        ]);

        $modelClass = match ($validated['reportable_type']) {
            'post'    => Post::class,
            'user'    => User::class,
            'comment' => Comment::class,
        };

        $target = $modelClass::findOrFail($validated['reportable_id']);

        if ($target instanceof User && ($target->id === Auth::id() || $target->role === 'admin')) {
            return back()->with('error', 'You cannot report this account.');
        }

        if ($target instanceof Post && $target->user_id === Auth::id()) {
            return back()->with('error', 'You cannot report your own post.');
        }

        $alreadyReported = Report::where('reporter_id', Auth::id())
            ->where('reportable_type', $modelClass)
            ->where('reportable_id', $target->id)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyReported) {
            return back()->with('error', 'You have already submitted a pending report for this item.');
        }

        Report::create([
            'reporter_id'     => Auth::id(),
            'reportable_type' => $modelClass,
            'reportable_id'   => $target->id,
            'reason'          => $validated['reason'],
            'status'          => 'pending',
        ]);

        return back()->with('success', 'Report submitted. An admin will review it shortly.');
    }
}
