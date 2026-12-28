<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Comment;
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

    public function posts(): View
    {
        $posts = Post::with('user')->latest()->paginate(20);

        return view('admin.posts', compact('posts'));
    }

    public function deletePost(Post $post): RedirectResponse
    {
        if ($post->image_url && file_exists(public_path($post->image_url))) {
            unlink(public_path($post->image_url));
        }

        $post->delete();

        return back()->with('success', 'Post deleted.');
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
            'action'     => ['required', 'in:resolve,dismiss,remove_content'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['action'] === 'remove_content' && $report->reportable) {
            $target = $report->reportable;

            if ($target instanceof Post) {
                if ($target->image_url && file_exists(public_path($target->image_url))) {
                    unlink(public_path($target->image_url));
                }
                $target->delete();
            } elseif ($target instanceof Comment) {
                $target->delete();
            } elseif ($target instanceof User && $target->role !== 'admin') {
                $target->delete();
            }
        }

        $report->update([
            'status'      => $validated['action'] === 'dismiss' ? 'dismissed' : 'resolved',
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
            'admin_note'  => $validated['admin_note'] ?? null,
        ]);

        $msg = match ($validated['action']) {
            'remove_content' => 'Reported content removed and report marked resolved.',
            'dismiss'        => 'Report dismissed.',
            default          => 'Report marked as resolved.',
        };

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
