<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PdcaReport;
use App\Models\PTK;
use App\Models\User;

class PdcaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('pdca.view');
    }

    public function view(User $user, PdcaReport $pdca): bool
    {
        if (! $user->can('pdca.view')) {
            return false;
        }

        if ($user->hasAnyRole(['director', 'auditor', 'kabag_qc'])) {
            return true;
        }

        return $pdca->ptk !== null && PTK::visibleTo($user)->whereKey($pdca->ptk_id)->exists();
    }

    public function createForPtk(User $user, PTK $ptk): bool
    {
        if (! $user->can('pdca.create')) {
            return false;
        }

        if ($ptk->status !== PTK::STATUS_COMPLETED) {
            return false;
        }

        return PTK::visibleTo($user)->whereKey($ptk->id)->exists();
    }

    public function update(User $user, PdcaReport $pdca): bool
    {
        if (! $user->can('pdca.update') || $pdca->isLocked()) {
            return false;
        }

        if (! $pdca->ptk || $pdca->ptk->status !== PTK::STATUS_COMPLETED) {
            return false;
        }

        return PTK::visibleTo($user)->whereKey($pdca->ptk_id)->exists();
    }

    public function submit(User $user, PdcaReport $pdca): bool
    {
        if (! $user->can('pdca.submit') || $pdca->status !== PdcaReport::STATUS_DRAFT) {
            return false;
        }

        if (! $pdca->ptk || $pdca->ptk->status !== PTK::STATUS_COMPLETED) {
            return false;
        }

        return PTK::visibleTo($user)->whereKey($pdca->ptk_id)->exists();
    }

    public function approve(User $user, PdcaReport $pdca): bool
    {
        if (! $user->can('pdca.approve')) {
            return false;
        }

        if ($user->hasRole('kabag_qc')) {
            return $pdca->status === PdcaReport::STATUS_SUBMITTED && is_null($pdca->approved_stage1_at);
        }

        if ($user->hasRole('director')) {
            return $pdca->status === PdcaReport::STATUS_WAITING_DIRECTOR && is_null($pdca->approved_stage2_at);
        }

        return false;
    }

    public function reject(User $user, PdcaReport $pdca): bool
    {
        if (! $user->can('pdca.reject')) {
            return false;
        }

        if ($user->hasRole('kabag_qc')) {
            return $pdca->status === PdcaReport::STATUS_SUBMITTED;
        }

        if ($user->hasRole('director')) {
            return $pdca->status === PdcaReport::STATUS_WAITING_DIRECTOR;
        }

        return false;
    }
}
