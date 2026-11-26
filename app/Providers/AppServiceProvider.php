<?php

namespace App\Providers;

use App\Models\Document;
use App\Models\DefectReport;
use App\Models\FuelDocument;
use App\Models\FuelWithdrawalSlip;
use App\Models\Maintenance;
use App\Observers\SidebarCountsCacheObserver;
use App\Policies\DocumentPolicy;
use App\Policies\FuelDocumentPolicy;
use App\Policies\FuelWithdrawalSlipPolicy;
use App\Services\SidebarCounts;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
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
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(FuelDocument::class, FuelDocumentPolicy::class);
        Gate::policy(FuelWithdrawalSlip::class, FuelWithdrawalSlipPolicy::class);

        DefectReport::observe(SidebarCountsCacheObserver::class);
        FuelWithdrawalSlip::observe(SidebarCountsCacheObserver::class);
        Maintenance::observe(SidebarCountsCacheObserver::class);

        View::composer('layouts.app', function ($view): void {
            $counts = ['maintenance' => 0, 'unpaid_maintenance' => 0, 'withdrawal_slips' => 0, 'uncategorized_assets' => 0];

            if (auth()->check()) {
                $sidebarCounts = app(SidebarCounts::class);
                $counts = $sidebarCounts->forUser(auth()->user());
                $counts['uncategorized_assets'] = $sidebarCounts->uncategorizedFuelAssetsCount(auth()->user());
            }

            $view->with('sidebarCounts', $counts);
        });

        Mail::extend('mailjet', function (array $config = []) {
            $factory = new MailjetTransportFactory;

            return $factory->create(new Dsn(
                'mailjet+api',
                'default',
                config('services.mailjet.key'),
                config('services.mailjet.secret')
            ));
        });
    }
}
