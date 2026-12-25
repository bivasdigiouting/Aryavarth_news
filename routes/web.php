<?php

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\Auth\ForgotPasswordController as AdminForgotPasswordController;
use App\Http\Controllers\Admin\Auth\LoginController as AdminLoginController;
use App\Http\Controllers\Admin\Auth\ResetPasswordController as AdminResetPasswordController;
use App\Http\Controllers\Admin\CartoonController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EpaperController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PollController;
use App\Http\Controllers\Admin\ReaderController;
use App\Http\Controllers\Admin\SearchConsoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StoryController;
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
use App\Http\Controllers\PollVoteController;
use App\Http\Controllers\StoryPublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', [NewsController::class, 'index'])->name('home');
Route::get('/api/market-ticker', function () {
    return \Illuminate\Support\Facades\Cache::remember('market_ticker_v1', 60, function () {
        $fetchQuote = function (string $symbol, float $fallbackPrice, float $fallbackPct): array {
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(4)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                    ->get("https://query1.finance.yahoo.com/v8/finance/chart/{$symbol}", [
                        'interval' => '1d',
                        'range' => '1d',
                    ]);

                if ($response->successful()) {
                    $meta = data_get($response->json(), 'chart.result.0.meta', []);
                    $price = (float) ($meta['regularMarketPrice'] ?? 0);
                    $prev = (float) ($meta['chartPreviousClose'] ?? $meta['previousClose'] ?? 0);

                    if ($price > 0 && $prev > 0) {
                        return [
                            'price' => round($price, 2),
                            'changePct' => round((($price - $prev) / $prev) * 100, 2),
                        ];
                    }
                }
            } catch (\Throwable) {
            }

            return ['price' => $fallbackPrice, 'changePct' => $fallbackPct];
        };

        return [
            'sensex' => $fetchQuote('^BSESN', 78472.87, 0.34),
            'nifty' => $fetchQuote('^NSEI', 23727.65, 0.28),
        ];
    });
})->name('api.market-ticker');

Route::get('/api/sports-scores', function () {
    return \Illuminate\Support\Facades\Cache::remember('sports_scores_v1', 60, function () {
        $matches = [];

        $fetchEspn = function (string $url, string $sport) use (&$matches): void {
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(4)->get($url);
                if (! $response->successful()) {
                    return;
                }
                $events = data_get($response->json(), 'events', []);
                foreach (array_slice($events, 0, 3) as $event) {
                    $comp = data_get($event, 'competitions.0', []);
                    $competitors = data_get($comp, 'competitors', []);
                    $t1 = $competitors[0] ?? [];
                    $t2 = $competitors[1] ?? [];
                    $matches[] = [
                        'sport' => $sport,
                        'status' => (string) data_get($event, 'status.type.shortDetail', 'Scheduled'),
                        'live' => (string) data_get($event, 'status.type.state', '') === 'in',
                        'team1' => (string) data_get($t1, 'team.abbreviation', data_get($t1, 'team.shortDisplayName', 'Team 1')),
                        'logo1' => (string) data_get($t1, 'team.logo', ''),
                        'score1' => (string) ($t1['score'] ?? '-'),
                        'team2' => (string) data_get($t2, 'team.abbreviation', data_get($t2, 'team.shortDisplayName', 'Team 2')),
                        'logo2' => (string) data_get($t2, 'team.logo', ''),
                        'score2' => (string) ($t2['score'] ?? '-'),
                    ];
                }
            } catch (\Throwable) {
            }
        };

        $fetchEspn('https://site.api.espn.com/apis/site/v2/sports/cricket/8676/scoreboard', 'CRICKET');
        $fetchEspn('https://site.api.espn.com/apis/site/v2/sports/soccer/eng.1/scoreboard', 'FOOTBALL');

        if ($matches === []) {
            $matches = [
                ['sport' => 'CRICKET', 'status' => 'LIVE', 'live' => true, 'team1' => 'IND', 'score1' => '284/4', 'team2' => 'AUS', 'score2' => '241'],
                ['sport' => 'FOOTBALL', 'status' => 'FT', 'live' => false, 'team1' => 'ARS', 'score1' => '2', 'team2' => 'CHE', 'score2' => '1'],
                ['sport' => 'FOOTBALL', 'status' => 'LIVE 68\'', 'live' => true, 'team1' => 'LIV', 'score1' => '1', 'team2' => 'MCI', 'score2' => '1'],
            ];
        }

        return ['matches' => array_slice($matches, 0, 4)];
    });
})->name('api.sports-scores');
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
Route::get('/polls/{poll}/vote', fn () => redirect('/'));
Route::post('/polls/{poll}/vote', [PollVoteController::class, 'store'])->name('polls.vote');
Route::get('/stories', [StoryPublicController::class, 'index'])->name('stories.index');
Route::get('/stories/{story:slug}', [StoryPublicController::class, 'show'])->name('stories.show');
Route::get('/contact-us', function () {
    $siteSettings = \App\Support\SiteSettings::forPublicSite();

    return view('pages.dynamic', [
        'pageTitle' => 'Contact Us',
        'content' => $siteSettings['contact_us_content'] ?? '',
        'siteSettings' => $siteSettings,
    ]);
})->name('pages.contact');
Route::get('/about-cmd', function () {
    $siteSettings = \App\Support\SiteSettings::forPublicSite();

    return view('pages.dynamic', [
        'pageTitle' => 'About CMD',
        'content' => $siteSettings['about_cmd_content'] ?? '',
        'siteSettings' => $siteSettings,
    ]);
})->name('pages.about-cmd');
Route::get('/our-team', function () {
    $siteSettings = \App\Support\SiteSettings::forPublicSite();

    return view('pages.dynamic', [
        'pageTitle' => 'Our Team',
        'content' => $siteSettings['our_team_content'] ?? '',
        'siteSettings' => $siteSettings,
    ]);
})->name('pages.our-team');
Route::get('/privacy-policy', function () {
    return view('pages.privacy-policy', [
        'siteSettings' => \App\Support\SiteSettings::forPublicSite(),
    ]);
})->name('pages.privacy');
Route::get('/cartoon', function () {
    return view('pages.cartoon', [
        'siteSettings' => \App\Support\SiteSettings::forPublicSite(),
        'cartoon' => \App\Models\Cartoon::query()->where('is_active', true)->latest('posted_at')->first(),
    ]);
})->name('pages.cartoon');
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
        Route::get('/cartoons', [CartoonController::class, 'index'])->name('cartoons.index');
        Route::post('/cartoons', [CartoonController::class, 'store'])->name('cartoons.store');
        Route::post('/cartoons/{cartoon}/repost', [CartoonController::class, 'repost'])->name('cartoons.repost');
        Route::delete('/cartoons/{cartoon}', [CartoonController::class, 'destroy'])->name('cartoons.destroy');
        Route::get('/polls', [PollController::class, 'index'])->name('polls.index');
        Route::post('/polls', [PollController::class, 'store'])->name('polls.store');
        Route::post('/polls/{poll}/toggle', [PollController::class, 'toggle'])->name('polls.toggle');
        Route::delete('/polls/{poll}', [PollController::class, 'destroy'])->name('polls.destroy');
        Route::get('/stories', [StoryController::class, 'index'])->name('stories.index');
        Route::post('/stories', [StoryController::class, 'store'])->name('stories.store');
        Route::delete('/stories/{story}', [StoryController::class, 'destroy'])->name('stories.destroy');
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
