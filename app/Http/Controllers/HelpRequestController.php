<?php

namespace App\Http\Controllers;

use App\Models\HelpRequest;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HelpRequestController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $requests = HelpRequest::with(['post', 'resolver'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $removedPosts = Post::onlyTrashed()
            ->where('user_id', $user->id)
            ->latest('deleted_at')
            ->get();

        return view('help.index', compact('requests', 'removedPosts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
            'post_id' => ['nullable', 'integer'],
        ]);

        $postId = null;
        if (! empty($validated['post_id'])) {
            $post = Post::withTrashed()
                ->where('id', $validated['post_id'])
                ->where('user_id', Auth::id())
                ->first();
            $postId = $post?->id;
        }

        HelpRequest::create([
            'user_id' => Auth::id(),
            'post_id' => $postId,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status'  => 'open',
        ]);

        return redirect()->route('help.index')
            ->with('success', 'Your help request has been sent to the admin team.');
    }
}
