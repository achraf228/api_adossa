<?php

use App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\ArchiveController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\CandidateController;
use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\CulturalContentController;
use App\Http\Controllers\Api\V1\DiscussionController;
use App\Http\Controllers\Api\V1\DiscussionReplyController;
use App\Http\Controllers\Api\V1\EditionController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\MemoryController;
use App\Http\Controllers\Api\V1\NewsletterController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SettingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API ADOSSA-GADAO — /api/v1
|--------------------------------------------------------------------------
| Public  : lecture des contenus publiés, formulaires (limités en débit).
| Membre  : auth:sanctum + compte actif (discussions, souvenirs, signalements).
| Admin   : auth:sanctum + compte actif + rôle. admin+editor : contenus, médias, communiqués, modération.
|           admin seul : éditions, candidatures, messages, newsletter, paramètres, utilisateurs, tableau de bord.
*/
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('health', HealthController::class)->name('health');

    /* ---------- Authentification ---------- */
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:auth-register')->name('register');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:auth-login')->name('login');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:password-reset')->name('forgot');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset')->name('reset');

        Route::middleware(['auth:sanctum', 'active'])->group(function () {
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('me', [AuthController::class, 'me'])->name('me');
            Route::put('profile', [AuthController::class, 'updateProfile'])->name('profile');
            Route::put('password', [AuthController::class, 'updatePassword'])->name('password');
        });
    });

    /* ---------- Public : éditions ---------- */
    Route::get('editions', [EditionController::class, 'index'])->name('editions.index');
    Route::get('editions/current', [EditionController::class, 'current'])->name('editions.current');
    Route::get('editions/{id}', [EditionController::class, 'show'])->whereNumber('id')->name('editions.show');
    Route::get('editions/{id}/program', [EditionController::class, 'program'])->whereNumber('id')->name('editions.program');
    Route::get('editions/{id}/poster', [EditionController::class, 'poster'])->whereNumber('id')->name('editions.poster');
    Route::get('editions/{id}/announcement', [EditionController::class, 'announcement'])->whereNumber('id')->name('editions.announcement');

    /* ---------- Public : culture ---------- */
    Route::get('cultural-contents', [CulturalContentController::class, 'index'])->name('cultural-contents.index');
    Route::get('cultural-contents/{slug}', [CulturalContentController::class, 'show'])->name('cultural-contents.show');
    Route::get('cultural-contents/{slug}/cover', [CulturalContentController::class, 'cover'])->name('cultural-contents.cover');

    /* ---------- Public : candidatures Tem Aliya Kozoh ---------- */
    Route::post('candidates', [CandidateController::class, 'store'])->middleware('throttle:forms')->name('candidates.store');
    Route::get('candidates', [CandidateController::class, 'index'])->name('candidates.index');
    Route::get('candidates/{id}/photo', [CandidateController::class, 'photo'])->whereNumber('id')->name('candidates.photo');
    Route::get('candidates/{trackingCode}/status', [CandidateController::class, 'status'])->name('candidates.status');

    /* ---------- Public : médias, archives, communiqués ---------- */
    Route::get('media', [MediaController::class, 'index'])->name('media.index');
    Route::get('media/{id}', [MediaController::class, 'show'])->whereNumber('id')->name('media.show');
    Route::get('media/{id}/file', [MediaController::class, 'file'])->whereNumber('id')->name('media.file');
    Route::get('media/{id}/thumbnail', [MediaController::class, 'thumbnail'])->whereNumber('id')->name('media.thumbnail');
    Route::get('archives', [ArchiveController::class, 'index'])->name('archives.index');
    Route::get('archives/years', [ArchiveController::class, 'years'])->name('archives.years');
    Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('announcements/{id}', [AnnouncementController::class, 'show'])->whereNumber('id')->name('announcements.show');
    Route::get('announcements/{id}/download', [AnnouncementController::class, 'download'])->whereNumber('id')->name('announcements.download');

    /* ---------- Public : communauté (lecture), souvenirs publiés ---------- */
    Route::get('discussions', [DiscussionController::class, 'index'])->name('discussions.index');
    Route::get('discussions/{id}', [DiscussionController::class, 'show'])->whereNumber('id')->name('discussions.show');
    Route::get('discussions/{id}/replies', [DiscussionController::class, 'replies'])->whereNumber('id')->name('discussions.replies');
    Route::get('memories', [MemoryController::class, 'index'])->name('memories.index');

    /* ---------- Public : formulaires ---------- */
    Route::post('newsletter/subscribe', [NewsletterController::class, 'subscribe'])->middleware('throttle:forms')->name('newsletter.subscribe');
    Route::post('newsletter/confirm', [NewsletterController::class, 'confirm'])->middleware('throttle:forms')->name('newsletter.confirm');
    Route::post('newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe'])->middleware('throttle:forms')->name('newsletter.unsubscribe');
    Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:forms')->name('contact.store');
    Route::get('settings/public', [SettingController::class, 'publicSettings'])->name('settings.public');

    /* ---------- Membre connecté ---------- */
    Route::middleware(['auth:sanctum', 'active', 'throttle:posting'])->group(function () {
        Route::post('discussions', [DiscussionController::class, 'store'])->name('discussions.store');
        Route::put('discussions/{discussion}', [DiscussionController::class, 'update'])->name('discussions.update');
        Route::delete('discussions/{discussion}', [DiscussionController::class, 'destroy'])->name('discussions.destroy');
        Route::post('discussions/{discussion}/replies', [DiscussionReplyController::class, 'store'])->name('replies.store');
        Route::put('discussions/{discussion}/replies/{reply}', [DiscussionReplyController::class, 'update'])->name('replies.update');
        Route::delete('discussions/{discussion}/replies/{reply}', [DiscussionReplyController::class, 'destroy'])->name('replies.destroy');
        Route::post('discussions/{discussion}/report', [ReportController::class, 'discussion'])->name('reports.discussion');
        Route::post('discussions/{discussion}/replies/{reply}/report', [ReportController::class, 'reply'])->name('reports.reply');
        Route::post('memories', [MemoryController::class, 'store'])->name('memories.store');
        Route::get('memories/mine', [MemoryController::class, 'mine'])->name('memories.mine');
    });

    /* ---------- Administration ---------- */
    Route::prefix('admin')->name('admin.')->middleware(['auth:sanctum', 'active', 'role:admin,editor'])->group(function () {
        // Équipe éditoriale (admin + editor)
        Route::get('cultural-contents', [Admin\CulturalContentController::class, 'index'])->name('cultural-contents.index');
        Route::post('cultural-contents', [Admin\CulturalContentController::class, 'store'])->name('cultural-contents.store');
        Route::get('cultural-contents/{cultural_content}', [Admin\CulturalContentController::class, 'show'])->name('cultural-contents.show');
        Route::put('cultural-contents/{cultural_content}', [Admin\CulturalContentController::class, 'update'])->name('cultural-contents.update');
        Route::delete('cultural-contents/{cultural_content}', [Admin\CulturalContentController::class, 'destroy'])->name('cultural-contents.destroy');
        Route::post('cultural-contents/{cultural_content}/publish', [Admin\CulturalContentController::class, 'publish'])->name('cultural-contents.publish');
        Route::post('cultural-contents/{cultural_content}/unpublish', [Admin\CulturalContentController::class, 'unpublish'])->name('cultural-contents.unpublish');

        Route::get('media', [Admin\MediaController::class, 'index'])->name('media.index');
        Route::post('media', [Admin\MediaController::class, 'store'])->name('media.store');
        Route::get('media/{media}', [Admin\MediaController::class, 'show'])->name('media.show');
        Route::put('media/{media}', [Admin\MediaController::class, 'update'])->name('media.update');
        Route::delete('media/{media}', [Admin\MediaController::class, 'destroy'])->name('media.destroy');
        Route::get('media/{media}/file', [Admin\MediaController::class, 'file'])->name('media.file');
        Route::get('media/{media}/thumbnail', [Admin\MediaController::class, 'thumbnail'])->name('media.thumbnail');

        Route::get('announcements', [Admin\AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('announcements', [Admin\AnnouncementController::class, 'store'])->name('announcements.store');
        Route::put('announcements/{announcement}', [Admin\AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('announcements/{announcement}', [Admin\AnnouncementController::class, 'destroy'])->name('announcements.destroy');
        Route::get('announcements/{announcement}/download', [Admin\AnnouncementController::class, 'download'])->name('announcements.download');

        Route::get('memories', [Admin\MemoryController::class, 'index'])->name('memories.index');
        Route::post('memories/{memory}/approve', [Admin\MemoryController::class, 'approve'])->name('memories.approve');
        Route::post('memories/{memory}/reject', [Admin\MemoryController::class, 'reject'])->name('memories.reject');
        Route::delete('memories/{memory}', [Admin\MemoryController::class, 'destroy'])->name('memories.destroy');

        Route::get('discussions', [Admin\DiscussionModerationController::class, 'index'])->name('discussions.index');
        Route::post('discussions/{discussion}/hide', [Admin\DiscussionModerationController::class, 'hide'])->name('discussions.hide');
        Route::post('discussions/{discussion}/restore', [Admin\DiscussionModerationController::class, 'restore'])->name('discussions.restore');
        Route::delete('discussions/{discussion}', [Admin\DiscussionModerationController::class, 'destroy'])->name('discussions.destroy');
        Route::post('discussions/{discussion}/replies/{reply}/hide', [Admin\DiscussionModerationController::class, 'hideReply'])->name('replies.hide');
        Route::post('discussions/{discussion}/replies/{reply}/restore', [Admin\DiscussionModerationController::class, 'restoreReply'])->name('replies.restore');
        Route::delete('discussions/{discussion}/replies/{reply}', [Admin\DiscussionModerationController::class, 'destroyReply'])->name('replies.destroy');
        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::post('reports/{report}/review', [Admin\ReportController::class, 'review'])->name('reports.review');

        // Administrateurs uniquement
        Route::middleware('role:admin')->group(function () {
            Route::get('dashboard', Admin\DashboardController::class)->name('dashboard');

            Route::get('editions', [Admin\EditionController::class, 'index'])->name('editions.index');
            Route::post('editions', [Admin\EditionController::class, 'store'])->name('editions.store');
            Route::get('editions/{edition}', [Admin\EditionController::class, 'show'])->name('editions.show');
            Route::put('editions/{edition}', [Admin\EditionController::class, 'update'])->name('editions.update');
            Route::delete('editions/{edition}', [Admin\EditionController::class, 'destroy'])->name('editions.destroy');
            Route::post('editions/{edition}/publish', [Admin\EditionController::class, 'publish'])->name('editions.publish');
            Route::post('editions/{edition}/archive', [Admin\EditionController::class, 'archive'])->name('editions.archive');
            Route::post('program-days/{day}/events', [Admin\ProgramEventController::class, 'store'])->name('program-events.store');
            Route::put('program-events/{event}', [Admin\ProgramEventController::class, 'update'])->name('program-events.update');
            Route::delete('program-events/{event}', [Admin\ProgramEventController::class, 'destroy'])->name('program-events.destroy');

            Route::get('candidates', [Admin\CandidateController::class, 'index'])->name('candidates.index');
            Route::get('candidates/export', [Admin\CandidateController::class, 'export'])->name('candidates.export');
            Route::get('candidates/{candidate}', [Admin\CandidateController::class, 'show'])->name('candidates.show');
            Route::get('candidates/{candidate}/photo', [Admin\CandidateController::class, 'photo'])->name('candidates.photo');
            Route::post('candidates/{candidate}/approve', [Admin\CandidateController::class, 'approve'])->name('candidates.approve');
            Route::post('candidates/{candidate}/reject', [Admin\CandidateController::class, 'reject'])->name('candidates.reject');

            Route::get('newsletter', [Admin\NewsletterController::class, 'index'])->name('newsletter.index');
            Route::get('newsletter/export', [Admin\NewsletterController::class, 'export'])->name('newsletter.export');
            Route::delete('newsletter/{subscriber}', [Admin\NewsletterController::class, 'destroy'])->name('newsletter.destroy');

            Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
            Route::get('messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
            Route::post('messages/{message}/read', [Admin\MessageController::class, 'read'])->name('messages.read');
            Route::post('messages/{message}/unread', [Admin\MessageController::class, 'unread'])->name('messages.unread');
            Route::post('messages/{message}/reply', [Admin\MessageController::class, 'reply'])->name('messages.reply');

            Route::get('settings', [Admin\SettingController::class, 'index'])->name('settings.index');
            Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');

            Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
            Route::post('users', [Admin\UserController::class, 'store'])->name('users.store');
            Route::get('users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
            Route::put('users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
            Route::delete('users/{user}', [Admin\UserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');
        });
    });
});
