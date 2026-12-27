<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PdcaApprovalLog;
use App\Models\PdcaReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PdcaApprovalController extends Controller
{
    public function queue(Request $request): View
    {
        $user = $request->user();

        $base = PdcaReport::with(['ptk.department:id,name', 'ptk.category:id,name', 'creator:id,name'])
            ->visibleTo($user);

        if ($user->hasRole('director')) {
            $items = (clone $base)
                ->where('status', PdcaReport::STATUS_WAITING_DIRECTOR)
                ->whereNull('approved_stage2_at')
                ->latest('updated_at')
                ->get();
            $stage = 'director';
        } else {
            $items = (clone $base)
                ->where('status', PdcaReport::STATUS_SUBMITTED)
                ->whereNull('approved_stage1_at')
                ->latest('updated_at')
                ->get();
            $stage = 'kabag_qc';
        }

        return view('pdca.queue', compact('items', 'stage'));
    }

    public function approve(PdcaReport $pdca): RedirectResponse
    {
        $u = auth()->user();
        $this->authorize('approve', $pdca);

        $message = DB::transaction(function () use ($pdca, $u) {
            $locked = PdcaReport::whereKey($pdca->id)->lockForUpdate()->firstOrFail();

            if ($u->hasRole('kabag_qc')) {
                abort_unless(
                    $locked->status === PdcaReport::STATUS_SUBMITTED && is_null($locked->approved_stage1_at),
                    403,
                    'Laporan PDCA tidak dalam antrian Stage 1.'
                );

                $now = now();
                $locked->update([
                    'approved_stage1_by' => $u->id,
                    'approved_stage1_at' => $now,
                    'status' => PdcaReport::STATUS_WAITING_DIRECTOR,
                ]);

                PdcaApprovalLog::create([
                    'pdca_report_id' => $locked->id,
                    'stage' => 'stage1',
                    'action' => 'approved',
                    'actor_id' => $u->id,
                    'action_at' => $now,
                ]);

                return 'Laporan PDCA disetujui Kabag QC. Menunggu persetujuan Direktur.';
            }

            if ($u->hasRole('director')) {
                abort_unless(
                    $locked->status === PdcaReport::STATUS_WAITING_DIRECTOR && is_null($locked->approved_stage2_at),
                    403,
                    'Laporan PDCA tidak dalam antrian Direktur.'
                );

                $now = now();
                $locked->update([
                    'approved_stage2_by' => $u->id,
                    'approved_stage2_at' => $now,
                    'status' => PdcaReport::STATUS_COMPLETED,
                ]);

                PdcaApprovalLog::create([
                    'pdca_report_id' => $locked->id,
                    'stage' => 'stage2',
                    'action' => 'approved',
                    'actor_id' => $u->id,
                    'action_at' => $now,
                ]);

                return 'Laporan PDCA disetujui Direktur. Status: Completed.';
            }

            abort(403, 'User tidak berwenang approve PDCA.');
        });

        return redirect()->route('pdca.queue')->with('ok', $message);
    }

    public function reject(Request $request, PdcaReport $pdca): RedirectResponse
    {
        $u = auth()->user();
        $this->authorize('reject', $pdca);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $message = DB::transaction(function () use ($pdca, $u, $data) {
            $locked = PdcaReport::whereKey($pdca->id)->lockForUpdate()->firstOrFail();

            if ($u->hasRole('kabag_qc')) {
                abort_unless(
                    $locked->status === PdcaReport::STATUS_SUBMITTED,
                    403,
                    'Laporan PDCA tidak dapat direject pada tahap ini.'
                );
                $stage = 'stage1';
                $msg = 'Laporan PDCA ditolak Kabag QC dan dikembalikan ke Draft untuk revisi QA.';
            } elseif ($u->hasRole('director')) {
                abort_unless(
                    $locked->status === PdcaReport::STATUS_WAITING_DIRECTOR,
                    403,
                    'Laporan PDCA tidak dalam antrian Direktur.'
                );
                $stage = 'stage2';
                $msg = 'Laporan PDCA ditolak Direktur dan dikembalikan ke Draft untuk revisi QA.';
            } else {
                abort(403, 'User tidak berwenang reject PDCA.');
            }

            $now = now();
            $locked->update([
                'last_reject_stage' => $stage,
                'last_reject_reason' => $data['reason'],
                'last_reject_by' => $u->id,
                'last_reject_at' => $now,
                'approved_stage1_by' => null,
                'approved_stage1_at' => null,
                'approved_stage2_by' => null,
                'approved_stage2_at' => null,
                'status' => PdcaReport::STATUS_DRAFT,
            ]);

            PdcaApprovalLog::create([
                'pdca_report_id' => $locked->id,
                'stage' => $stage,
                'action' => 'rejected',
                'actor_id' => $u->id,
                'action_at' => $now,
                'reason' => $data['reason'],
            ]);

            return $msg;
        });

        return redirect()->route('pdca.queue')->with('ok', $message);
    }
}
