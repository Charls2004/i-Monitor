<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Bridge\Mailjet\Transport\MailjetTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('helpers.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Mail::extend('mailjet', function (array $config = []) {
            $factory = new MailjetTransportFactory();
            
            return $factory->create(new Dsn(
                'mailjet+api',
                'default',
                config('services.mailjet.key'),
                config('services.mailjet.secret')
            ));
        });
    }
}
