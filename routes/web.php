<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RequirementTemplateController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Portal Unggah Mandiri Mitra Eksternal (Magic Link - Akses Publik Tanpa Login)
Route::get('/portal-mitra/{token}', [\App\Http\Controllers\ExternalPartnerPortalController::class, 'show'])
    ->middleware('throttle:20,1')
    ->name('portal.mitra.show');
Route::post('/portal-mitra/{token}/upload', [\App\Http\Controllers\ExternalPartnerPortalController::class, 'upload'])
    ->middleware('throttle:5,1')
    ->name('portal.mitra.upload');

// Authenticated Routes
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    // Profile & Notifications Settings
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'show'])->name('show');
        Route::put('/', [ProfileController::class, 'updateProfile'])->name('update');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
        Route::put('/channels', [ProfileController::class, 'updateChannels'])->name('channels');
        Route::post('/test-channel', [ProfileController::class, 'testChannel'])
            ->middleware('throttle:5,1')
            ->name('test-channel');
    });

    // Partners Management (create must precede {partner})
    Route::get('/partners', [PartnerController::class, 'index'])->name('partners.index');
    Route::middleware('role:admin,humas,legal')->group(function () {
        Route::get('/partners/create', [PartnerController::class, 'create'])->name('partners.create');
        Route::post('/partners', [PartnerController::class, 'store'])->name('partners.store');
        Route::get('/partners/{partner}/edit', [PartnerController::class, 'edit'])->name('partners.edit');
        Route::put('/partners/{partner}', [PartnerController::class, 'update'])->name('partners.update');
        Route::patch('/partners/{partner}', [PartnerController::class, 'update']);
    });
    Route::delete('/partners/{partner}', [PartnerController::class, 'destroy'])
        ->middleware('role:admin,humas')
        ->name('partners.destroy');
    Route::get('/partners/{partner}', [PartnerController::class, 'show'])->name('partners.show');

    // Departments (Unit Kerja) Management
    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::middleware('role:admin')->group(function () {
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
    });

    // Requirement Templates Management
    Route::get('/templates', [RequirementTemplateController::class, 'index'])->name('templates.index');
    Route::middleware('role:admin')->group(function () {
        Route::post('/templates', [RequirementTemplateController::class, 'store'])->name('templates.store');
        Route::put('/templates/{template}', [RequirementTemplateController::class, 'update'])->name('templates.update');
        Route::delete('/templates/{template}', [RequirementTemplateController::class, 'destroy'])->name('templates.destroy');
    });

    // Admin Users Management (Role Admin Only)
    Route::middleware('role:admin')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::patch('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
    });

    // Agreements in Process (Tahap 1 - 5)
    Route::prefix('agreements')->name('agreements.')->group(function () {
        Route::get('/process', [\App\Http\Controllers\AgreementProcessController::class, 'index'])->name('process');
        Route::get('/create', [\App\Http\Controllers\AgreementProcessController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\AgreementProcessController::class, 'store'])->name('store');
        Route::get('/check-duplicate', [\App\Http\Controllers\AgreementProcessController::class, 'checkDuplicate'])->name('check-duplicate');

        // Active Agreements Monitoring & Bulk Import (Tahap 6) - Must be before /{agreement}
        Route::get('/active', [\App\Http\Controllers\AgreementActiveController::class, 'index'])->name('active');
        Route::middleware('role:admin,humas')->group(function () {
            Route::get('/import/spreadsheet', [\App\Http\Controllers\AgreementActiveController::class, 'importForm'])->name('import.form');
            Route::get('/import/spreadsheet/template', [\App\Http\Controllers\AgreementActiveController::class, 'downloadTemplate'])->name('import.template');
            Route::post('/import/spreadsheet', [\App\Http\Controllers\AgreementActiveController::class, 'importProcess'])->name('import.process');
        });

        Route::get('/{agreement}', [\App\Http\Controllers\AgreementProcessController::class, 'show'])->name('show');
        Route::post('/{agreement}/renew', [\App\Http\Controllers\AgreementActiveController::class, 'renew'])->name('renew');
        Route::post('/{agreement}/advance', [\App\Http\Controllers\AgreementProcessController::class, 'advance'])->name('advance');
        Route::post('/{agreement}/rollback', [\App\Http\Controllers\AgreementProcessController::class, 'rollback'])->name('rollback');
        Route::post('/{agreement}/complete', [\App\Http\Controllers\AgreementProcessController::class, 'complete'])->name('complete');
        Route::post('/{agreement}/cancel', [\App\Http\Controllers\AgreementProcessController::class, 'cancel'])->name('cancel');
        Route::post('/{agreement}/reopen', [\App\Http\Controllers\AgreementProcessController::class, 'reopen'])->name('reopen');
        Route::post('/{agreement}/requirements/{requirement}/toggle', [\App\Http\Controllers\AgreementProcessController::class, 'toggleRequirement'])->name('requirements.toggle');
        
        // Magic Link Mitra Eksternal (Fase 2)
        Route::post('/{agreement}/magic-link/regenerate', [\App\Http\Controllers\AgreementProcessController::class, 'regenerateMagicLink'])->name('magic-link.regenerate');

        // PKS Turunan (Fase 2)
        Route::post('/{agreement}/pks', [\App\Http\Controllers\PksController::class, 'store'])->name('pks.store');

        // Evaluasi Kemitraan Berkala & Pra-Perpanjangan (Fase 2)
        Route::post('/{agreement}/evaluations', [\App\Http\Controllers\AgreementEvaluationController::class, 'store'])->name('evaluations.store');
        Route::delete('/{agreement}/evaluations/{evaluation}', [\App\Http\Controllers\AgreementEvaluationController::class, 'destroy'])->name('evaluations.destroy');

        // Documents Management (Tahap 5 & Final Signed MoU)
        Route::post('/{agreement}/signed-document', [\App\Http\Controllers\AgreementDocumentController::class, 'uploadSignedDocument'])->name('signed-document.upload');
        Route::post('/{agreement}/documents', [\App\Http\Controllers\AgreementDocumentController::class, 'store'])->name('documents.store');
        Route::post('/{agreement}/documents/upload', [\App\Http\Controllers\AgreementDocumentController::class, 'store'])->name('documents.upload');
        Route::get('/{agreement}/documents/{document}/preview', [\App\Http\Controllers\AgreementDocumentController::class, 'preview'])->name('documents.preview');
        Route::get('/{agreement}/documents/{document}/download', [\App\Http\Controllers\AgreementDocumentController::class, 'download'])->name('documents.download');
        Route::delete('/{agreement}/documents/{document}', [\App\Http\Controllers\AgreementDocumentController::class, 'destroy'])->name('documents.destroy');

        Route::post('/{agreement}/comments', [\App\Http\Controllers\AgreementProcessController::class, 'storeComment'])->name('comments.store');
    });

    // Perjanjian Kerja Sama (PKS) Teknis (Fase 2)
    Route::prefix('pks')->name('pks.')->group(function () {
        Route::get('/', [\App\Http\Controllers\PksController::class, 'index'])->name('index');
        Route::put('/{pk}', [\App\Http\Controllers\PksController::class, 'update'])->name('update');
        Route::delete('/{pk}', [\App\Http\Controllers\PksController::class, 'destroy'])->name('destroy');
        Route::get('/{pk}/download', [\App\Http\Controllers\PksController::class, 'download'])->name('download');
    });

    // In-App Notifications (Tahap 7)
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [\App\Http\Controllers\NotificationController::class, 'index'])->name('index');
        Route::get('/unread-feed', [\App\Http\Controllers\NotificationController::class, 'getUnread'])->name('unread');
        Route::post('/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('read-all');
        Route::match(['get', 'post'], '/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('read');
    });

    // Laporan & Rekapitulasi MoU (Excel & PDF)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ReportController::class, 'index'])->name('index');
        Route::get('/excel', [\App\Http\Controllers\ReportController::class, 'exportExcel'])->name('excel');
        Route::get('/pdf', [\App\Http\Controllers\ReportController::class, 'exportPdf'])->name('pdf');
    });

    // System Logs & Settings (Admin TI)
    Route::middleware('role:admin')->group(function () {
        Route::prefix('logs')->name('logs.')->group(function () {
            Route::get('/activity', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('activity');
            Route::get('/notifications', [\App\Http\Controllers\NotificationLogController::class, 'index'])->name('notifications');
            Route::post('/notifications/{notification}/resend', [\App\Http\Controllers\NotificationLogController::class, 'resend'])->name('notifications.resend');
        });

        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/', [\App\Http\Controllers\SettingController::class, 'index'])->name('index');
            Route::put('/', [\App\Http\Controllers\SettingController::class, 'update'])->name('update');
        });
    });
});
