<?php

namespace App\Providers;

use App\Models\PdcaReport;
use App\Models\PTK;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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

        View::composer('components.layouts.app', function ($view) {
            $approvalQueueCount = 0;
            $pdcaPendingCount = 0;
            $pdcaApprovalQueueCount = 0;

            try {
                $user = auth()->user();

                if ($user
                    && $user->can('menu.queue')
                    && $user->can('ptk.approve')
                ) {
                    $base = PTK::visibleTo($user);

                    if ($user->hasRole('director')) {
                        $approvalQueueCount = (clone $base)
                            ->where('status', PTK::STATUS_WAITING_DIRECTOR)
                            ->whereNull('approved_stage2_at')
                            ->count();
                    } elseif ($user->hasAnyRole(['kabag_qc', 'manager_hr'])) {
                        $approvalQueueCount = (clone $base)
                            ->where('status', PTK::STATUS_SUBMITTED)
                            ->whereNull('approved_stage1_at')
                            ->count();
                    }
                }

                if ($user && $user->can('menu.pdca')) {
                    $pdcaPendingCount = PTK::visibleTo($user)
                        ->where('status', PTK::STATUS_COMPLETED)
                        ->whereDoesntHave('pdca', function ($q) {
                            $q->whereIn('status', [
                                PdcaReport::STATUS_SUBMITTED,
                                PdcaReport::STATUS_WAITING_DIRECTOR,
                                PdcaReport::STATUS_COMPLETED,
                            ]);
                        })
                        ->count();
                }

                if ($user
                    && $user->can('menu.pdca_queue')
                    && $user->can('pdca.approve')
                ) {
                    $pdcaBase = PdcaReport::visibleTo($user);

                    if ($user->hasRole('director')) {
                        $pdcaApprovalQueueCount = (clone $pdcaBase)
                            ->where('status', PdcaReport::STATUS_WAITING_DIRECTOR)
                            ->whereNull('approved_stage2_at')
                            ->count();
                    } elseif ($user->hasRole('kabag_qc')) {
                        $pdcaApprovalQueueCount = (clone $pdcaBase)
                            ->where('status', PdcaReport::STATUS_SUBMITTED)
                            ->whereNull('approved_stage1_at')
                            ->count();
                    }
                }
            } catch (\Throwable $e) {
                $approvalQueueCount = 0;
                $pdcaPendingCount = 0;
                $pdcaApprovalQueueCount = 0;
            }

            $view->with([
                'approvalQueueCount' => $approvalQueueCount,
                'pdcaPendingCount' => $pdcaPendingCount,
                'pdcaApprovalQueueCount' => $pdcaApprovalQueueCount,
            ]);
        });
    }
}
