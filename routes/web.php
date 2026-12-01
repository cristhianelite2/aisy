<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessAdminController;
use App\Http\Controllers\BusinessLandingController;
use App\Http\Controllers\MasterAdminController;
use App\Http\Controllers\MasterBillingController;
use App\Http\Controllers\MasterCrmController;
use App\Http\Controllers\MasterProspectController;
use App\Http\Controllers\MasterSecurityController;
use App\Http\Controllers\MasterUserController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PasswordLinkController;
use App\Http\Controllers\ProspectReportController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TwoFactorChallengeController;
use Illuminate\Support\Facades\Route;

// Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/login/verificar', [TwoFactorChallengeController::class, 'show'])->name('login.verify');
Route::post('/login/verificar', [TwoFactorChallengeController::class, 'verify'])->middleware('throttle:10,1')->name('login.verify.submit');
Route::get('/restablecer/{token}', [PasswordLinkController::class, 'show'])->name('password.reset');
Route::post('/restablecer', [PasswordLinkController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
Route::post('/soporte/salir', [SupportController::class, 'leave'])->middleware('auth')->name('support.leave');

// Master Super-Admin Console
Route::redirect('/maestro', '/admin'); // Dirección anterior del panel.
Route::middleware(['auth', 'can:superadmin'])->prefix('admin')->name('master.')->group(function (): void {
    Route::get('/', [MasterAdminController::class, 'index'])->name('index');
    Route::patch('/negocios/{business}/propietario', [MasterUserController::class, 'assignOwner'])->name('businesses.owner');

    Route::get('/usuarios', [MasterUserController::class, 'index'])->name('users');
    Route::post('/usuarios', [MasterUserController::class, 'store'])->name('users.store');
    Route::patch('/usuarios/{user}', [MasterUserController::class, 'update'])->name('users.update');
    Route::post('/usuarios/{user}/estado', [MasterUserController::class, 'toggleActive'])->name('users.toggle');
    Route::post('/usuarios/{user}/rol', [MasterUserController::class, 'setRole'])->middleware('throttle:10,1')->name('users.role');
    Route::post('/usuarios/{user}/enlace', [MasterUserController::class, 'accessLink'])->name('users.link');
    Route::post('/usuarios/{user}/entrar', [SupportController::class, 'enter'])->name('users.impersonate');

    Route::post('/negocios/{business}/estado', [MasterAdminController::class, 'toggleBusiness'])->name('businesses.toggle');
    Route::patch('/negocios/{business}/modulos', [MasterAdminController::class, 'features'])->name('businesses.features');

    Route::get('/cobros', [MasterBillingController::class, 'index'])->name('billing');
    Route::patch('/cobros/negocios/{business}', [MasterBillingController::class, 'updatePlan'])->name('billing.plan');
    Route::post('/cobros/pagos', [MasterBillingController::class, 'storePayment'])->name('billing.payments.store');
    Route::post('/cobros/pagos/{payment}/pagado', [MasterBillingController::class, 'markPaid'])->name('billing.payments.paid');
    Route::delete('/cobros/pagos/{payment}', [MasterBillingController::class, 'destroy'])->name('billing.payments.destroy');

    Route::get('/servicios', [MasterAdminController::class, 'status'])->name('status');
    Route::get('/bitacora', [MasterAdminController::class, 'audit'])->name('audit');

    Route::get('/seguridad', [MasterSecurityController::class, 'index'])->name('security');
    Route::post('/seguridad', [MasterSecurityController::class, 'enable'])->middleware('throttle:10,1')->name('security.enable');
    Route::delete('/seguridad', [MasterSecurityController::class, 'disable'])->middleware('throttle:10,1')->name('security.disable');

    Route::get('/crm', [MasterCrmController::class, 'index'])->name('crm');
    Route::post('/crm', [MasterCrmController::class, 'store'])->name('crm.store');
    Route::patch('/crm/{lead}/etapa', [MasterCrmController::class, 'move'])->whereNumber('lead')->name('crm.move');
    Route::post('/crm/{lead}/perdida', [MasterCrmController::class, 'lose'])->whereNumber('lead')->name('crm.lose');

    Route::get('/prospectos', [MasterProspectController::class, 'index'])->name('prospects');
    Route::post('/prospectos/importar', [MasterProspectController::class, 'import'])->name('prospects.import');
    Route::get('/prospectos/{prospect}', [MasterProspectController::class, 'show'])->whereNumber('prospect')->name('prospects.show');
    Route::post('/prospectos/{prospect}/enviado', [MasterProspectController::class, 'sent'])->whereNumber('prospect')->name('prospects.sent');
    Route::post('/prospectos/{prospect}/etapa', [MasterProspectController::class, 'stage'])->whereNumber('prospect')->name('prospects.stage');
    Route::post('/prospectos/{prospect}/analizar', [MasterProspectController::class, 'reanalyze'])->whereNumber('prospect')->name('prospects.reanalyze');
});

// Mini-reporte público que se manda a cada prospecto.
Route::get('/diagnostico/{token}', [ProspectReportController::class, 'show'])->middleware('throttle:30,1')->name('prospect.report');
Route::post('/diagnostico/{token}/baja', [ProspectReportController::class, 'optOut'])->middleware('throttle:10,1')->name('prospect.optout');

// Onboarding & Platform Entry
Route::get('/', [OnboardingController::class, 'index'])->name('home');
Route::get('/nuevo', [OnboardingController::class, 'index'])->name('onboarding.index');
Route::post('/nuevo', [OnboardingController::class, 'store'])->middleware('throttle:15,1')->name('onboarding.store');
Route::get('/nuevo/{slug}/progreso', [OnboardingController::class, 'progress'])->name('onboarding.progress');
Route::get('/nuevo/{slug}/stream', [OnboardingController::class, 'stream'])->name('onboarding.stream');

// Layer 2: Giro Admin Panel (Authenticated + Owner Verified)
Route::middleware('auth')->group(function (): void {
    Route::get('/{slug}/admin', [BusinessAdminController::class, 'dashboard'])->name('business.admin');
    Route::post('/{slug}/admin/features/toggle', [BusinessAdminController::class, 'toggleFeature'])->name('business.admin.toggle');
    Route::post('/{slug}/admin/assistant', [BusinessAdminController::class, 'assistantChat'])->name('business.admin.assistant');
    Route::get('/{slug}/admin/assistant/proactive', [BusinessAdminController::class, 'proactiveBrief'])->name('business.admin.assistant.proactive');
    Route::get('/{slug}/admin/whatsapp/qr', [BusinessAdminController::class, 'whatsappQr'])->name('business.admin.wa_qr');
    Route::post('/{slug}/admin/dead-times', [BusinessAdminController::class, 'triggerDeadTimes'])->name('business.admin.dead_times');
    Route::post('/{slug}/admin/catalog', [BusinessAdminController::class, 'addCatalogItem'])->name('business.admin.catalog');
    Route::patch('/{slug}/admin/catalog/{id}', [BusinessAdminController::class, 'updateCatalogItem'])->name('business.admin.catalog.update');
    Route::delete('/{slug}/admin/catalog/{id}', [BusinessAdminController::class, 'deleteCatalogItem'])->name('business.admin.catalog.delete');
    Route::post('/{slug}/admin/operations/{id}/status', [BusinessAdminController::class, 'updateOperationStatus'])->name('business.admin.op_status');
    Route::post('/{slug}/admin/appointments', [BusinessAdminController::class, 'createAppointment'])->name('business.admin.appointments');
    Route::post('/{slug}/admin/pos-sale', [BusinessAdminController::class, 'createPosSale'])->name('business.admin.pos_sale');
    Route::post('/{slug}/admin/promotions', [BusinessAdminController::class, 'createPromotion'])->name('business.admin.promotions');
    Route::post('/{slug}/admin/landing-config', [BusinessAdminController::class, 'saveLandingConfig'])->name('business.admin.landing_config');
});

// Layer 1: Custom Business Landing Page (Public)
Route::get('/{slug}', [BusinessLandingController::class, 'show'])->name('business.landing');
Route::post('/{slug}/event', [BusinessLandingController::class, 'trackEvent'])->middleware('throttle:60,1')->name('business.landing.event');
Route::post('/{slug}/action', [BusinessLandingController::class, 'submitAction'])->middleware('throttle:20,1')->name('business.landing.action');
