<?php
namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Post;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{
    public function store(Request $request, Post $post)
    {
        $request->validate(['body' => ['required', 'string', 'max:1000']]);

        $post->comments()->create([
            'user_id' => Auth::id(),
            'body'    => $request->body,
        ]);

        AppNotification::notify(
            $post->user_id,
            'post_commented',
            Auth::user()->name . ' commented on your post.',
            route('feed.index', ['tab' => 'discover'])
        );

        return back()->with('success', 'Comment added!');
    }

    public function destroy(Comment $comment)
    {
        if ($comment->user_id !== Auth::id()) {
            abort(403);
        }
        $comment->delete();
        return back()->with('success', 'Comment deleted.');
    }
}
