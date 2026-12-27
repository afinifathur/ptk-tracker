<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PdcaApprovalLog;
use App\Models\PdcaReport;
use App\Models\PTK;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PdcaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = PTK::with(['department:id,name', 'category:id,name', 'pdca'])
            ->visibleTo($user)
            ->where('status', PTK::STATUS_COMPLETED);

        $filter = $request->query('pdca_filter', 'pending');
        if ($filter === 'pending') {
            $query->whereDoesntHave('pdca', function ($q) {
                $q->whereIn('status', [
                    PdcaReport::STATUS_SUBMITTED,
                    PdcaReport::STATUS_WAITING_DIRECTOR,
                    PdcaReport::STATUS_COMPLETED,
                ]);
            });
        }

        $ptks = $query->orderBy('form_date', 'asc')
            ->orderBy('number', 'asc')
            ->paginate(20)
            ->withQueryString();

        return view('pdca.index', compact('ptks', 'filter'));
    }

    public function form(PTK $ptk): View|RedirectResponse
    {
        $ptk->load(['department:id,name', 'category:id,name', 'subcategory:id,name', 'pic:id,name', 'pdca']);
        $pdca = $ptk->pdca;

        if ($pdca) {
            if ($pdca->isLocked()) {
                return redirect()->route('pdca.show', $ptk);
            }
            $this->authorize('update', $pdca);
        } else {
            $this->authorize('createForPtk', [PdcaReport::class, $ptk]);
            $pdca = new PdcaReport(['ptk_id' => $ptk->id, 'status' => PdcaReport::STATUS_DRAFT]);
        }

        return view('pdca.form', compact('ptk', 'pdca'));
    }

    public function save(Request $request, PTK $ptk): RedirectResponse
    {
        $action = $request->input('action') === 'submit' ? 'submit' : 'draft';
        $ptk->load('pdca');
        $existing = $ptk->pdca;

        if ($existing) {
            $this->authorize('update', $existing);
        } else {
            $this->authorize('createForPtk', [PdcaReport::class, $ptk]);
        }

        $rules = $action === 'submit'
            ? $this->submitRules($request)
            : $this->draftRules();

        $data = $request->validate($rules, [
            'recurrence_date.required_if' => 'Tanggal kejadian berulang wajib diisi jika masalah berulang.',
            'sop_change_notes.required' => 'Keterangan wajib diisi jika standardisasi SOP/WI belum dilakukan.',
        ]);

        // Normalisasi boolean checkboxes/radios
        $data['is_recurring'] = (bool) ($data['is_recurring'] ?? false);
        if (! $data['is_recurring']) {
            $data['recurrence_date'] = null;
        }

        foreach (['is_standardized', 'sop_available_on_site', 'operator_aware', 'process_matches_sop', 'parameter_matches_standard'] as $boolField) {
            if (array_key_exists($boolField, $data) && $data[$boolField] !== null) {
                $data[$boolField] = (bool) $data[$boolField];
            }
        }

        $pdca = DB::transaction(function () use ($ptk, $existing, $data, $action, $request) {
            $report = $existing ?? new PdcaReport([
                'ptk_id' => $ptk->id,
                'created_by' => $request->user()->id,
                'status' => PdcaReport::STATUS_DRAFT,
            ]);

            $report->fill($data);
            $report->save();

            if ($action === 'submit') {
                $this->authorize('submit', $report);
                $isResubmit = $report->last_reject_at !== null || $report->approvalLogs()->exists();
                $now = now();

                $report->update([
                    'status' => PdcaReport::STATUS_SUBMITTED,
                    'submitted_at' => $now,
                    'approved_stage1_by' => null,
                    'approved_stage1_at' => null,
                    'approved_stage2_by' => null,
                    'approved_stage2_at' => null,
                ]);

                PdcaApprovalLog::create([
                    'pdca_report_id' => $report->id,
                    'stage' => 'qa',
                    'action' => $isResubmit ? 'resubmitted' : 'submitted',
                    'actor_id' => $request->user()->id,
                    'action_at' => $now,
                ]);
            }

            return $report;
        });

        if ($action === 'submit') {
            return redirect()->route('pdca.index')->with('ok', 'Laporan PDCA berhasil disubmit untuk approval Kabag QC.');
        }

        return redirect()->route('pdca.form', $ptk)->with('ok', 'Draft laporan PDCA berhasil disimpan.');
    }

    public function show(PTK $ptk): View
    {
        $ptk->load([
            'department:id,name',
            'category:id,name',
            'subcategory:id,name',
            'pic:id,name',
            'pdca.creator:id,name',
            'pdca.approverStage1:id,name',
            'pdca.approverStage2:id,name',
            'pdca.lastRejectBy:id,name',
            'pdca.approvalLogs.actor:id,name',
        ]);
        abort_if(! $ptk->pdca, 404);
        $this->authorize('view', $ptk->pdca);

        return view('pdca.show', [
            'ptk' => $ptk,
            'pdca' => $ptk->pdca,
        ]);
    }

    public function pdf(PTK $ptk)
    {
        $ptk->load([
            'department:id,name',
            'category:id,name',
            'subcategory:id,name',
            'pic:id,name',
            'pdca.creator:id,name',
            'pdca.approverStage1:id,name',
            'pdca.approverStage2:id,name',
            'pdca.lastRejectBy:id,name',
            'pdca.approvalLogs.actor:id,name',
        ]);

        abort_if(! $ptk->pdca, 404);
        $this->authorize('view', $ptk->pdca);

        $pdf = Pdf::loadView('exports.pdca_pdf', [
            'ptk' => $ptk,
            'pdca' => $ptk->pdca,
        ])->setPaper('a4', 'portrait');

        $pdf->set_option('isPhpEnabled', true);
        $pdf->set_option('defaultFont', 'DejaVu Sans');

        $safeNum = preg_replace('/[\/\\\\]+/', '-', $ptk->number ?: 'PTK-'.$ptk->id);

        return $pdf->stream("PDCA-{$safeNum}.pdf");
    }

    private function draftRules(): array
    {
        return [
            'last_occurrence_date' => ['nullable', 'date'],
            'occurrence_notes' => ['nullable', 'string'],
            'is_recurring' => ['nullable', 'boolean'],
            'recurrence_date' => ['nullable', 'date'],
            'change_type' => ['nullable', 'string', 'max:150'],
            'previous_condition' => ['nullable', 'string'],
            'new_condition' => ['nullable', 'string'],
            'is_standardized' => ['nullable', 'boolean'],
            'sop_name' => ['nullable', 'string', 'max:255'],
            'sop_number' => ['nullable', 'string', 'max:100'],
            'sop_revision' => ['nullable', 'string', 'max:50'],
            'sop_section' => ['nullable', 'string', 'max:100'],
            'sop_section_title' => ['nullable', 'string', 'max:255'],
            'sop_link' => ['nullable', 'string', 'max:500'],
            'sop_change_notes' => ['nullable', 'string'],
            'sop_available_on_site' => ['nullable', 'boolean'],
            'operator_aware' => ['nullable', 'boolean'],
            'process_matches_sop' => ['nullable', 'boolean'],
            'parameter_matches_standard' => ['nullable', 'boolean'],
            'verification_date' => ['nullable', 'date'],
            'verification_area' => ['nullable', 'string', 'max:255'],
            'qa_findings' => ['nullable', 'string'],
            'follow_up_recommendation' => ['nullable', 'string'],
        ];
    }

    private function submitRules(Request $request): array
    {
        $isStandardized = $request->boolean('is_standardized');

        return [
            'last_occurrence_date' => ['required', 'date'],
            'occurrence_notes' => ['required', 'string'],
            'is_recurring' => ['required', 'boolean'],
            'recurrence_date' => ['required_if:is_recurring,1', 'nullable', 'date'],
            'change_type' => ['required', 'string', 'max:150'],
            'previous_condition' => ['required', 'string'],
            'new_condition' => ['required', 'string'],
            'is_standardized' => ['required', 'boolean'],
            'sop_name' => [$isStandardized ? 'required' : 'nullable', 'string', 'max:255'],
            'sop_number' => [$isStandardized ? 'required' : 'nullable', 'string', 'max:100'],
            'sop_revision' => [$isStandardized ? 'required' : 'nullable', 'string', 'max:50'],
            'sop_section' => [$isStandardized ? 'required' : 'nullable', 'string', 'max:100'],
            'sop_section_title' => [$isStandardized ? 'required' : 'nullable', 'string', 'max:255'],
            'sop_link' => ['nullable', 'string', 'max:500'],
            'sop_change_notes' => [$isStandardized ? 'nullable' : 'required', 'string'],
            'sop_available_on_site' => ['required', 'boolean'],
            'operator_aware' => ['required', 'boolean'],
            'process_matches_sop' => ['required', 'boolean'],
            'parameter_matches_standard' => ['required', 'boolean'],
            'verification_date' => ['required', 'date'],
            'verification_area' => ['required', 'string', 'max:255'],
            'qa_findings' => ['required', 'string'],
            'follow_up_recommendation' => ['required', 'string'],
        ];
    }
}
