<?php

use App\Http\Controllers\AgentPortalController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\Macra\AlertController as MacraAlertController;
use App\Http\Controllers\Macra\AuditController as MacraAuditController;
use App\Http\Controllers\Macra\ComplaintController as MacraComplaintController;
use App\Http\Controllers\Macra\DashboardController as MacraDashboardController;
use App\Http\Controllers\Macra\LicenceController as MacraLicenceController;
use App\Http\Controllers\Macra\OperatorController as MacraOperatorController;
use App\Http\Controllers\Macra\ParcelController as MacraParcelController;
use App\Http\Controllers\Macra\ReportController as MacraReportController;
use App\Http\Controllers\Macra\RevenueController as MacraRevenueController;
use App\Http\Controllers\Macra\SettingController as MacraSettingController;
use App\Http\Controllers\Macra\StandardController as MacraStandardController;
use App\Http\Controllers\Macra\TariffController as MacraTariffController;
use App\Http\Controllers\Macra\TraceController as MacraTraceController;
use App\Http\Controllers\Macra\UserController as MacraUserController;
use App\Http\Controllers\MerchantController;
use App\Http\Controllers\Operator\AlertController as OperatorAlertController;
use App\Http\Controllers\Operator\ApiClientController as OperatorApiClientController;
use App\Http\Controllers\Operator\ComplaintController as OperatorComplaintController;
use App\Http\Controllers\Operator\DashboardController as OperatorDashboardController;
use App\Http\Controllers\Operator\DeviceController as OperatorDeviceController;
use App\Http\Controllers\Operator\ImportController as OperatorImportController;
use App\Http\Controllers\Operator\LicenceController as OperatorLicenceController;
use App\Http\Controllers\Operator\NetworkController as OperatorNetworkController;
use App\Http\Controllers\Operator\ParcelController as OperatorParcelController;
use App\Http\Controllers\Operator\ReportController as OperatorReportController;
use App\Http\Controllers\Operator\StandardController as OperatorStandardController;
use App\Http\Controllers\Operator\TariffController as OperatorTariffController;
use App\Http\Controllers\Operator\TraceController as OperatorTraceController;
use App\Http\Controllers\Operator\UserController as OperatorUserController;
use App\Http\Controllers\PublicPortalController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public portal
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/track', [PublicPortalController::class, 'track'])->name('portal.track');
Route::post('/track/{trackingNo}/verify', [PublicPortalController::class, 'startVerification'])
    ->middleware('throttle:public-api')->name('portal.track.verify.start');
Route::post('/track/verify/{sessionPublicId}', [PublicPortalController::class, 'submitVerification'])
    ->middleware('throttle:public-api')->name('portal.track.verify.submit');
Route::post('/track/{trackingNo}/confirm-delivery', [PublicPortalController::class, 'confirmDelivery'])
    ->middleware('throttle:public-api')->name('portal.track.confirm_delivery');
Route::get('/chat', [PublicPortalController::class, 'chat'])->name('portal.chat');
Route::post('/chat', [PublicPortalController::class, 'chatRespond'])
    ->middleware('throttle:public-api')->name('portal.chat.send');
Route::get('/complaints', [PublicPortalController::class, 'complaintsCreate'])->name('portal.complaints');
Route::post('/complaints', [PublicPortalController::class, 'complaintsStore'])
    ->middleware('throttle:public-api')->name('portal.complaints.store');
Route::get('/complaints/{reference}', [PublicPortalController::class, 'complaintsShow'])->name('portal.complaints.show');
Route::post('/complaints/{reference}/survey', [PublicPortalController::class, 'complaintsSurvey'])->name('portal.complaints.survey');
Route::get('/privacy', [PublicPortalController::class, 'privacy'])->name('portal.privacy');
Route::get('/api-docs', [PublicPortalController::class, 'apiDocs'])->name('portal.api_docs');
Route::get('/send', [PublicPortalController::class, 'sendParcel'])->name('portal.send');
Route::get('/service-points', [PublicPortalController::class, 'servicePoints'])->name('portal.service_points');
Route::get('/help', [PublicPortalController::class, 'help'])->name('portal.help');
Route::post('/language', function (Request $request) {
    $locale = $request->validate(['locale' => ['required', 'in:en,ny']])['locale'];
    $request->session()->put('locale', $locale);
    app()->setLocale($locale);

    return redirect()->back();
})->name('portal.language');
Route::get('/register', [CustomerAccountController::class, 'showRegister'])->name('customer.register');
Route::post('/register', [CustomerAccountController::class, 'register'])->middleware('throttle:login')->name('customer.register.submit');
Route::get('/merchants/register', [MerchantController::class, 'showRegister'])->name('merchant.register');
Route::post('/merchants/register', [MerchantController::class, 'register'])->middleware('throttle:login')->name('merchant.register.submit');

/*
|--------------------------------------------------------------------------
| Authentication and account security
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/dashboard', [AuthController::class, 'dashboard'])->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/mfa/challenge', [MfaController::class, 'challenge'])->name('mfa.challenge');
    Route::post('/mfa/challenge', [MfaController::class, 'verifyChallenge'])->middleware('throttle:login')->name('mfa.challenge.submit');
    Route::get('/mfa/setup', [MfaController::class, 'setup'])->name('mfa.setup');
    Route::post('/mfa/setup', [MfaController::class, 'confirmSetup'])->middleware('throttle:login')->name('mfa.setup.submit');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::post('/password', [PasswordController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'role:consumer'])->prefix('account')->name('customer.')->group(function () {
    Route::get('/', [CustomerAccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/messages', [CustomerAccountController::class, 'messages'])->name('messages');
    Route::get('/profile', [CustomerAccountController::class, 'profile'])->name('profile');
    Route::put('/profile', [CustomerAccountController::class, 'updateProfile'])->name('profile.update');
    Route::get('/addresses', [CustomerAccountController::class, 'addresses'])->name('addresses');
    Route::post('/addresses', [CustomerAccountController::class, 'storeAddress'])->name('addresses.store');
    Route::delete('/addresses/{address}', [CustomerAccountController::class, 'deleteAddress'])->name('addresses.destroy');
});

Route::middleware(['auth', 'role:merchant'])->prefix('merchant')->name('merchant.')->group(function () {
    Route::get('/', [MerchantController::class, 'dashboard'])->name('dashboard');
    Route::get('/shipments/create', [MerchantController::class, 'createShipment'])->name('shipments.create');
    Route::post('/shipments', [MerchantController::class, 'storeShipment'])->name('shipments.store');
    Route::post('/payments', [MerchantController::class, 'createPayment'])->name('payments.store');
});

/*
|--------------------------------------------------------------------------
| Field agent PWA shell (session-authenticated; data calls go through /api/v1/agent)
|--------------------------------------------------------------------------
*/
Route::get('/agent', [AgentPortalController::class, 'home'])
    ->middleware(['auth', 'role:agent', 'mfa'])
    ->name('agent.home');

/*
|--------------------------------------------------------------------------
| Operator portal
|--------------------------------------------------------------------------
*/
Route::prefix('operator')->name('operator.')->middleware(['auth', 'mfa', 'role:operator_admin,branch_manager'])->group(function () {
    Route::get('/', [OperatorDashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');

    Route::get('/parcels', [OperatorParcelController::class, 'index'])->middleware('permission:parcels.view')->name('parcels.index');
    Route::get('/parcels/create', [OperatorParcelController::class, 'create'])->middleware('permission:parcels.manage')->name('parcels.create');
    Route::post('/parcels', [OperatorParcelController::class, 'store'])->middleware('permission:parcels.manage')->name('parcels.store');
    Route::get('/parcels/{parcel}', [OperatorParcelController::class, 'show'])->middleware('permission:parcels.view')->name('parcels.show');
    Route::get('/parcels/{parcel}/label', [OperatorParcelController::class, 'label'])->middleware('permission:parcels.view')->name('parcels.label');
    Route::post('/parcels/{parcel}/events', [OperatorParcelController::class, 'recordEvent'])->middleware('permission:parcels.manage')->name('parcels.events.store');

    Route::get('/alerts', [OperatorAlertController::class, 'index'])->middleware('permission:alerts.view')->name('alerts.index');
    Route::get('/alerts/{alert}', [OperatorAlertController::class, 'show'])->middleware('permission:alerts.view')->name('alerts.show');

    Route::get('/traces', [OperatorTraceController::class, 'index'])->middleware('permission:traces.respond')->name('traces.index');
    Route::post('/traces/{trace}/respond', [OperatorTraceController::class, 'respond'])->middleware('permission:traces.respond')->name('traces.respond');

    Route::get('/complaints', [OperatorComplaintController::class, 'index'])->middleware('permission:complaints.view')->name('complaints.index');
    Route::get('/complaints/{complaint}', [OperatorComplaintController::class, 'show'])->middleware('permission:complaints.view')->name('complaints.show');
    Route::get('/complaints/evidence/{evidence}', [OperatorComplaintController::class, 'downloadEvidence'])->middleware('permission:complaints.view')->name('complaints.evidence.download');
    Route::post('/complaints/{complaint}/respond', [OperatorComplaintController::class, 'respond'])->middleware('permission:complaints.respond')->name('complaints.respond');
    Route::post('/complaints/{complaint}/status', [OperatorComplaintController::class, 'updateStatus'])->middleware('permission:complaints.respond')->name('complaints.status');

    Route::get('/imports', [OperatorImportController::class, 'index'])->middleware('permission:imports.manage')->name('imports.index');
    Route::get('/imports/create', [OperatorImportController::class, 'create'])->middleware('permission:imports.manage')->name('imports.create');
    Route::post('/imports', [OperatorImportController::class, 'store'])->middleware('permission:imports.manage')->name('imports.store');
    Route::get('/imports/{importRun}', [OperatorImportController::class, 'show'])->middleware('permission:imports.manage')->name('imports.show');

    Route::get('/tariffs', [OperatorTariffController::class, 'index'])->middleware('permission:tariffs.view')->name('tariffs.index');
    Route::get('/tariffs/create', [OperatorTariffController::class, 'create'])->middleware('permission:tariffs.manage')->name('tariffs.create');
    Route::post('/tariffs', [OperatorTariffController::class, 'store'])->middleware('permission:tariffs.manage')->name('tariffs.store');

    Route::get('/standards', [OperatorStandardController::class, 'index'])->middleware('permission:standards.view')->name('standards.index');
    Route::get('/licence', [OperatorLicenceController::class, 'index'])->middleware('permission:licensing.view')->name('licence.index');

    Route::get('/devices', [OperatorDeviceController::class, 'index'])->middleware('permission:devices.manage')->name('devices.index');
    Route::post('/devices/{device}/revoke', [OperatorDeviceController::class, 'revoke'])->middleware('permission:devices.manage')->name('devices.revoke');

    Route::get('/api-clients', [OperatorApiClientController::class, 'index'])->middleware('permission:api-clients.manage')->name('api-clients.index');
    Route::get('/api-clients/create', [OperatorApiClientController::class, 'create'])->middleware('permission:api-clients.manage')->name('api-clients.create');
    Route::post('/api-clients', [OperatorApiClientController::class, 'store'])->middleware('permission:api-clients.manage')->name('api-clients.store');
    Route::post('/api-clients/{apiClient}/revoke', [OperatorApiClientController::class, 'revoke'])->middleware('permission:api-clients.manage')->name('api-clients.revoke');

    Route::get('/users', [OperatorUserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::get('/users/create', [OperatorUserController::class, 'create'])->middleware('permission:users.manage')->name('users.create');
    Route::post('/users', [OperatorUserController::class, 'store'])->middleware('permission:users.manage')->name('users.store');

    Route::get('/reports', [OperatorReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('/reports/export/{format}', [OperatorReportController::class, 'export'])->middleware('permission:reports.view')->whereIn('format', ['csv', 'pdf'])->name('reports.export');
    Route::get('/network', [OperatorNetworkController::class, 'index'])->middleware('permission:users.manage')->name('network.index');
    Route::post('/network/branches', [OperatorNetworkController::class, 'storeBranch'])->middleware('permission:users.manage')->name('network.branches.store');
    Route::post('/network/agents', [OperatorNetworkController::class, 'storeAgent'])->middleware('permission:users.manage')->name('network.agents.store');
});

/*
|--------------------------------------------------------------------------
| MACRA regulator portal
|--------------------------------------------------------------------------
*/
Route::prefix('macra')->name('macra.')->middleware(['auth', 'mfa', 'role:macra_admin,macra_officer'])->group(function () {
    Route::get('/', [MacraDashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');

    Route::get('/operators', [MacraOperatorController::class, 'index'])->middleware('permission:licensing.view')->name('operators.index');
    Route::get('/operators/{operator}', [MacraOperatorController::class, 'show'])->middleware('permission:licensing.view')->name('operators.show');
    Route::post('/operators/{operator}/sync-licence', [MacraOperatorController::class, 'syncLicence'])->middleware('permission:licensing.manage')->name('operators.sync-licence');

    Route::get('/licences', [MacraLicenceController::class, 'index'])->middleware('permission:licensing.view')->name('licences.index');
    Route::post('/licences/sync', [MacraLicenceController::class, 'syncAll'])->middleware('permission:licensing.manage')->name('licences.sync');

    Route::get('/parcels', [MacraParcelController::class, 'index'])->middleware('permission:parcels.view')->name('parcels.index');
    Route::get('/parcels/{parcel}', [MacraParcelController::class, 'show'])->middleware('permission:parcels.view')->name('parcels.show');
    Route::post('/parcels/{parcel}/traces', [MacraTraceController::class, 'open'])->middleware('permission:traces.manage')->name('parcels.traces.store');

    Route::get('/alerts', [MacraAlertController::class, 'index'])->middleware('permission:alerts.view')->name('alerts.index');
    Route::get('/alerts/{alert}', [MacraAlertController::class, 'show'])->middleware('permission:alerts.view')->name('alerts.show');
    Route::post('/alerts/{alert}/acknowledge', [MacraAlertController::class, 'acknowledge'])->middleware('permission:alerts.manage')->name('alerts.acknowledge');
    Route::post('/alerts/{alert}/resolve', [MacraAlertController::class, 'resolve'])->middleware('permission:alerts.manage')->name('alerts.resolve');
    Route::post('/alerts/{alert}/override', [MacraAlertController::class, 'override'])->middleware('permission:alerts.manage')->name('alerts.override');

    Route::get('/traces', [MacraTraceController::class, 'index'])->middleware('permission:traces.manage')->name('traces.index');
    Route::post('/traces/{trace}/close', [MacraTraceController::class, 'close'])->middleware('permission:traces.manage')->name('traces.close');

    Route::get('/tariffs', [MacraTariffController::class, 'index'])->middleware('permission:tariffs.view')->name('tariffs.index');
    Route::get('/tariffs/create', [MacraTariffController::class, 'create'])->middleware('permission:tariffs.manage')->name('tariffs.create');
    Route::post('/tariffs', [MacraTariffController::class, 'store'])->middleware('permission:tariffs.manage')->name('tariffs.store');

    Route::get('/standards', [MacraStandardController::class, 'index'])->middleware('permission:standards.view')->name('standards.index');
    Route::get('/standards/create', [MacraStandardController::class, 'create'])->middleware('permission:standards.manage')->name('standards.create');
    Route::post('/standards', [MacraStandardController::class, 'store'])->middleware('permission:standards.manage')->name('standards.store');

    Route::get('/complaints', [MacraComplaintController::class, 'index'])->middleware('permission:complaints.view')->name('complaints.index');
    Route::get('/complaints/{complaint}', [MacraComplaintController::class, 'show'])->middleware('permission:complaints.view')->name('complaints.show');
    Route::get('/complaints/evidence/{evidence}', [MacraComplaintController::class, 'downloadEvidence'])->middleware('permission:complaints.view')->name('complaints.evidence.download');
    Route::post('/complaints/{complaint}/respond', [MacraComplaintController::class, 'respond'])->middleware('permission:complaints.manage')->name('complaints.respond');
    Route::post('/complaints/{complaint}/status', [MacraComplaintController::class, 'updateStatus'])->middleware('permission:complaints.manage')->name('complaints.status');

    Route::get('/audit', [MacraAuditController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');
    Route::post('/audit/verify', [MacraAuditController::class, 'verify'])->middleware('permission:audit.view')->name('audit.verify');

    Route::get('/users', [MacraUserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::get('/users/create', [MacraUserController::class, 'create'])->middleware('permission:users.manage')->name('users.create');
    Route::post('/users', [MacraUserController::class, 'store'])->middleware('permission:users.manage')->name('users.store');

    Route::get('/settings', [MacraSettingController::class, 'index'])->middleware('permission:settings.manage')->name('settings.index');
    Route::post('/settings', [MacraSettingController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');

    Route::get('/reports', [MacraReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('/reports/export/{format}', [MacraReportController::class, 'export'])->middleware('permission:reports.view')->whereIn('format', ['csv', 'pdf'])->name('reports.export');
    Route::get('/intelligence', [MacraDashboardController::class, 'intelligence'])->middleware('permission:reports.view')->name('intelligence');

    Route::get('/revenue', [MacraRevenueController::class, 'index'])->middleware('permission:fees.view')->name('revenue.index');
    Route::post('/revenue/reconcile', [MacraRevenueController::class, 'reconcileAll'])->middleware('permission:fees.manage')->name('revenue.reconcile_all');
    Route::post('/revenue/fees/{feeAssessment}/payment', [MacraRevenueController::class, 'payment'])->middleware('permission:fees.manage')->name('revenue.payment');
    Route::post('/revenue/fees/{feeAssessment}/waive', [MacraRevenueController::class, 'waive'])->middleware('permission:fees.manage')->name('revenue.waive');
    Route::post('/revenue/exceptions/{exception}/review', [MacraRevenueController::class, 'review'])->middleware('permission:fees.manage')->name('revenue.review');
    Route::get('/revenue/{operator}', [MacraRevenueController::class, 'show'])->middleware('permission:fees.view')->name('revenue.show');
    Route::post('/revenue/{operator}/assess', [MacraRevenueController::class, 'assess'])->middleware('permission:fees.manage')->name('revenue.assess');
    Route::post('/revenue/{operator}/declaration', [MacraRevenueController::class, 'declaration'])->middleware('permission:fees.manage')->name('revenue.declaration');
    Route::post('/revenue/{operator}/reconcile', [MacraRevenueController::class, 'reconcile'])->middleware('permission:fees.manage')->name('revenue.reconcile');
});
