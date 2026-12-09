<?php

use App\Http\Controllers\AdminLandownerPermissionController;
use App\Http\Controllers\FoundingSupporterAdminController;
use App\Http\Controllers\LandownerIntroductionController;
use App\Http\Controllers\LandownerPermissionController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PermissionAgreementController;
use App\Http\Controllers\PrivateProfileImageController;
use App\Http\Controllers\PropertyReviewInvitationController;
use App\Models\FoundingSupporter;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Pages
|--------------------------------------------------------------------------
*/

Route::post('/language/{locale}', LanguageController::class)
    ->name('language.switch');

Route::get('/', function () {
    return view('pages.home', [
        'memberCount' => User::query()
            ->where('membership_status', 'active')
            ->count(),
    ]);
})->name('home');

// Supporter management is restricted to administrators, not moderators.
Route::middleware(['auth', 'verified'])->prefix('admin/founding-supporters')->name('admin.founding-supporters.')->group(function () {
    Route::get('/', [FoundingSupporterAdminController::class, 'index'])->name('index');
    Route::post('/', [FoundingSupporterAdminController::class, 'store'])->name('store');
    Route::put('/{supporter}', [FoundingSupporterAdminController::class, 'update'])->name('update');
    Route::delete('/{supporter}', [FoundingSupporterAdminController::class, 'destroy'])->name('destroy');
});

Route::get('/founding-supporters', function () {
    $supporters = FoundingSupporter::query()
        ->where('is_public', true)
        ->whereNotNull('recognition_consented_at')
        ->orderBy('display_name')
        ->get()
        ->groupBy('tier');

    return view('pages.founding-supporters', compact('supporters'));
})->name('founding-supporters');

Route::view('/about', 'pages.about')
    ->name('about');

Route::view('/membership', 'pages.membership')
    ->name('membership');

Route::livewire('/directory', 'pages::directory')
    ->name('directory');

Route::livewire('/statistics', 'pages::statistics')
    ->name('statistics');

Route::view('/resources', 'pages.resources')
    ->name('resources');

Route::view('/faq', 'pages.faq')
    ->name('faq');

Route::view('/member-manual', 'pages.member-manual')
    ->name('member-manual');

Route::view('/code-of-ethics', 'pages.code-of-ethics')
    ->name('code-of-ethics');

Route::view('/best-practices', 'pages.best-practices')
    ->name('best-practices');

Route::view('/contact', 'pages.contact')
    ->name('contact');

Route::view('/privacy-policy', 'pages.privacy-policy')
    ->name('privacy-policy');

Route::view('/terms', 'pages.terms')
    ->name('terms');

Route::view('/cookie-policy', 'pages.cookie-policy')
    ->name('cookie-policy');

Route::view('/accessibility', 'pages.accessibility')
    ->name('accessibility');

Route::get('/sitemap.xml', function () {
    $pages = [
        [
            'url' => route('home'),
            'priority' => '1.0',
        ],
        [
            'url' => route('about'),
            'priority' => '0.8',
        ],
        [
            'url' => route('membership'),
            'priority' => '0.9',
        ],
        [
            'url' => route('directory'),
            'priority' => '0.9',
        ],
        [
            'url' => route('statistics'),
            'priority' => '0.8',
        ],
        [
            'url' => route('faq'),
            'priority' => '0.8',
        ],
        [
            'url' => route('contact'),
            'priority' => '0.6',
        ],

        [
            'url' => route('accessibility'),
            'priority' => '0.3',
        ],

        [
            'url' => route('privacy-policy'),
            'priority' => '0.3',
        ],
        [
            'url' => route('terms'),
            'priority' => '0.3',
        ],

        [
            'url' => route('cookie-policy'),
            'priority' => '0.3',
        ],
    ];

    $profiles = MemberProfile::query()
        ->with('user')
        ->publicDirectory()
        ->get();

    $xml = view('sitemap', [
        'pages' => $pages,
        'profiles' => $profiles,
    ])->render();

    return Response::make($xml, 200, [
        'Content-Type' => 'application/xml',
    ]);
})->name('sitemap');

/*
|--------------------------------------------------------------------------
| Authenticated Member Pages
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->prefix('membership/setup')->name('onboarding.')->group(function (): void {
    Route::get('/{step?}', [OnboardingController::class, 'show'])->name('show');
    Route::post('/{step}', [OnboardingController::class, 'advance'])->name('advance');
});

Route::middleware(['auth', 'verified'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Account
    |--------------------------------------------------------------------------
    */

    Route::get('/account/profiles/{profile}/private-image', PrivateProfileImageController::class)
        ->name('account.profiles.private-image');

    Route::view('/account', 'pages.account')
        ->name('account');

    Route::get('/account/delete', function () {
        abort(403);
    })->name('account.delete');

    Route::livewire('/account/reviews', 'pages::account.reviews')
        ->name('account.reviews');

    /*
    |--------------------------------------------------------------------------
    | Membership
    |--------------------------------------------------------------------------
    */

    Route::livewire('/membership/join', 'membership.join')
        ->name('membership.join');

    /*
    |--------------------------------------------------------------------------
    | Member Profiles
    |--------------------------------------------------------------------------
    */

    Route::livewire('/account/profiles/create', 'member-profiles.create')
        ->name('member-profiles.create');

    Route::livewire('/account/profiles/{profile}/edit', 'member-profiles.edit')
        ->name('account.profiles.edit');

    Route::delete('/account/profiles/{profile}', function () {
        abort(403);
    })->name('account.profiles.destroy');

    /*
    |--------------------------------------------------------------------------
    | Messages
    |--------------------------------------------------------------------------
    */

    Route::livewire(
        '/messages',
        'messages.index'
    )->name('messages.index');

    Route::livewire(
        '/messages/{profile:username}/create',
        'messages.create'
    )->name('messages.create');

    Route::livewire(
        '/messages/{message}',
        'messages.show'
    )->name('messages.show');

    /*
    |--------------------------------------------------------------------------
    | Property Review Invitations
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/account/profiles/{profile}/review-invitations',
        [PropertyReviewInvitationController::class, 'store']
    )->name('account.review-invitations.store');

    Route::post(
        '/account/review-invitations/{invitation}/resend',
        [PropertyReviewInvitationController::class, 'resend']
    )->name('account.review-invitations.resend');

    Route::post(
        '/account/review-invitations/{invitation}/cancel',
        [PropertyReviewInvitationController::class, 'cancel']
    )->name('account.review-invitations.cancel');
});

/*
|--------------------------------------------------------------------------
| Public Member Profiles
|--------------------------------------------------------------------------
*/

Route::get('/directory/{profile:username}/introduction', LandownerIntroductionController::class)
    ->name('member-profiles.introduction');

Route::get('/directory/{profile:username}/offer-permission', [PermissionAgreementController::class, 'offerForm'])->name('owner-offers.form');
Route::post('/directory/{profile:username}/offer-permission', [PermissionAgreementController::class, 'createOffer'])
    ->middleware('throttle:5,60,landowner-offer:')->name('owner-offers.create');

Route::livewire(
    '/directory/{profile:username}/card',
    'member-profiles.card'
)->name('member-profiles.card');

Route::livewire(
    '/directory/{profile:username}',
    'member-profiles.show'
)->name('member-profiles.show');

/*
|--------------------------------------------------------------------------
| Property Review Form
|--------------------------------------------------------------------------
*/

Route::livewire('/review/{token}', 'reviews.show')
    ->name('property-reviews.show');

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
*/

Route::livewire('/admin/reviews', 'admin.reviews.index')
    ->middleware(['auth', 'verified', 'moderator-or-admin'])
    ->name('admin.reviews.index');

Route::livewire('/admin/reviews/{review}', 'admin.reviews.show')
    ->middleware(['auth', 'verified', 'moderator-or-admin'])
    ->name('admin.reviews.show');

/*
|--------------------------------------------------------------------------
| Staff Activity Log
|--------------------------------------------------------------------------
*/

Route::livewire(
    '/admin/activity',
    'admin.activity.index'
)
    ->middleware(['auth', 'verified', 'moderator-or-admin'])
    ->name('admin.activity.index');

/*
|--------------------------------------------------------------------------
| Message Reports
|--------------------------------------------------------------------------
*/

Route::livewire(
    '/admin/message-reports',
    'admin.message-reports.index'
)
    ->middleware(['auth', 'verified', 'moderator-or-admin'])
    ->name('admin.message-reports.index');

Route::livewire(
    '/admin/message-reports/{report}',
    'admin.message-reports.show'
)
    ->middleware(['auth', 'verified', 'moderator-or-admin'])
    ->name('admin.message-reports.show');

/*
|--------------------------------------------------------------------------
| Member Management
|--------------------------------------------------------------------------
*/

Route::livewire(
    '/admin/members',
    'admin.members.index'
)
    ->middleware(['auth', 'verified', 'moderator-or-admin'])
    ->name('admin.members.index');

Route::livewire(
    '/admin/members/{user}',
    'admin.members.show'
)
    ->middleware(['auth', 'verified', 'moderator-or-admin'])
    ->name('admin.members.show');

// Phase 5: permission records are private; token links allow landowner responses.
Route::middleware(['auth', 'verified'])->prefix('account/permissions')->name('account.permissions.')->group(function (): void {
    Route::get('/', [LandownerPermissionController::class, 'index'])->name('index');
    Route::post('/', [LandownerPermissionController::class, 'store'])->name('store');
    Route::get('/new', [PermissionAgreementController::class, 'form'])->name('new');
    Route::post('/new', [PermissionAgreementController::class, 'create'])->middleware('throttle:10,60,agreement-create:')->name('create');
    Route::get('/reusable-flyer/{profile:username}', [PermissionAgreementController::class, 'reusableFlyer'])->name('reusable-flyer');
    Route::get('/{permission}', [LandownerPermissionController::class, 'show'])->name('show');
    Route::get('/{permission}/flyer', [PermissionAgreementController::class, 'flyer'])->name('flyer');
    Route::get('/{permission}/copy', [PermissionAgreementController::class, 'memberCopy'])->name('copy');
    Route::post('/{permission}/renew-qr', [PermissionAgreementController::class, 'renewInPersonCode'])->middleware('throttle:10,1,agreement-renew-qr:')->name('renew-qr');
    Route::post('/{permission}/countersign', [PermissionAgreementController::class, 'countersign'])->name('countersign');
    Route::post('/{permission}/contact', [PermissionAgreementController::class, 'confirmContact'])->name('contact');
    Route::post('/{permission}/revise', [PermissionAgreementController::class, 'revise'])->name('revise');
});
Route::get('/landowner/permission/{token}', [LandownerPermissionController::class, 'respond'])->name('landowner-permissions.respond');
Route::post('/landowner/permission/{token}', [LandownerPermissionController::class, 'decision'])->middleware('throttle:10,1')->name('landowner-permissions.decision');

Route::prefix('/p/{code}')->name('permission-agreements.')->where(['code' => '[A-Za-z0-9]{24}'])->group(function (): void {
    Route::get('/', [PermissionAgreementController::class, 'preview'])->name('preview');
    Route::post('/email', [PermissionAgreementController::class, 'sendCode'])->middleware('throttle:8,15,agreement-email:')->name('email');
    Route::post('/verify', [PermissionAgreementController::class, 'verifyCode'])->middleware('throttle:8,15,agreement-verify:')->name('verify');
    Route::post('/respond', [PermissionAgreementController::class, 'ownerDecision'])->middleware('throttle:10,1')->name('respond');
    Route::get('/copy', [PermissionAgreementController::class, 'ownerCopy'])->name('copy');
});

Route::prefix('/owner-offers/{code}')->name('owner-offers.')->where(['code' => '[A-Za-z0-9]{24}'])->middleware('signed')->group(function (): void {
    Route::get('/', [PermissionAgreementController::class, 'showOffer'])->name('show');
    Route::post('/', [PermissionAgreementController::class, 'respondToOffer'])->middleware('throttle:10,1,owner-offer-respond:')->name('respond');
    Route::get('/copy', [PermissionAgreementController::class, 'offerCopy'])->name('copy');
    Route::post('/email', [PermissionAgreementController::class, 'emailOfferCode'])->middleware('throttle:8,15,owner-offer-email:')->name('email');
    Route::post('/verify', [PermissionAgreementController::class, 'verifyOfferEmail'])->middleware('throttle:8,15,owner-offer-verify:')->name('verify');
});

// Permission oversight is restricted to administrators and never exposes response tokens.
Route::get('/admin/landowner-permissions', [AdminLandownerPermissionController::class, 'index'])
    ->middleware(['auth', 'verified', 'admin'])->name('admin.landowner-permissions.index');
