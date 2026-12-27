<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\PdcaApprovalLog;
use App\Models\PdcaReport;
use App\Models\PTK;
use App\Models\User;
use Database\Seeders\PdcaRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PdcaPhase4Test extends TestCase
{
    use RefreshDatabase;

    protected Department $deptFlange;

    protected Department $deptFitting;

    protected Category $category;

    protected User $adminQc;

    protected User $qaFlange;

    protected User $qaFitting;

    protected User $kabagQc;

    protected User $director;

    protected User $auditor;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->deptFlange = Department::forceCreate(['id' => 11, 'name' => 'COR FLANGE', 'code' => 'CF']);
        Department::forceCreate(['id' => 21, 'name' => 'QC FLANGE', 'code' => 'QCF']);
        $this->deptFitting = Department::forceCreate(['id' => 17, 'name' => 'COR FITTING', 'code' => 'CFT']);
        Department::forceCreate(['id' => 22, 'name' => 'QC FITTING', 'code' => 'QCFT']);

        $this->category = Category::create(['name' => 'Quality']);

        $allPerms = [
            'ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export',
            'ptk.approve', 'ptk.reject', 'menu.queue', 'menu.audit', 'menu.recycle', 'menu.settings',
        ];
        foreach ($allPerms as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $rKabag = Role::firstOrCreate(['name' => 'kabag_qc', 'guard_name' => 'web'])->syncPermissions(['ptk.approve', 'ptk.reject', 'menu.queue']);
        $rDirector = Role::firstOrCreate(['name' => 'director', 'guard_name' => 'web'])->syncPermissions(Permission::all());
        $rAdmin = Role::firstOrCreate(['name' => 'admin_qc_flange', 'guard_name' => 'web'])->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export']);
        $rAuditor = Role::firstOrCreate(['name' => 'auditor', 'guard_name' => 'web'])->syncPermissions(['ptk.view', 'ptk.export', 'menu.audit']);

        $this->adminQc = User::factory()->create(['department_id' => 21]);
        $this->adminQc->assignRole($rAdmin);

        $this->kabagQc = User::factory()->create(['department_id' => 21]);
        $this->kabagQc->assignRole($rKabag);

        $this->director = User::factory()->create();
        $this->director->assignRole($rDirector);

        $this->auditor = User::factory()->create();
        $this->auditor->assignRole($rAuditor);

        $this->seed(PdcaRolePermissionSeeder::class);

        $this->qaFlange = User::where('email', 'adminqaflange@peroniks.com')->firstOrFail();
        $this->qaFitting = User::where('email', 'adminqafitting@peroniks.com')->firstOrFail();
    }

    private function makePtk(Department $dept, string $number): PTK
    {
        return PTK::create([
            'number' => $number,
            'title' => "PTK {$number}",
            'description' => 'Desc',
            'category_id' => $this->category->id,
            'department_id' => $dept->id,
            'pic_user_id' => $this->adminQc->id,
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_COMPLETED,
            'due_date' => now()->addDays(5),
            'form_date' => now(),
        ]);
    }

    private function submitPayload(): array
    {
        return [
            'action' => 'submit',
            'last_occurrence_date' => '2026-12-01',
            'occurrence_notes' => 'Bocor saat uji tekan',
            'is_recurring' => '0',
            'change_type' => 'Parameter Mesin',
            'previous_condition' => 'Suhu 1400C',
            'new_condition' => 'Suhu 1450C',
            'is_standardized' => '1',
            'sop_name' => 'SOP Pengecoran',
            'sop_number' => 'SOP-QC-01',
            'sop_revision' => 'Rev.02',
            'sop_section' => 'Bab 4',
            'sop_section_title' => 'Pengaturan Suhu',
            'sop_change_notes' => 'Update suhu standar',
            'sop_available_on_site' => '1',
            'operator_aware' => '1',
            'process_matches_sop' => '1',
            'parameter_matches_standard' => '1',
            'verification_date' => '2026-12-20',
            'verification_area' => 'Line Cor Flange',
            'qa_findings' => 'Sesuai standar',
            'follow_up_recommendation' => 'Monitoring rutin',
        ];
    }

    public function test_full_pdca_approval_reject_resubmit_history_and_lock_workflow(): void
    {
        $ptk = $this->makePtk($this->deptFlange, 'PTK/FL/WF01');

        // 1. QA Submit -> Submitted
        $this->actingAs($this->qaFlange)->post(route('pdca.save', $ptk), $this->submitPayload())
            ->assertRedirect(route('pdca.index'));
        $pdca = $ptk->fresh()->pdca;
        $this->assertSame(PdcaReport::STATUS_SUBMITTED, $pdca->status);

        // Proteksi status tidak sah: Director tidak bisa approve saat masih Submitted
        $this->actingAs($this->director)->post(route('pdca.approve', $pdca))->assertForbidden();

        // 2. Reject Stage 1 oleh Kabag QC (wajib reason) -> Draft
        $this->actingAs($this->kabagQc)->post(route('pdca.reject', $pdca), [])->assertSessionHasErrors(['reason']);
        $this->actingAs($this->kabagQc)->post(route('pdca.reject', $pdca), ['reason' => 'Lengkapi SOP'])->assertRedirect(route('pdca.queue'));
        $pdca->refresh();
        $this->assertSame(PdcaReport::STATUS_DRAFT, $pdca->status);
        $this->assertSame('Lengkapi SOP', $pdca->last_reject_reason);

        // 3. QA Resubmit -> Submitted (histori reject sebelumnya tetap utuh di pdca_approval_logs)
        $this->actingAs($this->qaFlange)->post(route('pdca.save', $ptk), $this->submitPayload())
            ->assertRedirect(route('pdca.index'));
        $pdca->refresh();
        $this->assertSame(PdcaReport::STATUS_SUBMITTED, $pdca->status);

        // 4. Kabag QC Approve Stage 1 -> Waiting Director
        $this->actingAs($this->kabagQc)->post(route('pdca.approve', $pdca))->assertRedirect(route('pdca.queue'));
        $pdca->refresh();
        $this->assertSame(PdcaReport::STATUS_WAITING_DIRECTOR, $pdca->status);
        $this->assertSame($this->kabagQc->id, $pdca->approved_stage1_by);

        // Proteksi approval ganda oleh Kabag QC
        $this->actingAs($this->kabagQc)->post(route('pdca.approve', $pdca))->assertForbidden();

        // 5. Reject Stage 2 oleh Director -> Draft, lalu QA resubmit & Kabag approve lagi
        $this->actingAs($this->director)->post(route('pdca.reject', $pdca), ['reason' => 'Periksa ulang parameter'])->assertRedirect(route('pdca.queue'));
        $this->assertSame(PdcaReport::STATUS_DRAFT, $pdca->fresh()->status);

        $this->actingAs($this->qaFlange)->post(route('pdca.save', $ptk), $this->submitPayload())->assertRedirect(route('pdca.index'));
        $this->actingAs($this->kabagQc)->post(route('pdca.approve', $pdca))->assertRedirect(route('pdca.queue'));

        // 6. Director Approve Stage 2 -> Completed (terkunci permanen)
        $this->actingAs($this->director)->post(route('pdca.approve', $pdca))->assertRedirect(route('pdca.queue'));
        $pdca->refresh();
        $this->assertSame(PdcaReport::STATUS_COMPLETED, $pdca->status);
        $this->assertSame($this->director->id, $pdca->approved_stage2_by);
        $this->assertSame(PTK::STATUS_COMPLETED, $ptk->fresh()->status);

        // Proteksi lock setelah Completed
        $this->actingAs($this->qaFlange)->post(route('pdca.save', $ptk), ['action' => 'draft'])->assertForbidden();
        $this->actingAs($this->director)->post(route('pdca.approve', $pdca))->assertForbidden();
        $this->actingAs($this->director)->post(route('pdca.reject', $pdca), ['reason' => 'x'])->assertForbidden();

        // Histori lengkap tersimpan (submitted, rejected s1, resubmitted, approved s1, rejected s2, resubmitted, approved s1, approved s2 = 8 log)
        $this->assertSame(8, PdcaApprovalLog::where('pdca_report_id', $pdca->id)->count());
    }

    public function test_pdca_queue_isolation_and_sidebar_badges_for_kabag_and_director(): void
    {
        $ptk1 = $this->makePtk($this->deptFlange, 'PTK/FL/Q1');
        $ptk2 = $this->makePtk($this->deptFitting, 'PTK/FT/Q2');

        $this->actingAs($this->qaFlange)->post(route('pdca.save', $ptk1), $this->submitPayload());
        $this->actingAs($this->qaFitting)->post(route('pdca.save', $ptk2), $this->submitPayload());

        $pdca1 = $ptk1->fresh()->pdca;
        $this->actingAs($this->kabagQc)->post(route('pdca.approve', $pdca1));

        // Kabag QC: 1 Submitted (pdca2), tidak tercampur dengan antrian PTK (ptk.queue = 0)
        $this->actingAs($this->kabagQc)->get(route('pdca.queue'))
            ->assertOk()
            ->assertSee($ptk2->number)
            ->assertDontSee($ptk1->number)
            ->assertSeeInOrder(['Antrian Persetujuan', 'bg-indigo-600 shrink-0', '1'], false);

        // Director: 1 Waiting Director (pdca1)
        $this->actingAs($this->director)->get(route('pdca.queue'))
            ->assertOk()
            ->assertSee($ptk1->number)
            ->assertDontSee($ptk2->number)
            ->assertSeeInOrder(['Antrian Persetujuan', 'bg-indigo-600 shrink-0', '1'], false);

        // QA & Auditor ditolak mengakses antrian PDCA (403)
        $this->actingAs($this->qaFlange)->get(route('pdca.queue'))->assertForbidden();
        $this->actingAs($this->auditor)->get(route('pdca.queue'))->assertForbidden();
    }

    public function test_pdca_pdf_access_non_final_vs_final_and_cross_department_block(): void
    {
        $ptkFlange = $this->makePtk($this->deptFlange, 'PTK/FL/PDF1');
        $ptkFitting = $this->makePtk($this->deptFitting, 'PTK/FT/PDF2');

        $this->actingAs($this->qaFlange)->post(route('pdca.save', $ptkFlange), $this->submitPayload());
        $pdcaFlange = $ptkFlange->fresh()->pdca;

        // PDF belum final -> menampilkan BELUM FINAL
        $htmlDraft = view('exports.pdca_pdf', ['ptk' => $ptkFlange, 'pdca' => $pdcaFlange])->render();
        $this->assertStringContainsString('BELUM FINAL', $htmlDraft);
        $this->assertStringNotContainsString('APPROVED / COMPLETED (FINAL)', $htmlDraft);

        // Approve hingga Completed -> PDF final menampilkan APPROVED / COMPLETED (FINAL)
        $this->actingAs($this->kabagQc)->post(route('pdca.approve', $pdcaFlange));
        $this->actingAs($this->director)->post(route('pdca.approve', $pdcaFlange));
        $pdcaFlange->refresh();

        $htmlFinal = view('exports.pdca_pdf', ['ptk' => $ptkFlange, 'pdca' => $pdcaFlange])->render();
        $this->assertStringContainsString('APPROVED / COMPLETED (FINAL)', $htmlFinal);
        $this->assertStringContainsString($this->qaFlange->name, $htmlFinal);
        $this->assertStringContainsString($this->kabagQc->name, $htmlFinal);
        $this->assertStringContainsString($this->director->name, $htmlFinal);

        // Akses HTTP PDF (QA Flange, Kabag QC, Director OK; QA Fitting & Admin tanpa pdca.view 403)
        $pdfRes = $this->actingAs($this->qaFlange)->get(route('pdca.pdf', $ptkFlange));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline', (string) $pdfRes->headers->get('Content-Disposition'));

        $this->actingAs($this->kabagQc)->get(route('pdca.pdf', $ptkFlange))->assertOk();
        $this->actingAs($this->director)->get(route('pdca.pdf', $ptkFlange))->assertOk();
        $this->actingAs($this->qaFitting)->get(route('pdca.pdf', $ptkFlange))->assertForbidden();
        $this->actingAs($this->adminQc)->get(route('pdca.pdf', $ptkFlange))->assertForbidden();
    }
}
