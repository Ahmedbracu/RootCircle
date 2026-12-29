<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Comment;
use App\Models\HelpRequest;
use App\Models\NurseryProfile;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $stats = [
            'users'             => User::where('role', '!=', 'admin')->count(),
            'posts'             => Post::count(),
            'pending_reports'   => Report::where('status', 'pending')->count(),
            'pending_nurseries' => NurseryProfile::where('verified', false)->count(),
            'open_help'         => HelpRequest::where('status', 'open')->count(),
        ];

        $recentUsers = User::where('role', '!=', 'admin')
            ->latest()->take(5)->get();

        $recentPosts = Post::with('user')->latest()->take(5)->get();

        $recentReports = Report::with(['reporter', 'reportable'])
            ->where('status', 'pending')
            ->latest()->take(5)->get();

        $pendingNurseries = NurseryProfile::with('user')
            ->where('verified', false)
            ->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'stats',
            'recentUsers',
            'recentPosts',
            'recentReports',
            'pendingNurseries'
        ));
    }

    public function users(Request $request): View
    {
        $query = User::where('role', '!=', 'admin');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && in_array($request->input('role'), ['user', 'nursery'])) {
            $query->where('role', $request->input('role'));
        }

        $users = $query->latest()->paginate(20)->withQueryString();

        return view('admin.users', compact('users'));
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        if ($user->role === 'admin') {
            abort(403);
        }

        $request->validate([
            'role' => ['required', 'in:user,nursery'],
        ]);

        $user->role = $request->input('role');
        $user->save();

        return back()->with('success', "Updated {$user->name}'s role to {$user->role}.");
    }

    public function deleteUser(User $user): RedirectResponse
    {
        if ($user->role === 'admin') {
            abort(403);
        }

        $user->delete();

        return back()->with('success', 'User deleted.');
    }

    public function posts(Request $request): View
    {
        $tab = $request->input('tab', 'active');

        if ($tab === 'removed') {
            $posts = Post::onlyTrashed()->with('user')->latest('deleted_at')->paginate(20)->withQueryString();
        } else {
            $tab = 'active';
            $posts = Post::with('user')->latest()->paginate(20)->withQueryString();
        }

        $counts = [
            'active'  => Post::count(),
            'removed' => Post::onlyTrashed()->count(),
        ];

        return view('admin.posts', compact('posts', 'tab', 'counts'));
    }

    public function deletePost(Post $post): RedirectResponse
    {
        $ownerId = $post->user_id;
        $postId = $post->id;

        // Soft-delete so admin can later revive it if the user appeals via Ask Help
        $post->delete();

        AppNotification::notify(
            $ownerId,
            'post_removed',
            'Due to not following community guidelines, your post has been deleted. If you believe this was a mistake, please contact an admin using Ask Help.',
            route('help.index'),
            ['post_id' => $postId]
        );

        return back()->with('success', 'Post removed and author notified.');
    }

    public function restorePost(int $id): RedirectResponse
    {
        $post = Post::onlyTrashed()->findOrFail($id);
        $post->restore();

        AppNotification::notify(
            $post->user_id,
            'post_restored',
            'Good news! After review, an admin has revived your previously removed post.',
            route('posts.index'),
            ['post_id' => $post->id]
        );

        return back()->with('success', 'Post revived and author notified.');
    }

    public function forceDeletePost(int $id): RedirectResponse
    {
        $post = Post::onlyTrashed()->findOrFail($id);

        if ($post->image_url && file_exists(public_path($post->image_url))) {
            unlink(public_path($post->image_url));
        }

        $post->forceDelete();

        return back()->with('success', 'Post permanently deleted.');
    }

    // ── Help Requests (Ask Help Appeals) ─────────────────────

    public function helpRequests(Request $request): View
    {
        $status = $request->input('status', 'open');

        $query = HelpRequest::with(['user', 'post', 'resolver'])->latest();

        if (in_array($status, ['open', 'resolved'])) {
            $query->where('status', $status);
        } else {
            $status = 'all';
        }

        $helpRequests = $query->paginate(15)->withQueryString();

        $counts = [
            'open'     => HelpRequest::where('status', 'open')->count(),
            'resolved' => HelpRequest::where('status', 'resolved')->count(),
            'all'      => HelpRequest::count(),
        ];

        return view('admin.help', compact('helpRequests', 'status', 'counts'));
    }

    public function resolveHelpRequest(Request $request, HelpRequest $helpRequest): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['nullable', 'string', 'max:2000'],
        ]);

        $reply = trim((string) ($validated['admin_reply'] ?? ''));

        $helpRequest->update([
            'status'      => 'resolved',
            'admin_reply' => $reply !== '' ? $reply : null,
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
        ]);

        $msg = "An admin has responded to your help request \"{$helpRequest->subject}\".";
        if ($reply !== '') {
            $msg .= " Reply: {$reply}";
        }

        AppNotification::notify(
            $helpRequest->user_id,
            'help_reply',
            $msg,
            route('help.index'),
            ['help_request_id' => $helpRequest->id]
        );

        return back()->with('success', 'Help request resolved and user notified.');
    }

    // ── Reported Content Moderation ──────────────────────────

    public function reports(Request $request): View
    {
        $status = $request->input('status', 'pending');

        $query = Report::with(['reporter', 'resolver', 'reportable'])->latest();

        if (in_array($status, ['pending', 'resolved', 'dismissed'])) {
            $query->where('status', $status);
        } else {
            $status = 'all';
        }

        $reports = $query->paginate(15)->withQueryString();

        $counts = [
            'pending'   => Report::where('status', 'pending')->count(),
            'resolved'  => Report::where('status', 'resolved')->count(),
            'dismissed' => Report::where('status', 'dismissed')->count(),
            'all'       => Report::count(),
        ];

        return view('admin.reports', compact('reports', 'status', 'counts'));
    }

    public function resolveReport(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'action'          => ['required', 'in:resolve,dismiss,remove_content'],
            'admin_note'      => ['nullable', 'string', 'max:1000'],
            'notify_reporter' => ['nullable', 'boolean'],
        ]);

        $typeLabel = class_basename($report->reportable_type);

        if ($validated['action'] === 'remove_content' && $report->reportable) {
            $target = $report->reportable;

            if ($target instanceof Post) {
                $ownerId = $target->user_id;
                $targetId = $target->id;
                $target->delete();

                AppNotification::notify(
                    $ownerId,
                    'post_removed',
                    'Due to not following community guidelines, your post has been deleted. If you believe this was a mistake, please contact an admin using Ask Help.',
                    route('help.index'),
                    ['post_id' => $targetId]
                );
            } elseif ($target instanceof Comment) {
                $target->delete();
            } elseif ($target instanceof User && $target->role !== 'admin') {
                $target->delete();
            }
        }

        $note = trim((string) ($validated['admin_note'] ?? ''));

        $report->update([
            'status'      => $validated['action'] === 'dismiss' ? 'dismissed' : 'resolved',
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
            'admin_note'  => $note !== '' ? $note : null,
        ]);

        $notified = false;
        if ($request->boolean('notify_reporter') && $report->reporter_id) {
            $notifType = $validated['action'] === 'dismiss' ? 'report_dismissed' : 'report_resolved';

            $notifMessage = match ($validated['action']) {
                'remove_content' => "Thank you for reporting {$typeLabel} #{$report->reportable_id}. We reviewed it and removed the reported content.",
                'dismiss'        => "Your report on {$typeLabel} #{$report->reportable_id} was reviewed and dismissed by an admin.",
                default          => "Thank you for reporting {$typeLabel} #{$report->reportable_id}. Your report has been reviewed and resolved.",
            };

            if ($note !== '') {
                $notifMessage .= " Admin note: {$note}";
            }

            $sent = AppNotification::notify(
                $report->reporter_id,
                $notifType,
                $notifMessage,
                route('notifications.index'),
                ['report_id' => $report->id]
            );
            $notified = $sent !== null;
        }

        $msg = match ($validated['action']) {
            'remove_content' => 'Reported content removed and report marked resolved.',
            'dismiss'        => 'Report dismissed.',
            default          => 'Report marked as resolved.',
        };

        if ($notified) {
            $msg .= ' Reporter has been notified.';
        }

        return back()->with('success', $msg);
    }

    // ── Nursery Verification Requests ────────────────────────

    public function nurseries(Request $request): View
    {
        $status = $request->input('status', 'pending');

        $query = NurseryProfile::with('user')->latest();

        if ($status === 'pending') {
            $query->where('verified', false);
        } elseif ($status === 'verified') {
            $query->where('verified', true);
        } else {
            $status = 'all';
        }

        $nurseries = $query->paginate(15)->withQueryString();

        $counts = [
            'pending'  => NurseryProfile::where('verified', false)->count(),
            'verified' => NurseryProfile::where('verified', true)->count(),
            'all'      => NurseryProfile::count(),
        ];

        return view('admin.nurseries', compact('nurseries', 'status', 'counts'));
    }

    public function verifyNursery(NurseryProfile $nursery): RedirectResponse
    {
        $nursery->update([
            'verified'    => true,
            'verified_at' => now(),
        ]);

        if ($nursery->user && $nursery->user->role !== 'admin') {
            $nursery->user->role = 'nursery';
            $nursery->user->save();
        }

        if ($nursery->user_id) {
            AppNotification::notify(
                $nursery->user_id,
                'nursery_verified',
                "Your nursery \"{$nursery->nursery_name}\" has been verified!",
                route('nurseries.show', $nursery)
            );
        }

        return back()->with('success', "{$nursery->nursery_name} has been verified!");
    }

    public function rejectNursery(NurseryProfile $nursery): RedirectResponse
    {
        $name = $nursery->nursery_name;
        $ownerId = $nursery->user_id;

        if ($nursery->verified) {
            $nursery->update([
                'verified'    => false,
                'verified_at' => null,
            ]);

            if ($nursery->user && $nursery->user->role === 'nursery') {
                $nursery->user->role = 'user';
                $nursery->user->save();
            }

            if ($ownerId) {
                AppNotification::notify(
                    $ownerId,
                    'nursery_rejected',
                    "Verification was revoked for your nursery \"{$name}\".",
                    route('nursery.manage')
                );
            }

            return back()->with('success', "Verification revoked for {$name}.");
        }

        $nursery->delete();

        if ($ownerId) {
            AppNotification::notify(
                $ownerId,
                'nursery_rejected',
                "Your nursery verification request for \"{$name}\" was declined.",
                route('nursery.apply')
            );
        }

        return back()->with('success', "Verification request for {$name} was rejected.");
    }
}
