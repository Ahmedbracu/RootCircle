<?php

namespace App\Http\Controllers;

use App\Models\PlantGrowthLog;
use App\Models\Post;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $stats = [
            'posts'       => $user->posts()->count(),
            'collections' => $user->plantCollections()->count(),
            'plants'      => $user->plants()->count(),
            'growth_logs' => PlantGrowthLog::whereIn(
                                 'plant_id',
                                 $user->plants()->pluck('id')
                             )->count(),
        ];

        // Most recent plants (up to 3) for the right sidebar
        $recentPlants = $user->plants()
            ->with('collection')
            ->latest()
            ->take(3)
            ->get();

        // Recent community posts for the center homepage feed
        $recentPosts = Post::with('user')
            ->withCount(['likes', 'comments'])
            ->latest()
            ->take(8)
            ->get();

        return view('dashboard', compact('stats', 'recentPlants', 'recentPosts'));
    }
}
