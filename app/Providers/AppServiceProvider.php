<?php

namespace App\Providers;

use App\Modules\Access\Livewire\Login;
use App\Modules\Access\Livewire\Register;
use App\Modules\Quotes\Livewire\AddRevision;
use App\Modules\Quotes\Livewire\CreateQuote;
use App\Modules\Quotes\Livewire\QuoteDetail;
use App\Modules\Quotes\Livewire\QuoteList;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Quotes\Policies\QuotePolicy;
use App\Modules\Scorecard\Livewire\ScorecardPage;
use App\Modules\Tenancy\Auth\TenantlessUserProvider;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Password::defaults(fn (): Password => Password::min(12));

        Auth::provider('tenantless', function (Application $app, array $config): TenantlessUserProvider {
            return new TenantlessUserProvider($app->make(Hasher::class), $config['model']);
        });

        Livewire::component('access.register', Register::class);
        Livewire::component('access.login', Login::class);
        Livewire::component('scorecard.page', ScorecardPage::class);
        Livewire::component('quotes.list', QuoteList::class);
        Livewire::component('quotes.create', CreateQuote::class);
        Livewire::component('quotes.detail', QuoteDetail::class);
        Livewire::component('quotes.add-revision', AddRevision::class);

        Gate::policy(Quote::class, QuotePolicy::class);
    }
}
