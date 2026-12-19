<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Aryavarth setup

Aryavarth uses PHP 8.3+, MySQL 8, Blade, Tailwind CSS, and Vite. SQLite is used for automated tests. Keep local credentials in `.env`; do not commit that file.

1. Install PHP and Composer dependencies with `composer install`.
2. Copy `.env.example` to `.env`, set the MySQL database credentials, then run `php artisan key:generate`.
3. Install frontend dependencies with `npm install --ignore-scripts`.
4. Install the PHP Imagick extension matching your PHP build and an ImageMagick runtime with WebP, HEIC/HEIF, AVIF, TIFF, and SVG format support. Confirm the extension is enabled for both the CLI and web PHP runtimes.
5. Run `php artisan migrate`, `php artisan db:seed`, `php artisan storage:link`, and `npm run build` to create the schema, system roles (including e-paper access), category hierarchy, public media link, and frontend assets.
6. Create the first administrator from a terminal with `php artisan admin:create-super-admin`. There is no public admin registration page.
7. Configure a real mail transport to deliver verification and password-reset links. The local `log` mailer writes them to the application log.
8. Start the local application with `composer run dev`.

The admin News editor generates slugs from headlines and can upload featured images directly into the media library. The E-paper admin screen accepts private PDF uploads and saves them as drafts. AI drafting is disabled until an AI provider and API key are configured; generated content should remain an editorial draft.

The default session, cache, and queue stores use the database. Redis is optional; switch the corresponding `.env` drivers only after Redis and a supported PHP client are configured.

## CyberPanel / OpenLiteSpeed operations

- Point the site's document root to the Laravel `public` directory, use PHP 8.3 or newer, enable HTTPS, set `APP_ENV=production` and `APP_DEBUG=false`, enable a PHP Imagick extension compatible with the web PHP runtime, and make `storage` and `bootstrap/cache` writable by the PHP worker.
- Confirm ImageMagick has WebP, HEIC/HEIF, AVIF, TIFF, and SVG delegates enabled. Uploads keep the original file on the private local disk and publish only converted WebP variants; configure storage and backups accordingly.
- Add this cron entry for Laravel's scheduler:

  ```cron
  * * * * * cd /path/to/aryavarth && php artisan schedule:run >> /dev/null 2>&1
  ```

- Run a persistent database queue worker under the server's process manager (for example, Supervisor):

  ```sh
  php artisan queue:work database --sleep=3 --tries=3 --timeout=90
  ```

  Restart workers after deployment with `php artisan queue:restart`.
- Before a production release, clear stale caches and rebuild Laravel's caches:

  ```sh
  php artisan optimize:clear
  php artisan optimize
  ```
