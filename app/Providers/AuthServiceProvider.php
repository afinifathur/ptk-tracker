<?php
declare(strict_types=1);

namespace App\Providers;

use App\Models\PdcaReport;
use App\Models\PTK;
use App\Policies\PdcaPolicy;
use App\Policies\PTKPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        PTK::class => PTKPolicy::class, // pastikan policy terdaftar
        PdcaReport::class => PdcaPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
