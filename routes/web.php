<?php

use App\Http\Controllers\AIChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InterestController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InvestMentGuideController;
use App\Http\Controllers\TtxtWebhookController;
use App\Http\Controllers\Api\MapLayerApiController;
use App\Http\Controllers\ProjectProgressController;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/auth.php';
require __DIR__ . '/backend.php';

Route::post('/ttxt/webhook', TtxtWebhookController::class)->name('ttxt_webhook');

// Public Layers API (Dynamic Map Layers - Module g)
Route::get('/api/layers', [MapLayerApiController::class, 'index'])->name('api_layers');
Route::get('/layers', [MapLayerApiController::class, 'index']);
Route::get('/api/layers/data/boundary', [MapLayerApiController::class, 'getBoundaryGeoJson'])->name('api_layers_data_boundary');
Route::get('/api/layers/data/railway', [MapLayerApiController::class, 'getRailwayGeoJson'])->name('api_layers_data_railway');
Route::post('/layers/test-connection', [MapLayerApiController::class, 'testConnection'])->middleware(['auth', 'can:backend_access'])->name('api_layers_test_connection');
Route::post('/api/layers/test-connection', [MapLayerApiController::class, 'testConnection'])->middleware(['auth', 'can:backend_access']);
Route::get('/api/public/recent-updates', [HomeController::class, 'getRecentProjectUpdates'])->name('api_public_recent_updates_direct');
Route::get('/api/projects/{id}/progress', [ProjectProgressController::class, 'publicShow'])->name('api_project_progress');
Route::get('/api/docs', function () {
    return view('docs.swagger');
})->name('api_docs');
Route::get('/api/docs/openapi.yaml', function () {
    $path = public_path('docs/openapi.yaml');
    abort_unless(is_file($path), 404);

    return response()->file($path, [
        'Content-Type' => 'application/yaml; charset=utf-8',
    ]);
})->name('api_docs_spec');
Route::get('/qr/{code}', [HomeController::class, 'redirectQrShortlink'])->name('vrtour.qr.redirect');

Route::localized(function () {
    Route::get('/api/projects/{id}/progress', [ProjectProgressController::class, 'publicShow']);
    Route::get('/api/layers', [MapLayerApiController::class, 'index']);
    Route::get('/layers', [MapLayerApiController::class, 'index']);
    Route::get('/api/layers/data/boundary', [MapLayerApiController::class, 'getBoundaryGeoJson']);
    Route::get('/api/layers/data/railway', [MapLayerApiController::class, 'getRailwayGeoJson']);
    Route::post('/layers/test-connection', [MapLayerApiController::class, 'testConnection'])->middleware(['auth', 'can:backend_access']);
    Route::post('/api/layers/test-connection', [MapLayerApiController::class, 'testConnection'])->middleware(['auth', 'can:backend_access']);
    Route::group(['prefix' => 'auth'], function () {
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('auth_register');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('auth_login');
        Route::post('/verify-email', [AuthController::class, 'verifyEmailApi'])->name('auth_verify_email_api');
        Route::get('/verify-email/{id}/{token}', [AuthController::class, 'verifyEmail'])->name('auth_verify_email');
        Route::post('/resend-verification', [AuthController::class, 'resendVerificationEmail'])->name('auth_resend_verification');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('auth_forgot_password');
        Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('auth_reset_password_form');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('auth_reset_password');
        Route::get('/logout', [AuthController::class, 'logout'])->name('auth_logout');
        Route::get('/google', [AuthController::class, 'redirectToGoogle'])->name('auth_google');
        Route::get('/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth_google_callback');
    });

    Route::group(['prefix' => 'guest'], function () {
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('guest_register');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('guest_login');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('guest_password_email');
        Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('guest_password_reset');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('guest_password_update');
        Route::get('/logout', [AuthController::class, 'logout'])->name('guest_logout');
        Route::post('/update-info', [AuthController::class, 'updateAccount'])->name('guest_update_account');
        Route::post('/notification-preferences', [AuthController::class, 'updateNotificationPreferences'])->name('guest_notification_preferences');
        Route::post('/delete-account', [AuthController::class, 'deleteAccount'])->name('guest_delete_account');
        Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('google_login');
        Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);
        
        Route::get('/dashboard', [\App\Http\Controllers\GuestDashboardController::class, 'index'])->name('guest.dashboard');
        Route::get('/dashboard/export', [\App\Http\Controllers\GuestDashboardController::class, 'exportBookmarks'])->name('guest.dashboard.export');
        Route::post('/dashboard/layout', [\App\Http\Controllers\GuestDashboardController::class, 'updateLayout'])->name('guest.dashboard.layout');
        
        // Compare feature routes
        Route::post('/compare', [\App\Http\Controllers\GuestDashboardController::class, 'createCompareSession'])->name('guest.compare.create');
        Route::get('/compare/{id}', [\App\Http\Controllers\GuestDashboardController::class, 'showCompareSession'])->name('guest.compare.show');
        Route::post('/compare/{id}/notes', [\App\Http\Controllers\GuestDashboardController::class, 'saveCompareNotes'])->name('guest.compare.notes.save');
        Route::get('/compare/{id}/export-pdf', [\App\Http\Controllers\GuestDashboardController::class, 'exportComparePdf'])->name('guest.compare.export_pdf');
        Route::get("/notifications/unread-poll", [\App\Http\Controllers\GuestNotificationController::class, "unreadPoll"])->name("guest.notifications.unread_poll");
        Route::get("/notifications/{id}", [\App\Http\Controllers\GuestNotificationController::class, "read"])->name("guest.notifications.read");
        Route::post("/notifications/read-all", [\App\Http\Controllers\GuestNotificationController::class, "markAllAsRead"])->name("guest.notifications.read_all");
    });

    Route::get('/', [HomeController::class, 'index'])->name('home_page');
    Route::get('/home', [HomeController::class, 'index']);
    Route::get('/map/filter', [MapController::class, 'filter']);
    Route::get('/map/bounds', [MapController::class, 'getProjectsInBounds']);
    Route::get('/api/map/export', [MapController::class, 'export'])->name('api_map_export');
    Route::get('/public/map/export', [MapController::class, 'export'])->name('public_map_export');
    Route::get('/api/districts', [MapController::class, 'getDistricts'])->name('api_districts');
    Route::get('/api/railway-projects', [MapController::class, 'getRailwayProjects'])->name('api_railway_projects');
    Route::get('/api/public/recent-updates', [HomeController::class, 'getRecentProjectUpdates'])->name('api_public_recent_updates');
    Route::get('/projects', [HomeController::class, 'projects'])->name('projects');
    Route::get('/van-ban-phap-ly', [\App\Http\Controllers\LegalDocumentPublicController::class, 'index'])->name('legal_documents.index');
    Route::get('/van-ban-phap-ly/{slug}', [\App\Http\Controllers\LegalDocumentPublicController::class, 'show'])->name('legal_documents.show');
    Route::get('/van-ban-phap-ly/{slug}/download', [\App\Http\Controllers\LegalDocumentPublicController::class, 'download'])->name('legal_documents.download');
    Route::get('/industrial-projects', [HomeController::class, 'industrialProjects'])->name('industrial_projects');
    Route::get('/project-detail/{slug}', [HomeController::class, 'projectDetail'])->name('project_detail');
    Route::get('/vrtour/{slug}', [HomeController::class, 'showVrtour'])->name('show_Vrtour');
    Route::get('/vrtour/{slug}/hotspot/{hotspot}', [HomeController::class, 'showVrtour'])->name('show_Vrtour_hotspot');
    Route::get('/embed/vrtour/{slug}', [HomeController::class, 'embedVrtour'])->name('show_Vrtour_embed');
    Route::get('/embed/vrtour/{slug}/hotspot/{hotspot}', [HomeController::class, 'embedVrtour'])->name('show_Vrtour_embed_hotspot');
    Route::get('/account', [HomeController::class, 'account'])->name('account');
    Route::get('/sitemap.xml', [HomeController::class, 'siteMap'])->name('site_map');
    Route::match(['get', 'post'], '/lien-he', [HomeController::class, 'contact'])->name('contact');
    Route::match(['get', 'post'], '/contact', [HomeController::class, 'contact'])->name('contact');
    Route::post('/interest', [InterestController::class, 'toggleInterest'])->name('interest');
    Route::put('/interest/{id}', [InterestController::class, 'updateInterest'])->name('interest_update');
    Route::get('/search', [HomeController::class, 'search'])->name('search');
    Route::get('/ajax-project-suggestions', [HomeController::class, 'ajaxSuggestions'])->name('ajax_project_suggestions');
    Route::get('/huongdansudungbando', function () {
        $brochure = app()->getLocale() === 'en'
            ? 'huong-dan-su-dung-ban-do-eng.html'
            : 'huong-dan-su-dung-ban-do.html';

        return response()->file(public_path("brochures/{$brochure}"));
    })->name('map_user_guide');
    Route::group(['prefix' => 'chat'], function () {
        Route::post('/', [AIChatController::class, 'chat']);
        Route::get('/page-scenario', [AIChatController::class, 'pageScenario'])->name('chat.page_scenario');
        Route::get('/projects/{projectId}/ask-ai', [AIChatController::class, 'projectAskAi'])->whereNumber('projectId')->name('chat.project_ask_ai');
        Route::get('/projects/{projectId}/scenes', [AIChatController::class, 'projectScenes'])->whereNumber('projectId')->name('chat.project_scenes');
        Route::post('/compare-review', [AIChatController::class, 'compareReview'])->name('chat.compare_review');
        Route::post('/ai-search', [AIChatController::class, 'aiSearch'])->name('chat.ai_search');
        Route::get('/session/{sessionId}', [AIChatController::class, 'sessionHistory']);
        Route::delete('/session/{sessionId}', [AIChatController::class, 'deleteSession']);
        Route::post('/feedback', [AIChatController::class, 'submitFeedback']);
        Route::get('/health', [AIChatController::class, 'getHealthStatus']);
    });

    Route::get('{slug}-n{id}.html', [PostController::class, 'detail'])->where(['slug' => '[a-z0-9\-]+', 'id' => '[0-9]+'])->name('post_detail');
    Route::get('{slug}-p{id}.html', [InvestMentGuideController::class, 'detail'])->where(['slug' => '[a-z0-9\-]+', 'id' => '[0-9]+'])->name('investment_guide_detail');

    Route::get('{slug}', [CategoryController::class, 'index'])->where(['slug' => '[a-zA-Z0-9\-]+'])->name('category');

    Route::get('hotspot-image/{code}/{lot}/{file}', function (string $code, string $lot, string $file) {
        $path = public_path("vrtour/{$code}/image/{$lot}/{$file}");
        abort_unless(is_file($path), 404);

        $allowedOrigins = ['https://dautuhanoi.hanoi.gov.vn', 'https://test.hanoiinvestment.com', rtrim((string) config('app.url'), '/')];
        $origin = (string) request()->headers->get('Origin', '');
        $corsOrigin = in_array($origin, $allowedOrigins, true) ? $origin : 'https://dautuhanoi.hanoi.gov.vn';

        return response()->file($path, [
            'Content-Type' => 'image/png',
            'Access-Control-Allow-Origin' => $corsOrigin,
            'Vary' => 'Origin',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    })->where(['code' => '[A-Za-z0-9._-]+','lot'  => '[A-Za-z0-9._-]+','file' => '(current|pending|original|[0-9a-f]{6})\.png',])->name('hotspot_image');
});
