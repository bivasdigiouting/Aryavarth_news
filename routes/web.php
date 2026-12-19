<?php

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\Auth\ForgotPasswordController as AdminForgotPasswordController;
use App\Http\Controllers\Admin\Auth\LoginController as AdminLoginController;
use App\Http\Controllers\Admin\Auth\ResetPasswordController as AdminResetPasswordController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EpaperController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\ReaderController;
use App\Http\Controllers\Admin\SearchConsoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\ArticleCommentController;
use App\Http\Controllers\ArticleRatingController;
use App\Http\Controllers\ArticleReadTimeController;
use App\Http\Controllers\ArticleShareController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\EpaperPublicController;
use App\Http\Controllers\NewsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [NewsController::class, 'index'])->name('home');
Route::get('/ads.txt', function () {
    $siteSettings = \App\Support\SiteSettings::forPublicSite();
    $enabled = (bool) ($siteSettings['adsense_enabled'] ?? false);
    $clientId = $siteSettings['adsense_client_id'] ?? null;

    abort_unless($enabled && is_string($clientId) && $clientId !== '', 404);

    $publisherId = preg_replace('/\Aca-/', '', $clientId);

    return response("google.com, {$publisherId}, DIRECT, f08c47fec0942fa0\n", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->name('ads.txt');
Route::get('/category/{category:slug}', [NewsController::class, 'category'])->name('news.category');
Route::get('/news/{article:slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('/news/{article:slug}/share/{platform}', [ArticleShareController::class, 'redirect'])
    ->middleware('throttle:60,1')
    ->name('news.share');
Route::post('/news/{article:slug}/read-time', [ArticleReadTimeController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('news.read-time');
Route::post('/news/{article:slug}/rating', [ArticleRatingController::class, 'store'])
    ->middleware('throttle:article-ratings')
    ->name('news.rating.store');
Route::post('/news/{article:slug}/comments', [ArticleCommentController::class, 'store'])
    ->middleware(['auth:web', 'web.auth', 'throttle:article-comments'])
    ->name('news.comments.store');
Route::get('/epaper', [EpaperPublicController::class, 'index'])->name('epaper.index');
Route::get('/epaper/{edition:slug}', [EpaperPublicController::class, 'show'])->name('epaper.show');
Route::get('/epaper/{edition:slug}/pdf', [EpaperPublicController::class, 'preview'])->name('epaper.pdf');

Route::middleware('guest:web')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'show'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware(['auth:web', 'web.auth'])->group(function (): void {
    Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('/login', [AdminLoginController::class, 'show'])->name('login');
        Route::post('/login', [AdminLoginController::class, 'login'])->middleware('throttle:login')->name('login.store');
        Route::get('/forgot-password', [AdminForgotPasswordController::class, 'show'])->name('password.request');
        Route::post('/forgot-password', [AdminForgotPasswordController::class, 'sendResetLink'])
            ->middleware('throttle:6,1')
            ->name('password.email');
        Route::get('/reset-password/{token}', [AdminResetPasswordController::class, 'show'])->name('password.reset');
        Route::post('/reset-password', [AdminResetPasswordController::class, 'reset'])
            ->middleware('throttle:6,1')
            ->name('password.update');
    });

    Route::middleware('admin.auth')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/readers', [ReaderController::class, 'index'])->name('readers.index');
        Route::get('/search-console/connect', [SearchConsoleController::class, 'connect'])->name('search-console.connect');
        Route::get('/search-console/callback', [SearchConsoleController::class, 'callback'])->name('search-console.callback');
        Route::get('/epaper', [EpaperController::class, 'index'])->name('epaper.index');
        Route::post('/epaper', [EpaperController::class, 'store'])->name('epaper.store');
        Route::post('/epaper/{edition}/publish', [EpaperController::class, 'publish'])
            ->name('epaper.publish');
        Route::get('/epaper/files/{file}/download', [EpaperController::class, 'download'])
            ->name('epaper.files.download');
        Route::post('/articles/ai-draft', [ArticleController::class, 'aiDraft'])->name('articles.ai-draft');
        Route::resource('articles', ArticleController::class)->except(['show', 'destroy']);
        Route::resource('categories', CategoryController::class)->except(['show', 'destroy']);
        Route::resource('tags', TagController::class)->except(['show', 'destroy']);
        Route::post('/articles/{article}/publish', [ArticleController::class, 'publish'])->name('articles.publish');
        Route::get('/media', [MediaController::class, 'index'])->name('media.index');
        Route::post('/media', [MediaController::class, 'store'])->name('media.store');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/logout', [AdminLoginController::class, 'logout'])->name('logout');
    });
});
