<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MessageController extends Controller
{
    /**
     * Show the authenticated user's inbox and option to start a new chat.
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $search = trim((string) $request->input('q', ''));

        $conversations = $this->buildConversations($userId);

        $directoryUsers = collect();
        if ($search !== '') {
            $directoryUsers = User::where('id', '!=', $userId)
                ->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('location', 'like', "%{$search}%");
                })
                ->orderBy('name')
                ->take(12)
                ->get();
        } else {
            $partnerIds = $conversations->pluck('partner.id')->all();
            $directoryUsers = User::where('id', '!=', $userId)
                ->when(! empty($partnerIds), fn ($q) => $q->whereNotIn('id', $partnerIds))
                ->orderBy('name')
                ->take(8)
                ->get();
        }

        return view('messages.index', compact('conversations', 'directoryUsers', 'search'));
    }

    /**
     * Show a private message thread between the authenticated user and another user.
     */
    public function show(User $user): View|RedirectResponse
    {
        $authId = Auth::id();

        if ($user->id === $authId) {
            return redirect()->route('messages.index')
                ->with('error', 'You cannot start a conversation with yourself.');
        }

        // Mark incoming unread messages from this user as read
        Message::where('sender_id', $user->id)
            ->where('receiver_id', $authId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        // Also mark unread new_message notifications from this sender as read
        AppNotification::where('user_id', $authId)
            ->where('type', 'new_message')
            ->whereNull('read_at')
            ->get()
            ->each(function (AppNotification $notification) use ($user): void {
                if ((int) ($notification->data['actor_id'] ?? 0) === $user->id) {
                    $notification->markAsRead();
                }
            });

        $thread = Message::with(['sender', 'receiver'])
            ->where(function ($q) use ($authId, $user): void {
                $q->where('sender_id', $authId)->where('receiver_id', $user->id);
            })
            ->orWhere(function ($q) use ($authId, $user): void {
                $q->where('sender_id', $user->id)->where('receiver_id', $authId);
            })
            ->orderBy('created_at')
            ->get();

        $conversations = $this->buildConversations($authId);

        return view('messages.show', [
            'partner'       => $user,
            'thread'        => $thread,
            'conversations' => $conversations,
        ]);
    }

    /**
     * Send a new private message to another user.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        $authUser = Auth::user();

        if ($user->id === $authUser->id) {
            return back()->with('error', 'You cannot send a message to yourself.');
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        Message::create([
            'sender_id'   => $authUser->id,
            'receiver_id' => $user->id,
            'body'        => trim($validated['body']),
        ]);

        // Coalesce repeated unread message notifications from the same sender
        $existing = AppNotification::where('user_id', $user->id)
            ->where('type', 'new_message')
            ->whereNull('read_at')
            ->latest()
            ->get()
            ->first(fn (AppNotification $n) => (int) ($n->data['actor_id'] ?? 0) === $authUser->id);

        if ($existing) {
            $count = (int) ($existing->data['count'] ?? 1) + 1;
            $existing->update([
                'data' => [
                    'message'    => "{$authUser->name} sent you {$count} new messages.",
                    'url'        => route('messages.show', $authUser),
                    'actor_id'   => $authUser->id,
                    'actor_name' => $authUser->name,
                    'count'      => $count,
                ],
                'updated_at' => now(),
            ]);
        } else {
            AppNotification::notify(
                $user->id,
                'new_message',
                "{$authUser->name} sent you a private message.",
                route('messages.show', $authUser),
                ['count' => 1]
            );
        }

        return redirect()->route('messages.show', $user)
            ->with('success', 'Message sent.');
    }

    /**
     * Delete a message sent by the authenticated user.
     */
    public function destroy(Message $message): RedirectResponse
    {
        if ($message->sender_id !== Auth::id()) {
            abort(403);
        }

        $partnerId = $message->receiver_id;
        $message->delete();

        return redirect()->route('messages.show', $partnerId)
            ->with('success', 'Message deleted.');
    }

    /**
     * Build ordered conversation summaries for the given user.
     */
    private function buildConversations(int $userId): Collection
    {
        $messages = Message::with(['sender', 'receiver'])
            ->where('sender_id', $userId)
            ->orWhere('receiver_id', $userId)
            ->latest()
            ->get();

        $conversations = collect();

        foreach ($messages as $msg) {
            $partner = $msg->sender_id === $userId ? $msg->receiver : $msg->sender;
            if (! $partner || $conversations->has($partner->id)) {
                continue;
            }

            $unreadCount = $messages
                ->where('sender_id', $partner->id)
                ->where('receiver_id', $userId)
                ->whereNull('read_at')
                ->count();

            $conversations->put($partner->id, [
                'partner'      => $partner,
                'last_message' => $msg,
                'unread_count' => $unreadCount,
            ]);
        }

        return $conversations->values();
    }
}
