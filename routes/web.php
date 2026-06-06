<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Customer;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'))->name('welcome');

// Install wizard (self-disables once storage/app/installed.lock exists).
Route::prefix('install')->name('install.')->group(function () {
    Route::get('/', [\App\Http\Controllers\InstallController::class, 'requirements'])->name('requirements');
    Route::get('/database', [\App\Http\Controllers\InstallController::class, 'databaseForm'])->name('database.form');
    Route::post('/database', [\App\Http\Controllers\InstallController::class, 'database'])->name('database');
    Route::get('/admin', [\App\Http\Controllers\InstallController::class, 'adminForm'])->name('admin.form');
    Route::post('/admin', [\App\Http\Controllers\InstallController::class, 'admin'])->name('admin');
});

// laravel/ui auth scaffolding (login/register/password reset, remember-me).
Auth::routes();

Route::get('/home', [HomeController::class, 'index'])->name('home');

// Social login (Google / Facebook / GitHub / Twitter) — only active when configured.
Route::get('/auth/{provider}/redirect', [\App\Http\Controllers\Auth\SocialLoginController::class, 'redirect'])->name('social.redirect');
Route::get('/auth/{provider}/callback', [\App\Http\Controllers\Auth\SocialLoginController::class, 'callback'])->name('social.callback');

// Language switcher
Route::get('/locale/{code}', [\App\Http\Controllers\LocaleController::class, 'switch'])->name('locale.switch');

// Public subscribe / unsubscribe pages (embeddable; no auth)
Route::get('/s/{token}', [\App\Http\Controllers\PublicSubscriptionController::class, 'showSubscribe'])->name('public.subscribe');
Route::post('/s/{token}', [\App\Http\Controllers\PublicSubscriptionController::class, 'subscribe']);
Route::get('/u/{token}', [\App\Http\Controllers\PublicSubscriptionController::class, 'showUnsubscribe'])->name('public.unsubscribe');
Route::post('/u/{token}', [\App\Http\Controllers\PublicSubscriptionController::class, 'unsubscribe']);

// Stop impersonating (return to admin)
Route::get('/stop-impersonating', [\App\Http\Controllers\Admin\ImpersonationController::class, 'stop'])
    ->middleware('auth')->name('impersonate.stop');

// Signed customer login link (open in incognito to keep the admin session in your main window).
Route::get('/login-as/{user}', [\App\Http\Controllers\Admin\ImpersonationController::class, 'loginAs'])
    ->middleware('signed')->name('admin.loginAs');

// Two-factor authentication (auth required; challenge must stay outside the 2fa guard)
Route::middleware('auth')->group(function () {
    Route::get('/2fa/setup', [TwoFactorController::class, 'setup'])->name('2fa.setup');
    Route::post('/2fa/enable', [TwoFactorController::class, 'enable'])->name('2fa.enable');
    Route::post('/2fa/disable', [TwoFactorController::class, 'disable'])->name('2fa.disable');
    Route::get('/2fa/challenge', [TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('/2fa/challenge', [TwoFactorController::class, 'verifyChallenge'])->name('2fa.verify');
});

/*
|--------------------------------------------------------------------------
| Customer portal
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'customer', 'maintenance', '2fa'])->group(function () {
    Route::get('/dashboard', [Customer\DashboardController::class, 'index'])->name('dashboard');

    // Quick send
    Route::get('/quick-send', [Customer\QuickSendController::class, 'create'])->name('quicksend.create');
    Route::post('/quick-send', [Customer\QuickSendController::class, 'store'])->name('quicksend.store');

    // Contact groups + contacts
    Route::resource('groups', Customer\ContactGroupController::class)->except(['show']);
    Route::get('groups/{group}/contacts', [Customer\ContactController::class, 'index'])->name('contacts.index');
    Route::post('groups/{group}/contacts', [Customer\ContactController::class, 'store'])->name('contacts.store');
    Route::get('groups/{group}/import', [Customer\ContactController::class, 'importForm'])->name('contacts.import.form');
    Route::post('groups/{group}/import', [Customer\ContactController::class, 'import'])->name('contacts.import');
    Route::get('groups/{group}/export', [Customer\ContactController::class, 'export'])->name('contacts.export');
    Route::post('groups/{group}/paste', [Customer\ContactController::class, 'importPaste'])->name('contacts.paste');
    Route::post('groups/{group}/bulk-delete', [Customer\ContactController::class, 'bulkDestroy'])->name('contacts.bulkDestroy');
    Route::delete('contacts/{contact}', [Customer\ContactController::class, 'destroy'])->name('contacts.destroy');

    // Campaigns
    Route::resource('campaigns', Customer\CampaignController::class)->except(['edit', 'update']);
    Route::post('campaigns/{campaign}/pause', [Customer\CampaignController::class, 'pause'])->name('campaigns.pause');
    Route::post('campaigns/{campaign}/resume', [Customer\CampaignController::class, 'resume'])->name('campaigns.resume');
    Route::post('campaigns/{campaign}/resend', [Customer\CampaignController::class, 'resend'])->name('campaigns.resend');

    // History / reports
    Route::get('/history', [Customer\MessageController::class, 'index'])->name('history.index');

    // Sender IDs + templates
    Route::resource('sender-ids', Customer\SenderIdController::class)
        ->only(['index', 'store', 'destroy'])
        ->parameters(['sender-ids' => 'senderId']);
    Route::resource('templates', Customer\TemplateController::class)->except(['show']);

    // AI SMS generation
    Route::post('/ai/generate', [Customer\AiController::class, 'generate'])->name('ai.generate');

    // Referrals & wallet
    Route::get('/referrals', [Customer\ReferralController::class, 'index'])->name('referrals.index');
    Route::post('/referrals/redeem', [Customer\ReferralController::class, 'redeem'])->name('referrals.redeem');

    // Billing
    Route::get('/billing', [Customer\BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing/topup', [Customer\BillingController::class, 'topup'])->name('billing.topup');
    Route::post('/billing/transfer', [Customer\CreditTransferController::class, 'store'])->name('billing.transfer');

    // Buy credits via payment gateways
    Route::get('/buy-credits', [Customer\PaymentController::class, 'create'])->name('payments.create');
    Route::post('/buy-credits', [Customer\PaymentController::class, 'checkout'])->name('payments.checkout');
    Route::get('/payments/{invoice}/return', [Customer\PaymentController::class, 'return'])->name('payments.return');
    Route::get('/payments/{invoice}/cancel', [Customer\PaymentController::class, 'cancel'])->name('payments.cancel');

    // Phone numbers, keywords, automations, announcements
    Route::get('/numbers', [Customer\PhoneNumberController::class, 'index'])->name('numbers.index');
    Route::post('/numbers', [Customer\PhoneNumberController::class, 'store'])->name('numbers.store');
    Route::delete('/numbers/{number}', [Customer\PhoneNumberController::class, 'destroy'])->name('numbers.destroy');

    Route::get('/keywords', [Customer\KeywordController::class, 'index'])->name('keywords.index');
    Route::post('/keywords', [Customer\KeywordController::class, 'store'])->name('keywords.store');
    Route::delete('/keywords/{keyword}', [Customer\KeywordController::class, 'destroy'])->name('keywords.destroy');

    // Drip campaigns
    Route::get('/drips', [Customer\DripCampaignController::class, 'index'])->name('drips.index');
    Route::get('/drips/create', [Customer\DripCampaignController::class, 'create'])->name('drips.create');
    Route::post('/drips', [Customer\DripCampaignController::class, 'store'])->name('drips.store');
    Route::delete('/drips/{drip}', [Customer\DripCampaignController::class, 'destroy'])->name('drips.destroy');

    Route::get('/automations', [Customer\AutomationController::class, 'index'])->name('automations.index');
    Route::post('/automations', [Customer\AutomationController::class, 'store'])->name('automations.store');
    Route::delete('/automations/{automation}', [Customer\AutomationController::class, 'destroy'])->name('automations.destroy');

    Route::get('/announcements', [Customer\AnnouncementController::class, 'index'])->name('announcements.index');

    // Developer API: tokens + docs
    Route::get('/developers', [Customer\ApiTokenController::class, 'index'])->name('api-tokens.index');
    Route::post('/developers/tokens', [Customer\ApiTokenController::class, 'store'])->name('api-tokens.store');
    Route::delete('/developers/tokens/{tokenId}', [Customer\ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');
    Route::view('/developers/docs', 'customer.api.docs')->name('api-docs');
});

/*
|--------------------------------------------------------------------------
| Admin portal
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'admin', '2fa'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('/users/bulk-delete', [Admin\UserController::class, 'bulkDestroy'])->name('users.bulkDestroy');
    Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/suspend', [Admin\UserController::class, 'suspend'])->name('users.suspend');
    Route::post('/users/{user}/activate', [Admin\UserController::class, 'activate'])->name('users.activate');
    Route::post('/users/{user}/credit', [Admin\UserController::class, 'credit'])->name('users.credit');
    Route::post('/users/{user}/impersonate', [Admin\ImpersonationController::class, 'start'])->name('users.impersonate');
    Route::post('/users/{user}/login-link', [Admin\ImpersonationController::class, 'generateLink'])->name('users.loginLink');

    // Editable email templates
    Route::get('/email-templates', [Admin\EmailTemplateController::class, 'index'])->name('email-templates.index');
    Route::get('/email-templates/{emailTemplate}/edit', [Admin\EmailTemplateController::class, 'edit'])->name('email-templates.edit');
    Route::put('/email-templates/{emailTemplate}', [Admin\EmailTemplateController::class, 'update'])->name('email-templates.update');

    // Sender ID approvals (2-stage: admin -> provider/Broadnet)
    Route::get('/sender-ids', [Admin\SenderIdController::class, 'index'])->name('sender-ids.index');
    Route::post('/sender-ids/{senderId}/approve', [Admin\SenderIdController::class, 'approve'])->name('sender-ids.approve');
    Route::post('/sender-ids/{senderId}/reject', [Admin\SenderIdController::class, 'reject'])->name('sender-ids.reject');
    Route::post('/sender-ids/{senderId}/verify', [Admin\SenderIdController::class, 'verify'])->name('sender-ids.verify');
    Route::post('/sender-ids/{senderId}/provider-approved', [Admin\SenderIdController::class, 'providerApproved'])->name('sender-ids.providerApproved');
    Route::post('/sender-ids/{senderId}/provider-rejected', [Admin\SenderIdController::class, 'providerRejected'])->name('sender-ids.providerRejected');
    Route::post('/sender-ids/{senderId}/block', [Admin\SenderIdController::class, 'block'])->name('sender-ids.block');
    Route::delete('/sender-ids/{senderId}', [Admin\SenderIdController::class, 'destroy'])->name('sender-ids.destroy');

    Route::resource('gateways', Admin\GatewayController::class)->except(['show']);
    Route::resource('plans', Admin\PlanController::class)->except(['show']);

    Route::get('/blacklist', [Admin\BlacklistController::class, 'index'])->name('blacklist.index');
    Route::post('/blacklist', [Admin\BlacklistController::class, 'store'])->name('blacklist.store');
    Route::delete('/blacklist/{blacklist}', [Admin\BlacklistController::class, 'destroy'])->name('blacklist.destroy');

    Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');

    // Scheduler health
    Route::get('/scheduler', [Admin\SchedulerHealthController::class, 'index'])->name('scheduler.index');

    // Languages / translations
    Route::get('/languages', [Admin\LanguageController::class, 'index'])->name('languages.index');
    Route::post('/languages', [Admin\LanguageController::class, 'store'])->name('languages.store');
    Route::delete('/languages/{language}', [Admin\LanguageController::class, 'destroy'])->name('languages.destroy');
    Route::post('/languages/{language}/translations', [Admin\LanguageController::class, 'importTranslations'])->name('languages.translations');

    // Announcements
    Route::get('/announcements', [Admin\AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/announcements', [Admin\AnnouncementController::class, 'store'])->name('announcements.store');
    Route::delete('/announcements/{announcement}', [Admin\AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    // Payment gateways + offline invoice confirmation
    Route::get('/payments', [Admin\PaymentGatewayController::class, 'index'])->name('payments.index');
    Route::post('/payments', [Admin\PaymentGatewayController::class, 'store'])->name('payments.store');
    Route::put('/payments/{paymentGateway}', [Admin\PaymentGatewayController::class, 'update'])->name('payments.update');
    Route::delete('/payments/{paymentGateway}', [Admin\PaymentGatewayController::class, 'destroy'])->name('payments.destroy');
    Route::post('/invoices/{invoice}/mark-paid', [Admin\PaymentGatewayController::class, 'markPaid'])->name('invoices.markPaid');
});

/*
|--------------------------------------------------------------------------
| Inbound gateway webhooks (no session auth; verified per-gateway)
|--------------------------------------------------------------------------
*/
Route::match(['get', 'post'], '/webhooks/sms/{gateway}', [Customer\WebhookController::class, 'handle'])
    ->name('webhooks.sms')->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
