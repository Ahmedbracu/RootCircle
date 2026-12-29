<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PlantCollectionController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\PlantGrowthLogController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\CareScheduleController;
use App\Http\Controllers\PropagationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\HelpRequestController;
use App\Http\Controllers\NurseryProfileController;
use App\Http\Controllers\NurseryReviewController;
use App\Http\Controllers\HealthCaseController;
use App\Http\Controllers\HealthCaseUpdateController;
use App\Http\Controllers\HealthCaseReplyController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ExchangeRequestController;
use App\Http\Controllers\AdoptionRequestController;
use App\Http\Controllers\PlantRequestController;
use App\Http\Controllers\PlantRequestResponseController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Middleware\AdminMiddleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// ── Root redirect ────────────────────────────────────────
Route::get('/', fn() => redirect()->route('login'));

// ── Storage file server (no symlink needed) ───────────────
Route::get('/storage/{path}', function (string $path) {
    if (!Storage::disk('public')->exists($path)) {
        abort(404);
    }
    return Storage::disk('public')->response($path);
})->where('path', '.*');

// ── Guest routes ─────────────────────────────────────────
Route::get('/login',    [AuthController::class, 'showLogin'])->name('login');
Route::post('/login',   [AuthController::class, 'login']);

Route::get('/register', [AuthController::class, 'showRegistration'])->name('register');
Route::post('/register',[AuthController::class, 'register']);

// ── Authenticated routes ──────────────────────────────────
Route::middleware('auth')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // ── Feature 9: Search & Discovery ────────────────────
    Route::get('/search', [SearchController::class, 'index'])->name('search.index');

    // ── Feature 12: Personalized News Feed ───────────────
    Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');

    // ── Feature 1: User Profile Management ───────────────
    Route::get('/profile',      [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile',      [ProfileController::class, 'update'])->name('profile.update');

    // ── Feature 2: Plant Posts & Photo Sharing ───────────
    Route::get('/posts',           [PostController::class, 'index'])->name('posts.index');
    Route::get('/posts/create',    [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts',          [PostController::class, 'store'])->name('posts.store');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

    // ── Feature 4: Personal Plant Collection ─────────────
    Route::get('/collections',                       [PlantCollectionController::class, 'index'])->name('collections.index');
    Route::get('/collections/create',                [PlantCollectionController::class, 'create'])->name('collections.create');
    Route::post('/collections',                      [PlantCollectionController::class, 'store'])->name('collections.store');
    Route::get('/collections/{collection}',          [PlantCollectionController::class, 'show'])->name('collections.show');
    Route::get('/collections/{collection}/edit',     [PlantCollectionController::class, 'edit'])->name('collections.edit');
    Route::put('/collections/{collection}',          [PlantCollectionController::class, 'update'])->name('collections.update');
    Route::delete('/collections/{collection}',       [PlantCollectionController::class, 'destroy'])->name('collections.destroy');

    // ── Plants (scoped to a collection) ──────────────────
    Route::get('/collections/{collection}/plants/create', [PlantController::class, 'create'])->name('plants.create');
    Route::post('/collections/{collection}/plants',       [PlantController::class, 'store'])->name('plants.store');
    Route::get('/plants/{plant}',                         [PlantController::class, 'show'])->name('plants.show');
    Route::get('/plants/{plant}/edit',                    [PlantController::class, 'edit'])->name('plants.edit');
    Route::put('/plants/{plant}',                         [PlantController::class, 'update'])->name('plants.update');
    Route::delete('/plants/{plant}',                      [PlantController::class, 'destroy'])->name('plants.destroy');

    // ── Feature 3: Plant Growth Tracking ─────────────────
    Route::post('/plants/{plant}/growth-logs',                  [PlantGrowthLogController::class, 'store'])->name('growth-logs.store');
    Route::delete('/plants/{plant}/growth-logs/{growthLog}',    [PlantGrowthLogController::class, 'destroy'])->name('growth-logs.destroy');

    // ── Feature 5: Plant Care Management ────────────────
    Route::post('/plants/{plant}/care-schedules',                              [CareScheduleController::class, 'store'])->name('care-schedules.store');
    Route::put('/plants/{plant}/care-schedules/{careSchedule}',                [CareScheduleController::class, 'update'])->name('care-schedules.update');
    Route::patch('/plants/{plant}/care-schedules/{careSchedule}/complete',     [CareScheduleController::class, 'markComplete'])->name('care-schedules.complete');
    Route::delete('/plants/{plant}/care-schedules/{careSchedule}',             [CareScheduleController::class, 'destroy'])->name('care-schedules.destroy');

    // ── Feature 16: Plant Propagation Tracker ────────────
    Route::post('/plants/{plant}/propagations',                    [PropagationController::class, 'store'])->name('propagations.store');
    Route::put('/plants/{plant}/propagations/{propagation}',       [PropagationController::class, 'update'])->name('propagations.update');
    Route::delete('/plants/{plant}/propagations/{propagation}',    [PropagationController::class, 'destroy'])->name('propagations.destroy');

    // ── Feature 6: Plant Marketplace ─────────────────────
    Route::get('/listings',                              [ListingController::class, 'index'])->name('listings.index');
    Route::get('/listings/mine',                         [ListingController::class, 'myListings'])->name('listings.mine');
    Route::get('/listings/create',                       [ListingController::class, 'create'])->name('listings.create');
    Route::post('/listings',                             [ListingController::class, 'store'])->name('listings.store');
    Route::get('/listings/{listing}',                    [ListingController::class, 'show'])->name('listings.show');
    Route::get('/listings/{listing}/edit',               [ListingController::class, 'edit'])->name('listings.edit');
    Route::put('/listings/{listing}',                    [ListingController::class, 'update'])->name('listings.update');
    Route::delete('/listings/{listing}',                 [ListingController::class, 'destroy'])->name('listings.destroy');
    Route::delete('/listings/{listing}/images/{image}',  [ListingController::class, 'destroyImage'])->name('listings.images.destroy');

    // ── Feature 7: Plant & Seed Exchange ─────────────────
    Route::get('/exchanges',                             [ExchangeRequestController::class, 'index'])->name('exchanges.index');
    Route::post('/listings/{listing}/exchanges',         [ExchangeRequestController::class, 'store'])->name('exchanges.store');
    Route::patch('/exchanges/{exchangeRequest}/accept',  [ExchangeRequestController::class, 'accept'])->name('exchanges.accept');
    Route::patch('/exchanges/{exchangeRequest}/decline', [ExchangeRequestController::class, 'decline'])->name('exchanges.decline');
    Route::delete('/exchanges/{exchangeRequest}',        [ExchangeRequestController::class, 'destroy'])->name('exchanges.destroy');

    // ── Feature 17: Plant Adoption & Rehoming ────────────
    Route::get('/adoptions',                             [AdoptionRequestController::class, 'index'])->name('adoptions.index');
    Route::post('/listings/{listing}/adoptions',         [AdoptionRequestController::class, 'store'])->name('adoptions.store');
    Route::patch('/adoptions/{adoptionRequest}/accept',  [AdoptionRequestController::class, 'accept'])->name('adoptions.accept');
    Route::patch('/adoptions/{adoptionRequest}/decline', [AdoptionRequestController::class, 'decline'])->name('adoptions.decline');
    Route::delete('/adoptions/{adoptionRequest}',        [AdoptionRequestController::class, 'destroy'])->name('adoptions.destroy');

    // ── Feature 8: Plant Request System ──────────────────
    Route::get('/plant-requests',                                      [PlantRequestController::class, 'index'])->name('plant-requests.index');
    Route::get('/plant-requests/create',                               [PlantRequestController::class, 'create'])->name('plant-requests.create');
    Route::post('/plant-requests',                                     [PlantRequestController::class, 'store'])->name('plant-requests.store');
    Route::get('/plant-requests/{plantRequest}',                       [PlantRequestController::class, 'show'])->name('plant-requests.show');
    Route::get('/plant-requests/{plantRequest}/edit',                  [PlantRequestController::class, 'edit'])->name('plant-requests.edit');
    Route::put('/plant-requests/{plantRequest}',                       [PlantRequestController::class, 'update'])->name('plant-requests.update');
    Route::patch('/plant-requests/{plantRequest}/status',              [PlantRequestController::class, 'updateStatus'])->name('plant-requests.status');
    Route::delete('/plant-requests/{plantRequest}',                    [PlantRequestController::class, 'destroy'])->name('plant-requests.destroy');
    Route::post('/plant-requests/{plantRequest}/responses',            [PlantRequestResponseController::class, 'store'])->name('plant-requests.responses.store');
    Route::patch('/plant-request-responses/{response}/accept',         [PlantRequestResponseController::class, 'accept'])->name('plant-requests.responses.accept');
    Route::patch('/plant-request-responses/{response}/decline',        [PlantRequestResponseController::class, 'decline'])->name('plant-requests.responses.decline');
    Route::delete('/plant-request-responses/{response}',               [PlantRequestResponseController::class, 'destroy'])->name('plant-requests.responses.destroy');

    // ── Feature 15: Private Messaging ────────────────────
    Route::get('/messages',                 [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{user}',          [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{user}',         [MessageController::class, 'store'])->name('messages.store');
    Route::delete('/messages/{message}',    [MessageController::class, 'destroy'])->name('messages.destroy');

    // ── Feature 19: Notifications & Updates ──────────────
    Route::get('/notifications',                              [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/mark-all-read',              [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::delete('/notifications/clear-read',                [NotificationController::class, 'clearRead'])->name('notifications.clear-read');
    Route::get('/notifications/{notification}/visit',         [NotificationController::class, 'visit'])->name('notifications.visit');
    Route::patch('/notifications/{notification}/read',        [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::delete('/notifications/{notification}',            [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // ── Feature 3: Community Interaction ─────────────────
    Route::post('/posts/{post}/like',              [LikeController::class, 'toggle'])->name('posts.like');
    Route::post('/posts/{post}/comments',          [CommentController::class, 'store'])->name('comments.store');
    Route::delete('/comments/{comment}',           [CommentController::class, 'destroy'])->name('comments.destroy');

    // ── Feature: Follow & Unfollow ────────────────────────
    Route::post('/users/{user}/follow',            [FollowController::class, 'toggle'])->name('users.follow');
    Route::get('/users/{user}/profile',            [ProfileController::class, 'showUser'])->name('users.profile');

    // ── Feature 13: Nursery Management & Verification ─────
    Route::get('/nurseries',                       [NurseryProfileController::class, 'index'])->name('nurseries.index');
    Route::get('/nurseries/{nursery}',             [NurseryProfileController::class, 'show'])->name('nurseries.show');
    Route::get('/nursery/apply',                   [NurseryProfileController::class, 'create'])->name('nursery.apply');
    Route::post('/nursery/apply',                  [NurseryProfileController::class, 'store'])->name('nursery.store');
    Route::get('/nursery/manage',                  [NurseryProfileController::class, 'manage'])->name('nursery.manage');
    Route::put('/nursery/manage',                  [NurseryProfileController::class, 'update'])->name('nursery.update');
    Route::post('/nursery/request-verification',   [NurseryProfileController::class, 'requestVerification'])->name('nursery.verify-request');

    // ── Feature 14: Nursery Ratings & Reviews ─────────────
    Route::post('/nurseries/{nursery}/reviews',              [NurseryReviewController::class, 'store'])->name('nurseries.reviews.store');
    Route::put('/nurseries/{nursery}/reviews/{review}',      [NurseryReviewController::class, 'update'])->name('nurseries.reviews.update');
    Route::delete('/nurseries/{nursery}/reviews/{review}',   [NurseryReviewController::class, 'destroy'])->name('nurseries.reviews.destroy');

    // ── Feature 18: Plant Health Case Reporting ───────────
    Route::get('/health-cases',                                    [HealthCaseController::class, 'index'])->name('health-cases.index');
    Route::get('/health-cases/create',                             [HealthCaseController::class, 'create'])->name('health-cases.create');
    Route::post('/health-cases',                                   [HealthCaseController::class, 'store'])->name('health-cases.store');
    Route::get('/health-cases/{healthCase}',                       [HealthCaseController::class, 'show'])->name('health-cases.show');
    Route::get('/health-cases/{healthCase}/edit',                  [HealthCaseController::class, 'edit'])->name('health-cases.edit');
    Route::put('/health-cases/{healthCase}',                       [HealthCaseController::class, 'update'])->name('health-cases.update');
    Route::patch('/health-cases/{healthCase}/status',              [HealthCaseController::class, 'updateStatus'])->name('health-cases.status');
    Route::delete('/health-cases/{healthCase}',                    [HealthCaseController::class, 'destroy'])->name('health-cases.destroy');
    Route::post('/health-cases/{healthCase}/updates',              [HealthCaseUpdateController::class, 'store'])->name('health-cases.updates.store');
    Route::delete('/health-cases/{healthCase}/updates/{update}',   [HealthCaseUpdateController::class, 'destroy'])->name('health-cases.updates.destroy');
    Route::post('/health-cases/{healthCase}/replies',              [HealthCaseReplyController::class, 'store'])->name('health-cases.replies.store');
    Route::delete('/health-cases/{healthCase}/replies/{reply}',    [HealthCaseReplyController::class, 'destroy'])->name('health-cases.replies.destroy');

    // ── Reports & Ask Help ────────────────────────────────
    Route::post('/reports',      [ReportController::class, 'store'])->name('reports.store');
    Route::get('/help',          [HelpRequestController::class, 'index'])->name('help.index');
    Route::post('/help',         [HelpRequestController::class, 'store'])->name('help.store');

    // ── Feature 20: Admin Dashboard ──────────────────────
    Route::prefix('admin')->name('admin.')->middleware(AdminMiddleware::class)->group(function () {
        Route::get('/',                              [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/users',                         [AdminController::class, 'users'])->name('users');
        Route::patch('/users/{user}/role',           [AdminController::class, 'updateUserRole'])->name('users.role');
        Route::delete('/users/{user}',               [AdminController::class, 'deleteUser'])->name('users.delete');
        Route::get('/posts',                         [AdminController::class, 'posts'])->name('posts');
        Route::delete('/posts/{post}',               [AdminController::class, 'deletePost'])->name('posts.delete');
        Route::post('/posts/{id}/restore',           [AdminController::class, 'restorePost'])->name('posts.restore');
        Route::delete('/posts/{id}/force-delete',    [AdminController::class, 'forceDeletePost'])->name('posts.force-delete');
        Route::get('/reports',                       [AdminController::class, 'reports'])->name('reports');
        Route::post('/reports/{report}/resolve',     [AdminController::class, 'resolveReport'])->name('reports.resolve');
        Route::get('/help',                          [AdminController::class, 'helpRequests'])->name('help');
        Route::post('/help/{helpRequest}/resolve',   [AdminController::class, 'resolveHelpRequest'])->name('help.resolve');
        Route::get('/nurseries',                     [AdminController::class, 'nurseries'])->name('nurseries');
        Route::post('/nurseries/{nursery}/verify',   [AdminController::class, 'verifyNursery'])->name('nurseries.verify');
        Route::post('/nurseries/{nursery}/reject',   [AdminController::class, 'rejectNursery'])->name('nurseries.reject');
    });
});
