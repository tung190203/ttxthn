<?php

use App\Http\Controllers\Backend\CategoryController;
use App\Http\Controllers\Backend\ContactController;
use App\Http\Controllers\Backend\BiDashboardController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\KpiAlertController;
use App\Http\Controllers\Backend\PeriodicReportController;
use App\Http\Controllers\Backend\SystemHealthController;
use App\Http\Controllers\Backend\MenuController;
use App\Http\Controllers\Backend\PopupController;
use App\Http\Controllers\Backend\PostController;
use App\Http\Controllers\Backend\FileManagerController;
use App\Http\Controllers\Backend\ProjectController;
use App\Http\Controllers\ProjectProgressController;
use App\Http\Controllers\Backend\SettingController;
use App\Http\Controllers\Backend\ChatbotAdminController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Controllers\Backend\GroupController;
use App\Http\Controllers\Backend\GuestController;
use App\Http\Controllers\Backend\InvestMentGuideController;
use App\Http\Controllers\Backend\LegalDocumentController;
use App\Http\Controllers\Backend\NotificationController;
use App\Http\Controllers\Backend\VrTour\SkinController;
use App\Http\Controllers\Backend\VrTour\HotspotController;
use App\Http\Controllers\Backend\VrTour\ContentController;
use App\Http\Controllers\Backend\ProfileController;
use App\Http\Controllers\Backend\AIChatMonitorController;
use App\Http\Controllers\Backend\VrTour\ApprovalController;
use App\Http\Controllers\Backend\MapLayerController;
use App\Http\Controllers\Backend\MapSourceMonitorController;
use App\Http\Controllers\Backend\VrTour\DistributionController;
use App\Http\Controllers\Backend\VrTour\EditVrtourHotspotController;
use App\Http\Controllers\Backend\VrTour\VersionHistoryController;
use Illuminate\Support\Facades\Route;

Route::localized(function () {
    Route::get('/backend', function () {
        return redirect()->route('backend_dashboard');
    })->middleware(['auth', 'verified'])->name('dashboard');

    Route::prefix('backend')->middleware(['auth', 'can:backend_access'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('backend_dashboard');
        Route::get('/dashboard/export-logs', [DashboardController::class, 'exportLogs'])
            ->middleware('can:dashboard')
            ->name('backend_dashboard_export_logs');
        Route::post('/profile/update', [ProfileController::class, 'update'])->name('backend.profile.update');

        Route::prefix('category')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->name('backend_category');
            Route::post('/', [CategoryController::class, 'saveDataIndex'])->name('backend_category_save_data_index');
            Route::get('/create', [CategoryController::class, 'edit'])->name('backend_category_create');
            Route::get('/edit/{category}', [CategoryController::class, 'edit'])->name('backend_category_edit');
            Route::post('/save/{category?}', [CategoryController::class, 'save'])->name('backend_category_save');
            Route::get('/delete/{id}', [CategoryController::class, 'delete'])->name('backend_category_delete');
            Route::post('/bulk_delete', [CategoryController::class, 'bulkDelete'])->name('backend_category_bulk_delete');
            Route::post('approve/{category}', [CategoryController::class, 'approve'])->name('backend_category_approve');
            Route::post('/reject/{category}', [CategoryController::class, 'reject'])->name('backend_category_reject');
        });

        Route::prefix('menu')->group(function () {
            Route::get('/', [MenuController::class, 'index'])->name('backend_menu');
            Route::post('/', [MenuController::class, 'saveDataIndex'])->name('backend_menu_save_data_index');
            Route::get('/create', [MenuController::class, 'edit'])->name('backend_menu_create');
            Route::get('/edit/{menu}', [MenuController::class, 'edit'])->name('backend_menu_edit');
            Route::post('/save/{menu?}', [MenuController::class, 'save'])->name('backend_menu_save');
            Route::get('/delete/{id}', [MenuController::class, 'delete'])->name('backend_menu_delete');
            Route::post('/bulk_delete', [MenuController::class, 'bulkDelete'])->name('backend_menu_bulk_delete');
            Route::post('approve/{menu}', [MenuController::class, 'approve'])->name('backend_menu_approve');
            Route::post('/reject/{menu}', [MenuController::class, 'reject'])->name('backend_menu_reject');
        });
        Route::prefix('popup')->group(function () {
            Route::get('/', [PopupController::class, 'index'])->name('backend_popup');
            Route::post('/', [PopupController::class, 'saveDataIndex'])->name('backend_popup_save_data_index');
            Route::get('/create', [PopupController::class, 'edit'])->name('backend_popup_create');
            Route::get('/edit/{popup}', [PopupController::class, 'edit'])->name('backend_popup_edit');
            Route::post('/save/{popup?}', [PopupController::class, 'save'])->name('backend_popup_save');
            Route::get('/delete/{id}', [PopupController::class, 'delete'])->name('backend_popup_delete');
            Route::post('/bulk_delete', [PopupController::class, 'bulkDelete'])->name('backend_popup_bulk_delete');
            Route::post('approve/{popup}', [PopupController::class, 'approve'])->name('backend_popup_approve');
            Route::post('/reject/{popup}', [PopupController::class, 'reject'])->name('backend_popup_reject');
        });

        Route::prefix('guest')->group(function () {
            Route::get('/', [GuestController::class, 'index'])->name('backend_guest');
            Route::get('/export', [GuestController::class, 'export'])->name('backend_guest_export');
            Route::post('/', [GuestController::class, 'saveDataIndex'])->name('backend_guest_save_data_index');
            Route::get('/create', [GuestController::class, 'edit'])->name('backend_guest_create');
            Route::get('/show/{guest}', [GuestController::class, 'show'])->name('backend_guest_show');
            Route::get('/edit/{guest}', [GuestController::class, 'edit'])->name('backend_guest_edit');
            Route::post('/save/{guest?}', [GuestController::class, 'save'])->name('backend_guest_save');
            Route::delete('/delete/{id}', [GuestController::class, 'delete'])->name('backend_guest_delete');
            Route::post('/bulk_delete', [GuestController::class, 'bulkDelete'])->name('backend_guest_bulk_delete');
            Route::post('/approve/{guest}', [GuestController::class, 'approve'])->name('backend_guest_approve');
            Route::post('/reject/{guest}', [GuestController::class, 'reject'])->name('backend_guest_reject');
            Route::post('/lock/{guest}', [GuestController::class, 'lock'])->name('backend_guest_lock');
            Route::post('/unlock/{guest}', [GuestController::class, 'unlock'])->name('backend_guest_unlock');
            Route::post('/reset-password/{guest}', [GuestController::class, 'resetPassword'])->name('backend_guest_reset_password');
        });
        
        Route::prefix('contact')->group(function () {
            Route::get('/', [ContactController::class, 'index'])->name('backend_contact');
            Route::get('/show/{contact}', [ContactController::class, 'show'])->name('backend_contact_show');
            Route::get('/export', [ContactController::class, 'export'])->name('backend_contact_export');
            Route::post('/toggle-processed/{contact}', [ContactController::class, 'toggleProcessed'])->name('backend_contact_toggle_processed');
            Route::post('/bulk-toggle-processed', [ContactController::class, 'bulkToggleProcessed'])->name('backend_contact_bulk_toggle_processed');
            Route::get('/delete/{id}', [ContactController::class, 'delete'])->name('backend_contact_delete');
        });

        // Reports
        Route::prefix('reports')->group(function () {
            Route::get('/investor-behavior', [\App\Http\Controllers\Backend\ReportController::class, 'investorBehavior'])->name('backend.reports.investor_behavior');
        });

        // Dashboard BI tổng hợp
        Route::prefix('bi-dashboard')->group(function () {
            Route::get('/', [BiDashboardController::class, 'index'])->name('backend_bi_dashboard');
            Route::get('/data', [BiDashboardController::class, 'getData'])->name('backend_bi_dashboard_data');
            Route::get('/drilldown', [BiDashboardController::class, 'drilldown'])->name('backend_bi_dashboard_drilldown');
            Route::post('/preferences', [BiDashboardController::class, 'savePreferences'])->name('backend_bi_dashboard_preferences');
            Route::get('/export-pdf', [BiDashboardController::class, 'exportPdf'])->name('backend_bi_dashboard_export_pdf');
        });

        // Báo cáo định kỳ & Ký duyệt điện tử
        Route::prefix('periodic-reports')->group(function () {
            Route::get('/', [PeriodicReportController::class, 'index'])->name('backend_periodic_reports_index');
            Route::get('/preview', [PeriodicReportController::class, 'preview'])->name('backend_periodic_reports_preview');
            Route::post('/generate', [PeriodicReportController::class, 'generate'])->name('backend_periodic_reports_generate');
            Route::post('/{report}/sign', [PeriodicReportController::class, 'sign'])->name('backend_periodic_reports_sign');
            Route::get('/{report}/download-pdf', [PeriodicReportController::class, 'downloadPdf'])->name('backend_periodic_reports_pdf');
            Route::get('/{report}/download-excel', [PeriodicReportController::class, 'downloadExcel'])->name('backend_periodic_reports_excel');
            Route::delete('/{report}', [PeriodicReportController::class, 'delete'])->name('backend_periodic_reports_delete');
            Route::post('/schedules', [PeriodicReportController::class, 'storeSchedule'])->name('backend_periodic_reports_schedule_store');
            Route::post('/schedules/{schedule}/toggle', [PeriodicReportController::class, 'toggleSchedule'])->name('backend_periodic_reports_schedule_toggle');
            Route::delete('/schedules/{schedule}', [PeriodicReportController::class, 'deleteSchedule'])->name('backend_periodic_reports_schedule_delete');
        });

        // Cấu hình KPI & Cảnh báo ngưỡng
        Route::prefix('kpi-alerts')->group(function () {
            Route::get('/', [KpiAlertController::class, 'index'])->name('backend_kpi_alerts_index');
            Route::post('/save/{kpi?}', [KpiAlertController::class, 'save'])->name('backend_kpi_alerts_save');
            Route::post('/check-now', [KpiAlertController::class, 'checkNow'])->name('backend_kpi_alerts_check_now');
            Route::post('/clone-period', [KpiAlertController::class, 'clonePeriod'])->name('backend_kpi_alerts_clone_period');
            Route::delete('/{kpi}', [KpiAlertController::class, 'delete'])->name('backend_kpi_alerts_delete');
        });

        // Giám sát sức khỏe hệ thống & SLA
        Route::prefix('system-health')->group(function () {
            Route::get('/', [SystemHealthController::class, 'index'])->name('backend_system_health_index');
            Route::post('/check-now', [SystemHealthController::class, 'checkNow'])->name('backend_system_health_check_now');
            Route::post('/thresholds', [SystemHealthController::class, 'saveThresholds'])->name('backend_system_health_thresholds');
            Route::get('/export-sla-pdf', [SystemHealthController::class, 'exportSlaPdf'])->name('backend_system_health_sla_pdf');
            Route::get('/export-logs-csv', [SystemHealthController::class, 'exportLogsCsv'])->name('backend_system_health_export_csv');
        });

        Route::prefix('post')->group(function () {
            Route::get('/', [PostController::class, 'index'])->name('backend_post');
            Route::post('/', [PostController::class, 'saveDataIndex'])->name('backend_post_save_data_index');
            Route::get('create', [PostController::class, 'edit'])->name('backend_post_create');
            Route::get('edit/{post}', [PostController::class, 'edit'])->name('backend_post_edit');
            Route::post('save/{post?}', [PostController::class, 'save'])->name('backend_post_save');
            Route::get('delete/{id}', [PostController::class, 'delete'])->name('backend_post_delete');
            Route::post('bulk_delete', [PostController::class, 'bulkDelete'])->name('backend_post_bulk_delete');
            Route::get('clone/{post}', [PostController::class, 'clone'])->name('backend_post_clone');
            Route::get('restore/{id}', [PostController::class, 'restore'])->name('backend_post_restore');
            Route::get('force-delete/{id}', [PostController::class, 'forceDelete'])->name('backend_post_force_delete');
            Route::get('import', [PostController::class, 'showImportForm'])->name('backend_post_show_import_form');
            Route::post('import', [PostController::class, 'importFromUrl'])->name('backend_post_import');
            Route::post('approve/{post}', [PostController::class, 'approve'])->name('backend_post_approve');
            Route::post('/reject/{post}', [PostController::class, 'reject'])->name('backend_post_reject');
        });

        Route::prefix('investment_guide')->group(function () {
            Route::get('/', [InvestMentGuideController::class, 'index'])->name('backend_investment_guide');
            Route::post('/', [InvestMentGuideController::class, 'saveDataIndex'])->name('backend_investment_guide_save_data_index');
            Route::get('create', [InvestMentGuideController::class, 'edit'])->name('backend_investment_guide_create');
            Route::get('edit/{investment_guide}', [InvestMentGuideController::class, 'edit'])->name('backend_investment_guide_edit');
            Route::post('save/{investment_guide?}', [InvestMentGuideController::class, 'save'])->name('backend_investment_guide_save');
            Route::get('delete/{id}', [InvestMentGuideController::class, 'delete'])->name('backend_investment_guide_delete');
            Route::post('bulk_delete', [InvestMentGuideController::class, 'bulkDelete'])->name('backend_investment_guide_bulk_delete');
            Route::get('clone/{investment_guide}', [InvestMentGuideController::class, 'clone'])->name('backend_investment_guide_clone');
            Route::get('restore/{id}', [InvestMentGuideController::class, 'restore'])->name('backend_investment_guide_restore');
            Route::get('force-delete/{id}', [InvestMentGuideController::class, 'forceDelete'])->name('backend_investment_guide_force_delete');
            Route::get('import', [InvestMentGuideController::class, 'showImportForm'])->name('backend_investment_guide_show_import_form');
            Route::post('import', [InvestMentGuideController::class, 'importFromUrl'])->name('backend_investment_guide_import');
            Route::post('approve/{investment_guide}', [InvestMentGuideController::class, 'approve'])->name('backend_investment_guide_approve');
            Route::post('/reject/{investment_guide}', [InvestmentGuideController::class, 'reject'])->name('backend_investment_guide_reject');
        });

        Route::prefix('legal-documents')->group(function () {
            Route::get('/', [LegalDocumentController::class, 'index'])->name('backend_legal_document_index');
            Route::get('/create', [LegalDocumentController::class, 'create'])->name('backend_legal_document_create');
            Route::get('/edit/{document}', [LegalDocumentController::class, 'edit'])->name('backend_legal_document_edit');
            Route::post('/save/{document?}', [LegalDocumentController::class, 'save'])->name('backend_legal_document_save');
            Route::post('/mark-expired/{document}', [LegalDocumentController::class, 'markExpired'])->name('backend_legal_document_mark_expired');
            Route::post('/sync-ai/{document}', [LegalDocumentController::class, 'syncAi'])->name('backend_legal_document_sync_ai');
            Route::get('/download/{document}', [LegalDocumentController::class, 'download'])->name('backend_legal_document_download');
            Route::delete('/delete/{document}', [LegalDocumentController::class, 'delete'])->name('backend_legal_document_delete');
        });

        Route::get('file-manager', [FileManagerController::class, 'index'])->name('backend_file_manager');

        Route::prefix('setting')->group(function () {
            Route::get('/general', [SettingController::class, 'general'])->name('backend_setting_general');
            Route::get('/author', [SettingController::class, 'author'])->name('backend_setting_author');
            Route::get('/payment', [SettingController::class, 'payment'])->name('backend_setting_payment');
            Route::get('/social', [SettingController::class, 'social'])->name('backend_setting_social');
            Route::get('/seo', [SettingController::class, 'seo'])->name('backend_setting_seo');
            Route::get('/progress-template', [ProjectProgressController::class, 'templatePage'])->name('backend_setting_progress_template');
            Route::get('/chatbot', [SettingController::class, 'chatbot'])->name('backend_setting_chatbot');
            Route::get('/chatbot/basic', [SettingController::class, 'chatbotBasic'])->name('backend_chatbot_basic');
            Route::get('/chatbot/sync', [SettingController::class, 'chatbotSync'])->name('backend_chatbot_sync');
            Route::get('/chatbot/prompts', [SettingController::class, 'chatbotPrompts'])->name('backend_chatbot_prompts');
            Route::get('/chatbot/blacklist', [SettingController::class, 'chatbotBlacklist'])->name('backend_chatbot_blacklist');
            Route::get('/chatbot/sessions', [SettingController::class, 'chatbotSessions'])->name('backend_chatbot_sessions');
            Route::get('/chatbot/knowledge', [SettingController::class, 'chatbotKnowledge'])->name('backend_chatbot_knowledge');
            Route::get('/chatbot/usage', [SettingController::class, 'chatbotUsage'])->name('backend_chatbot_usage');
            Route::get('/chatbot/webhooks', [AIChatMonitorController::class, 'webhookHistory'])->name('backend_chatbot_webhooks');
            Route::get('/chatbot/page-scenarios', [SettingController::class, 'chatbotPageScenarios'])->name('backend_chatbot_page_scenarios');
            Route::get('/chatbot/quality', [SettingController::class, 'chatbotQuality'])->name('backend_chatbot_quality');
            Route::get('/chatbot/weekly-reports', [SettingController::class, 'chatbotWeeklyReports'])->name('backend_chatbot_weekly_reports');
            Route::get('/chatbot/citations', [SettingController::class, 'chatbotCitations'])->name('backend_chatbot_citations');
            Route::get('/chatbot/model-cycle', [SettingController::class, 'chatbotModelCycle'])->name('backend_chatbot_model_cycle');
            Route::get('/chatbot/procedures', [SettingController::class, 'chatbotProcedures'])->name('backend_chatbot_procedures');
            Route::get('/chatbot/config-history', [SettingController::class, 'chatbotConfigHistory'])->name('backend_chatbot_config_history');
            Route::get('/chatbot/alert-emails', [SettingController::class, 'chatbotAlertEmails'])->name('backend_chatbot_alert_emails');
            Route::post('/save', [SettingController::class, 'save'])->name('backend_setting_save');
        });

        Route::prefix('chatbot-admin')->middleware('can:chatbot_management')->group(function () {
            Route::get('/sync/settings', [ChatbotAdminController::class, 'getSyncSettings']);
            Route::post('/sync/settings', [ChatbotAdminController::class, 'updateSyncSettings']);
            Route::post('/sync/trigger', [ChatbotAdminController::class, 'triggerSync']);
            Route::post('/sync/swap', [ChatbotAdminController::class, 'swapSlots']);
            Route::get('/sync/history', [ChatbotAdminController::class, 'getSyncHistory']);
            Route::get('/extract/config', [ChatbotAdminController::class, 'getExtractConfig']);
            Route::post('/extract', [ChatbotAdminController::class, 'extract']);
            Route::get('/extract-jobs/{jobId}', [ChatbotAdminController::class, 'getExtractJob']);
            Route::get('/knowledge/config', [ChatbotAdminController::class, 'getKnowledgeConfig']);
            Route::post('/knowledge', [ChatbotAdminController::class, 'createKnowledge']);
            Route::get('/knowledge/jobs', [ChatbotAdminController::class, 'getKnowledgeJobs']);
            Route::get('/knowledge/jobs/{jobId}', [ChatbotAdminController::class, 'getKnowledgeJob']);
            Route::get('/knowledge', [ChatbotAdminController::class, 'getKnowledgeDocs']);
            Route::get('/knowledge/export', [ChatbotAdminController::class, 'exportKnowledgeDocs']);
            Route::get('/knowledge/{docId}', [ChatbotAdminController::class, 'getKnowledgeDoc']);
            Route::patch('/knowledge/{docId}', [ChatbotAdminController::class, 'updateKnowledgeDoc']);
            Route::delete('/knowledge/{docId}', [ChatbotAdminController::class, 'deleteKnowledgeDoc']);
            Route::get('/usage', [ChatbotAdminController::class, 'getUsage']);
            Route::get('/usage/summary', [ChatbotAdminController::class, 'getUsageSummary']);

            Route::get('/prompts', [ChatbotAdminController::class, 'getPrompts']);
            Route::put('/prompts/{key}/{language}', [ChatbotAdminController::class, 'updatePrompt']);
            Route::post('/prompts/{key}/{language}/reset', [ChatbotAdminController::class, 'resetPrompt']);

            Route::get('/blacklist', [ChatbotAdminController::class, 'getBlacklist']);
            Route::post('/blacklist', [ChatbotAdminController::class, 'addBlacklistKeyword']);
            Route::put('/blacklist/{keywordId}', [ChatbotAdminController::class, 'updateBlacklistKeyword']);
            Route::delete('/blacklist/{keywordId}', [ChatbotAdminController::class, 'deleteBlacklistKeyword']);
            Route::put('/blacklist/refusal/{group}/{language}', [ChatbotAdminController::class, 'updateBlacklistRefusal']);
            Route::post('/blacklist/refusal/{group}/{language}/reset', [ChatbotAdminController::class, 'resetBlacklistRefusal']);
            Route::get('/blacklist/log', [ChatbotAdminController::class, 'getBlacklistLog']);

            Route::get('/sessions', [ChatbotAdminController::class, 'getSessions']);
            Route::get('/sessions/stats', [ChatbotAdminController::class, 'getSessionStats']);
            Route::get('/sessions/export', [ChatbotAdminController::class, 'exportSessions']);
            Route::get('/sessions/{sessionId}/export', [ChatbotAdminController::class, 'exportSingleSession']);
            Route::get('/sessions/{sessionId}', [ChatbotAdminController::class, 'getSessionDetail']);

            Route::get('/feedback', [ChatbotAdminController::class, 'getFeedbackList']);

            // Phase 2 Admin Proxy APIs (4.6 - 4.18)
            Route::get('/stats/citations', [ChatbotAdminController::class, 'getCitationsStats']);

            Route::get('/alert-emails', [ChatbotAdminController::class, 'getAlertEmails']);
            Route::put('/alert-emails', [ChatbotAdminController::class, 'updateAlertEmails']);
            Route::post('/alert-emails/test', [ChatbotAdminController::class, 'testAlertEmails']);

            Route::get('/page-scenarios', [ChatbotAdminController::class, 'getPageScenarios']);
            Route::put('/page-scenarios/{page}/{language}', [ChatbotAdminController::class, 'updatePageScenario']);
            Route::post('/page-scenarios/{page}/{language}/reset', [ChatbotAdminController::class, 'resetPageScenario']);

            Route::get('/config-history', [ChatbotAdminController::class, 'getConfigHistory']);
            Route::post('/config-history/{id}/restore', [ChatbotAdminController::class, 'restoreConfigHistory']);

            Route::get('/quality/report', [ChatbotAdminController::class, 'getQualityReport']);
            Route::get('/quality/review', [ChatbotAdminController::class, 'getQualityReview']);
            Route::get('/quality/improvements', [ChatbotAdminController::class, 'getQualityImprovements']);
            Route::post('/quality/improvements', [ChatbotAdminController::class, 'createQualityImprovement']);
            Route::patch('/quality/improvements/{id}', [ChatbotAdminController::class, 'updateQualityImprovement']);
            Route::delete('/quality/improvements/{id}', [ChatbotAdminController::class, 'deleteQualityImprovement']);

            Route::get('/reports/weekly/settings', [ChatbotAdminController::class, 'getWeeklyReportSettings']);
            Route::put('/reports/weekly/settings', [ChatbotAdminController::class, 'updateWeeklyReportSettings']);
            Route::get('/reports/weekly', [ChatbotAdminController::class, 'previewWeeklyReport']);
            Route::post('/reports/weekly/send', [ChatbotAdminController::class, 'sendWeeklyReportNow']);

            Route::get('/rollout', [ChatbotAdminController::class, 'getModelRollout']);
            Route::put('/rollout', [ChatbotAdminController::class, 'updateModelRollout']);
            Route::post('/rollout/rollback', [ChatbotAdminController::class, 'rollbackModelRollout']);
            Route::post('/rollout/approvals', [ChatbotAdminController::class, 'createRolloutApproval']);
            Route::get('/rollout/approvals', [ChatbotAdminController::class, 'getRolloutApprovals']);
            Route::post('/rollout/approvals/{id}/decision', [ChatbotAdminController::class, 'decideRolloutApproval']);
            Route::get('/rollout/compare', [ChatbotAdminController::class, 'compareModelRollout']);

            Route::get('/config-drafts', [ChatbotAdminController::class, 'getConfigDrafts']);
            Route::put('/config-drafts', [ChatbotAdminController::class, 'saveConfigDraft']);
            Route::post('/config-drafts/apply', [ChatbotAdminController::class, 'applyConfigDrafts']);
            Route::delete('/config-drafts', [ChatbotAdminController::class, 'deleteConfigDraft']);

            Route::post('/evals/runs', [ChatbotAdminController::class, 'startEvalRun']);
            Route::get('/evals/runs', [ChatbotAdminController::class, 'getEvalRuns']);
            Route::get('/evals/runs/{id}', [ChatbotAdminController::class, 'getEvalRunDetail']);
            Route::get('/evals/compare', [ChatbotAdminController::class, 'compareEvalRuns']);
            Route::get('/evals/settings', [ChatbotAdminController::class, 'getEvalSettings']);
            Route::put('/evals/settings', [ChatbotAdminController::class, 'updateEvalSettings']);

            Route::get('/procedures/status', [ChatbotAdminController::class, 'getProceduresStatus']);
            Route::get('/procedures/export', [ChatbotAdminController::class, 'exportProceduresExcel']);
            Route::post('/procedures/import', [ChatbotAdminController::class, 'importProceduresExcel']);
        });

        Route::prefix('user')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('backend_user');
            Route::post('save/{user?}', [UserController::class, 'save'])->name('backend_user_save');
            Route::get('create', [UserController::class, 'edit'])->name('backend_user_create');
            Route::get('edit/{user}', [UserController::class, 'edit'])->name('backend_user_edit');
            Route::delete('delete/{user}', [UserController::class, 'delete'])->name('backend_user_delete');
            Route::post('approve/{user}', [UserController::class, 'approve'])->name('backend_user_approve');
            Route::post('/reject/{user}', [UserController::class, 'reject'])->name('backend_user_reject');
        });
        Route::redirect('users', '/backend/user');
        Route::redirect('users/create', '/backend/user/create');

        Route::prefix('notification')->group(function () {
            Route::get('/read-all', [NotificationController::class, 'readAll'])->name('backend_notification_read_all');
            Route::get('/read/{id}', [NotificationController::class, 'read'])->name('backend_notification_read');
        });

        Route::prefix('group')->group(function () {
            Route::get('/', [GroupController::class, 'index'])->name('backend_group');
            Route::post('save/{group?}', [GroupController::class, 'save'])->name('backend_group_save');
            Route::get('create', [GroupController::class, 'edit'])->name('backend_group_create');
            Route::get('edit/{group}', [GroupController::class, 'edit'])->name('backend_group_edit');
            Route::get('delete/{group}', [GroupController::class, 'delete'])->name('backend_group_delete');
        });
        Route::redirect('groups', '/backend/group');
        Route::redirect('groups/create', '/backend/group/create');

        Route::prefix('project')->group(function () {
            Route::get('/', [ProjectController::class, 'index'])->name('backend_project');
            Route::post('/', [ProjectController::class, 'saveDataIndex'])->name('backend_project_save_data_index');
            Route::get('create', [ProjectController::class, 'edit'])->name('backend_project_create');
            Route::get('edit/{project}', [ProjectController::class, 'edit'])->name('backend_project_edit');
            Route::post('save/{project?}', [ProjectController::class, 'save'])->name('backend_project_save');
            Route::get('delete/{id}', [ProjectController::class, 'delete'])->name('backend_project_delete');
            Route::post('bulk_delete', [ProjectController::class, 'bulkDelete'])->name('backend_project_bulk_delete');
            Route::post('/approve/{project}', [ProjectController::class, 'approve'])->name('backend_project_approve');
            Route::post('/bulk-approve', [ProjectController::class, 'bulkApprove'])->name('backend_project_bulk_approve');
            Route::post('/reject/{project}', [ProjectController::class, 'reject'])->name('backend_project_reject');
            Route::post('/remove-from-map/{project}', [ProjectController::class, 'removeFromMap'])->name('backend_project_remove_from_map');
            Route::post('/restore-to-map/{project}', [ProjectController::class, 'restoreToMap'])->name('backend_project_restore_to_map');
            Route::get('/{project}/versions', [ProjectController::class, 'versions'])->name('backend_project_versions');
            Route::get('/{project}/versions/{version}/diff', [ProjectController::class, 'versionDiff'])->name('backend_project_version_diff');
            Route::post('/{project}/versions/{version}/restore', [ProjectController::class, 'restoreVersion'])->name('backend_project_version_restore');
            Route::delete('/{project}/versions/{version}', [ProjectController::class, 'deleteVersion'])->name('backend_project_version_delete');
            Route::get('/export', [ProjectController::class, 'exportCsv'])->name('backend_project_export');
            Route::get('/{id}/progress', [ProjectProgressController::class, 'cmsShow'])->name('backend_project_progress_show');
            Route::put('/{id}/progress', [ProjectProgressController::class, 'cmsUpdate'])->name('backend_project_progress_update');
            Route::get('/{id}/progress/logs', [ProjectProgressController::class, 'cmsLogs'])->name('backend_project_progress_logs');
        });

        Route::prefix('vrtour')->group(function () {
            Route::prefix('skin')->group(function () {
                Route::get('index', [SkinController::class, 'index'])->name('backend_vrtour_skin_index');
                Route::get('get-data/{vrtour_id}/{type}', [SkinController::class, 'getDataAll'])->name('backend_vrtour_skin_getdata');
                Route::post('update-data/{vrtour_id}', [SkinController::class, 'updateDataAll'])->name('backend_vrtour_skin_updatedata');
                Route::post('reject',[SkinController::class,'rejectAll'])->name('backend_vrtour_skin_reject_all');
                Route::post('approve', [SkinController::class,'approveAll'])->name('backend_vrtour_skin_approve_all');
                Route::get('diff', [SkinController::class, 'getDiff'])->name('backend_skin_diff');
            });
            Route::prefix('hotspot')->group(function () {
                Route::get('index', [HotspotController::class, 'index'])->name('backend_vrtour_hotspot_index');
                Route::get('get-hotspot/{id}', [HotspotController::class, 'getHotspot'])->name('backend_vrtour_get_hotspot_index');
                Route::get('edit/{id}', [HotspotController::class, 'edit'])->name('backend_vrtour_hotspot_edit');
                Route::post('save/{id}', [HotspotController::class, 'store'])->name('backend_vrtour_hotspot_store');
                Route::post('approve/{hotspot}', [HotspotController::class, 'approve'])->name('backend_vrtour_hotspot_approve');
                Route::post('reject/{hotspot}', [HotspotController::class, 'reject'])->name('backend_vrtour_hotspot_reject');
                Route::post('bulk-status', [HotspotController::class, 'bulkUpdateStatus'])->name('backend_vrtour_hotspot_bulk_status');
                Route::post('export', [HotspotController::class, 'exportExcel'])->name('backend_vrtour_hotspot_export');
                Route::get('occupancy-stats', [HotspotController::class, 'occupancyStats'])->name('backend_vrtour_hotspot_occupancy_stats');
                Route::post('vacancy-threshold', [HotspotController::class, 'updateVacancyThreshold'])->name('backend_vrtour_hotspot_vacancy_threshold');
            });
            Route::prefix('edit-hotspot')->group(function () {
                Route::get('/', [EditVrtourHotspotController::class, 'list'])->name('backend_vrtour_edit_hotspot_index');
                // Mở dự án: tự tìm Panorama và chuyển sang URL động
                Route::get('{vrtour_id}', [EditVrtourHotspotController::class, 'index'])->name('backend_vrtour_edit_hotspot_edit');
                // Trang chỉnh sửa theo đúng dự án + Panorama
                Route::get('{vrtour_id}/{panorama_id}', [EditVrtourHotspotController::class, 'edit'])->name('backend_vrtour_edit_hotspot_panorama');
                Route::get('{vrtour_id}/media/{file}', [EditVrtourHotspotController::class, 'media'])->name('backend_vrtour_edit_hotspot_media');
                Route::get('{vrtour_id}/{panorama_id}/tile/{face}/{level}/{row}/{column}', [EditVrtourHotspotController::class, 'tile'])->name('backend_vrtour_edit_hotspot_tile');
                Route::get('get-data/{vrtour_id}/{panorama_id}', [EditVrtourHotspotController::class, 'getData'])->name('backend_vrtour_edit_hotspot_getdata');
                Route::post('save/{vrtour_id}/{panorama_id}', [EditVrtourHotspotController::class, 'saveJson'])->name('backend_vrtour_edit_hotspot_save');
                Route::post('reset/{vrtour_id}/{panorama_id}', [EditVrtourHotspotController::class, 'resetJson'])->name('backend_vrtour_edit_hotspot_reset');
                Route::post('{vrtour_id}/{panorama_id}/review', [EditVrtourHotspotController::class, 'review'])->name('backend_vrtour_edit_hotspot_review');
                Route::get('edit-hotspot/{vrtour_id}/{panorama_id}/preview',[EditVrtourHotspotController::class, 'preview'])->name('backend_vrtour_edit_hotspot_preview');
            });

            Route::prefix('content')->group(function () {
                Route::get('index', [ContentController::class, 'index'])->name('backend_vrtour_content_index');
                Route::get('get-data/{vrtour_id}', [ContentController::class, 'getDataAll'])->name('backend_vrtour_content_getdata');
                Route::get('edit/{id}', [ContentController::class, 'edit'])->name('backend_vrtour_content_edit');
                Route::post('save/{id}', [ContentController::class, 'store'])->name('backend_vrtour_content_store');
                Route::post('approve/{content}', [ContentController::class, 'approve'])->name('backend_vrtour_content_approve');
                Route::post('reject/{content}', [ContentController::class, 'reject'])->name('backend_vrtour_content_reject');
            });
            Route::prefix('approval')->group(function () {
                Route::get('index',[ApprovalController::class, 'index'])->name('backend_vrtour_approval_index');
                Route::get('get-pending-count', [ApprovalController::class, 'getPendingCount'])->name('backend_vrtour_approval_get_pending_count');
                Route::post('schedule/{project}', [ApprovalController::class, 'schedulePublish'])->name('backend_vrtour_approval_schedule');
                Route::post('schedule/{schedule}/postpone', [ApprovalController::class, 'postponeSchedule'])->name('backend_vrtour_approval_postpone');
                Route::post('schedule/{schedule}/publish-now', [ApprovalController::class, 'publishScheduleNow'])->name('backend_vrtour_approval_publish_now');
                Route::post('schedule/{schedule}/cancel', [ApprovalController::class, 'cancelSchedule'])->name('backend_vrtour_approval_cancel');
                Route::get('check-resources/{project}', [ApprovalController::class, 'checkBrokenResources'])->name('backend_vrtour_approval_check_resources');
            });
            Route::prefix('history')->group(function () {
                Route::get('/', [VersionHistoryController::class, 'index'])->name('backend_vrtour_history_index');
                Route::get('compare', [VersionHistoryController::class, 'compare'])->name('backend_vrtour_history_compare');
                Route::post('restore/prepare', [VersionHistoryController::class, 'restorePrepare'])->name('backend_vrtour_history_restore_prepare');
                Route::post('restore/confirm', [VersionHistoryController::class, 'restoreConfirm'])->name('backend_vrtour_history_restore_confirm');
                Route::get('export-pdf', [VersionHistoryController::class, 'exportPdf'])->name('backend_vrtour_history_export_pdf');
            });
            Route::prefix('distribution')->group(function () {
                Route::get('/', [DistributionController::class, 'index'])->name('backend_vrtour_distribution_index');
                Route::post('/generate/{project}', [DistributionController::class, 'generate'])->name('backend_vrtour_distribution_generate');
                Route::post('/embed-config/{project}', [DistributionController::class, 'saveEmbedConfig'])->name('backend_vrtour_distribution_embed_config');
                Route::post('/revoke/{qrCode}', [DistributionController::class, 'revoke'])->name('backend_vrtour_distribution_revoke');
            });

        });

        Route::prefix('ai-monitor')->group(function () {
            Route::get('/overview', [AIChatMonitorController::class, 'overview'])->name('backend_chatbot_overview');
            Route::get('/status', [AIChatMonitorController::class, 'getApiStatus'])->name('backend_ai_monitor_status');
            Route::get('/advanced-stats', [AIChatMonitorController::class, 'getAdvancedStats'])->name('backend_ai_monitor_advanced_stats');
            Route::get('/extra-stats', [AIChatMonitorController::class, 'getExtraStats'])->name('backend_ai_monitor_extra_stats');
        });

        Route::prefix('map-layers')->group(function () {
            Route::get('/', [MapLayerController::class, 'index'])->name('backend_map_layer');
            Route::get('/create', [MapLayerController::class, 'create'])->name('backend_map_layer_create');
            Route::get('/edit/{layer}', [MapLayerController::class, 'edit'])->name('backend_map_layer_edit');
            Route::post('/save/{layer?}', [MapLayerController::class, 'save'])->name('backend_map_layer_save');
            Route::post('/delete/{id}', [MapLayerController::class, 'delete'])->name('backend_map_layer_delete');
            Route::post('/toggle-status', [MapLayerController::class, 'toggleStatus'])->name('backend_map_layer_toggle_status');
            Route::post('/reorder', [MapLayerController::class, 'reorder'])->name('backend_map_layer_reorder');
            Route::post('/test-connection', [MapLayerController::class, 'testConnection'])->name('backend_map_layer_test_connection');
        });

        Route::prefix('map-monitor')->group(function () {
            Route::get('/', [MapSourceMonitorController::class, 'index'])->name('backend_map_monitor');
            Route::get('/detail/{id}', [MapSourceMonitorController::class, 'detail'])->name('backend_map_monitor_detail');
            Route::post('/check-now/{id}', [MapSourceMonitorController::class, 'checkNow'])->name('backend_map_monitor_check_now');
            Route::post('/check-all', [MapSourceMonitorController::class, 'checkAllNow'])->name('backend_map_monitor_check_all');
            Route::post('/threshold/{id}', [MapSourceMonitorController::class, 'updateThreshold'])->name('backend_map_monitor_threshold');
        });
        Route::redirect('map-source-monitor', '/backend/map-monitor');
    });
});

Route::middleware(['auth', 'can:file_manager'])->group(function () {
    Route::any('/ckfinder/connector', '\CKSource\CKFinderBridge\Controller\CKFinderController@requestAction')->name('ckfinder_connector');
    Route::any('/ckfinder/browser', '\CKSource\CKFinderBridge\Controller\CKFinderController@browserAction')->name('ckfinder_browser');
});

// CMS Progress APIs (khớp đường dẫn spec /cms/api/... và dùng chung session auth CMS)
Route::middleware(['web', 'auth'])->prefix('cms/api')->group(function () {
    Route::get('/projects/{id}/progress', [ProjectProgressController::class, 'cmsShow'])->name('cms_api_project_progress_show');
    Route::put('/projects/{id}/progress', [ProjectProgressController::class, 'cmsUpdate'])->name('cms_api_project_progress_update');
    Route::get('/projects/{id}/progress/logs', [ProjectProgressController::class, 'cmsLogs'])->name('cms_api_project_progress_logs');
    Route::get('/progress-template', [ProjectProgressController::class, 'getTemplate'])->name('cms_api_progress_template_get');
    Route::put('/progress-template', [ProjectProgressController::class, 'updateTemplate'])->name('cms_api_progress_template_update');
});