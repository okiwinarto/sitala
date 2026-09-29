<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use App\Models\Agreement;
use App\Models\AgreementDocument;
use App\Policies\AgreementPolicy;
use App\Policies\AgreementDocumentPolicy;
use Illuminate\Support\Facades\Gate;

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
        Gate::policy(Agreement::class, AgreementPolicy::class);
        Gate::policy(AgreementDocument::class, AgreementDocumentPolicy::class);

        \Carbon\Carbon::setLocale('id');
        date_default_timezone_set(config('app.timezone', 'Asia/Jakarta'));

        if (request()->server('HTTP_X_FORWARDED_PROTO') === 'https' || request()->header('x-forwarded-proto') === 'https') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
