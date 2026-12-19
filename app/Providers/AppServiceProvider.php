<?php

namespace App\Providers;

use App\Support\SiteSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DevCommands::artisan('schedule:work', 'scheduler')->purple();

        View::composer(
            ['welcome', 'news.show', 'news.category', 'epaper.index', 'epaper.show'],
            static function (ViewInstance $view): void {
                $view->with('siteSettings', SiteSettings::forPublicSite());
            },
        );

        RateLimiter::for('login', function (Request $request): Limit {
            $email = $request->input('email');
            $email = is_string($email) ? Str::transliterate(Str::lower($email)) : '';
            $area = $request->routeIs('admin.*') ? 'admin' : 'web';

            return Limit::perMinute(5)->by($area.'|'.$request->ip().'|'.$email);
        });

        RateLimiter::for('article-ratings', static function (Request $request): Limit {
            return Limit::perMinute(30)->by('article-rating|'.$request->session()->getId());
        });

        RateLimiter::for('article-comments', static function (Request $request): Limit {
            $readerId = $request->user('web')?->getAuthIdentifier();
            $key = $readerId === null ? 'ip:'.$request->ip() : 'reader:'.$readerId;

            return Limit::perMinute(5)->by('article-comment|'.$key);
        });
    }
}
