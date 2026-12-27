<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PdcaReport extends Model implements AuditableContract
{
    use Auditable, SoftDeletes;

    protected $table = 'pdca_reports';

    public const STATUS_DRAFT = 'Draft';

    public const STATUS_SUBMITTED = 'Submitted';

    public const STATUS_WAITING_DIRECTOR = 'Waiting Director';

    public const STATUS_COMPLETED = 'Completed';

    public const LOCKED_STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_WAITING_DIRECTOR,
        self::STATUS_COMPLETED,
    ];

    protected $fillable = [
        'ptk_id',
        'created_by',
        'last_occurrence_date',
        'occurrence_notes',
        'is_recurring',
        'recurrence_date',
        'change_type',
        'previous_condition',
        'new_condition',
        'is_standardized',
        'sop_name',
        'sop_number',
        'sop_revision',
        'sop_section',
        'sop_section_title',
        'sop_link',
        'sop_change_notes',
        'sop_available_on_site',
        'operator_aware',
        'process_matches_sop',
        'parameter_matches_standard',
        'verification_date',
        'verification_area',
        'qa_findings',
        'follow_up_recommendation',
        'status',
        'submitted_at',
        'approved_stage1_by',
        'approved_stage1_at',
        'approved_stage2_by',
        'approved_stage2_at',
        'last_reject_stage',
        'last_reject_reason',
        'last_reject_by',
        'last_reject_at',
    ];

    protected $casts = [
        'last_occurrence_date' => 'date',
        'is_recurring' => 'boolean',
        'recurrence_date' => 'date',
        'is_standardized' => 'boolean',
        'sop_available_on_site' => 'boolean',
        'operator_aware' => 'boolean',
        'process_matches_sop' => 'boolean',
        'parameter_matches_standard' => 'boolean',
        'verification_date' => 'date',
        'submitted_at' => 'datetime',
        'approved_stage1_at' => 'datetime',
        'approved_stage2_at' => 'datetime',
        'last_reject_at' => 'datetime',
    ];

    protected array $auditInclude = [
        'ptk_id',
        'created_by',
        'last_occurrence_date',
        'occurrence_notes',
        'is_recurring',
        'recurrence_date',
        'change_type',
        'previous_condition',
        'new_condition',
        'is_standardized',
        'sop_name',
        'sop_number',
        'sop_revision',
        'sop_section',
        'sop_section_title',
        'sop_link',
        'sop_change_notes',
        'sop_available_on_site',
        'operator_aware',
        'process_matches_sop',
        'parameter_matches_standard',
        'verification_date',
        'verification_area',
        'qa_findings',
        'follow_up_recommendation',
        'status',
        'submitted_at',
        'approved_stage1_by',
        'approved_stage1_at',
        'approved_stage2_by',
        'approved_stage2_at',
        'last_reject_stage',
        'last_reject_reason',
        'last_reject_by',
        'last_reject_at',
    ];

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->hasAnyRole(['director', 'auditor', 'kabag_qc'])) {
            return $q;
        }

        if ($user->hasRole('qa_staff')) {
            return $q->whereHas('ptk', fn (Builder $ptkQuery) => $ptkQuery->visibleTo($user));
        }

        return $q->whereRaw('0 = 1');
    }

    public function isLocked(): bool
    {
        return in_array($this->status, self::LOCKED_STATUSES, true);
    }

    public function ptk(): BelongsTo
    {
        return $this->belongsTo(PTK::class, 'ptk_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approverStage1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_stage1_by');
    }

    public function approverStage2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_stage2_by');
    }

    public function lastRejectBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_reject_by');
    }

    public function approvalLogs(): HasMany
    {
        return $this->hasMany(PdcaApprovalLog::class, 'pdca_report_id')->orderBy('action_at')->orderBy('id');
    }
}
