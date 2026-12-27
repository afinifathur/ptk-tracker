<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PdcaApprovalLog extends Model
{
    protected $table = 'pdca_approval_logs';

    protected $fillable = [
        'pdca_report_id',
        'stage',
        'action',
        'actor_id',
        'action_at',
        'reason',
    ];

    protected $casts = [
        'action_at' => 'datetime',
    ];

    public function pdcaReport(): BelongsTo
    {
        return $this->belongsTo(PdcaReport::class, 'pdca_report_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
