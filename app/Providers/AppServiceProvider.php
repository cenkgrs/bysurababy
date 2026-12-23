<?php

namespace App\Providers;

use App\Services\Cart;
use App\Support\Installer;
use App\Support\Settings;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->scoped(Cart::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        if (Installer::installed() && ! $this->app->runningUnitTests()) {
            $this->configureMail();
        }
    }

    /** E-posta ayarları .env yerine panelden gelir. */
    private function configureMail(): void
    {
        $this->app->booted(function () {
            rescue(function () {
                config(['mail.from' => ['address' => setting('smtp_from') ?: setting('smtp_username') ?: 'noreply@localhost', 'name' => setting('store_name')]]);

                if ($host = setting('smtp_host')) {
                    config([
                        'mail.default' => 'smtp',
                        'mail.mailers.smtp' => [
                            'transport' => 'smtp',
                            'scheme' => (int) setting('smtp_port') === 465 ? 'smtps' : null,
                            'host' => $host,
                            'port' => (int) setting('smtp_port'),
                            'username' => setting('smtp_username'),
                            'password' => setting('smtp_password'),
                            'timeout' => 15,
                        ],
                    ]);
                }
            }, report: false);
        });
    }
}
