<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\PdcaReport;
use App\Models\PTK;
use App\Models\User;
use Database\Seeders\PdcaRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PdcaPhase3Test extends TestCase
{
    use RefreshDatabase;

    protected Department $deptFlange;

    protected Department $deptFitting;

    protected Category $category;

    protected User $adminQc;

    protected User $qaFlange;

    protected User $qaFitting;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->deptFlange = Department::forceCreate(['id' => 11, 'name' => 'COR FLANGE', 'code' => 'CF']);
        Department::forceCreate(['id' => 21, 'name' => 'QC FLANGE', 'code' => 'QCF']);
        $this->deptFitting = Department::forceCreate(['id' => 17, 'name' => 'COR FITTING', 'code' => 'CFT']);
        Department::forceCreate(['id' => 22, 'name' => 'QC FITTING', 'code' => 'QCFT']);

        $this->category = Category::create(['name' => 'Quality']);

        foreach (['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'ptk.approve', 'ptk.reject', 'menu.queue'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        Role::firstOrCreate(['name' => 'kabag_qc', 'guard_name' => 'web'])->syncPermissions(['ptk.approve', 'ptk.reject', 'menu.queue']);
        Role::firstOrCreate(['name' => 'director', 'guard_name' => 'web'])->syncPermissions(Permission::all());
        $rAdmin = Role::firstOrCreate(['name' => 'admin_qc_flange', 'guard_name' => 'web'])->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export']);

        $this->adminQc = User::factory()->create(['department_id' => 21]);
        $this->adminQc->assignRole($rAdmin);

        $this->seed(PdcaRolePermissionSeeder::class);

        $this->qaFlange = User::where('email', 'adminqaflange@peroniks.com')->firstOrFail();
        $this->qaFitting = User::where('email', 'adminqafitting@peroniks.com')->firstOrFail();
    }

    private function makePtk(Department $dept, string $status, string $number): PTK
    {
        return PTK::create([
            'number' => $number,
            'title' => "PTK {$number}",
            'description' => 'Desc',
            'category_id' => $this->category->id,
            'department_id' => $dept->id,
            'pic_user_id' => $this->adminQc->id,
            'created_by' => $this->adminQc->id,
            'status' => $status,
            'due_date' => now()->addDays(5),
            'form_date' => now(),
        ]);
    }

    private function validSubmitPayload(array $overrides = []): array
    {
        return array_merge([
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
            'sop_link' => '',
            'sop_change_notes' => 'Update suhu standar',
            'sop_available_on_site' => '1',
            'operator_aware' => '1',
            'process_matches_sop' => '1',
            'parameter_matches_standard' => '1',
            'verification_date' => '2026-12-20',
            'verification_area' => 'Line Cor Flange',
            'qa_findings' => 'Sesuai standar',
            'follow_up_recommendation' => 'Monitoring rutin',
        ], $overrides);
    }

    public function test_qa_dashboards_and_tindak_lanjut_list_are_department_scoped(): void
    {
        $flangeNoPdca = $this->makePtk($this->deptFlange, PTK::STATUS_COMPLETED, 'PTK/FL/01');
        $flangeDraft = $this->makePtk($this->deptFlange, PTK::STATUS_COMPLETED, 'PTK/FL/02');
        PdcaReport::create(['ptk_id' => $flangeDraft->id, 'created_by' => $this->qaFlange->id, 'status' => PdcaReport::STATUS_DRAFT]);

        $flangeSubmitted = $this->makePtk($this->deptFlange, PTK::STATUS_COMPLETED, 'PTK/FL/03');
        PdcaReport::create(['ptk_id' => $flangeSubmitted->id, 'created_by' => $this->qaFlange->id, 'status' => PdcaReport::STATUS_SUBMITTED]);

        $fittingNoPdca = $this->makePtk($this->deptFitting, PTK::STATUS_COMPLETED, 'PTK/FT/01');

        // Dashboard QA Flange hanya hitung milik Flange (total 3, tanpa PDCA 1, draft 1, waiting 1)
        $dashFlange = $this->actingAs($this->qaFlange)->get(route('dashboard'));
        $dashFlange->assertOk()
            ->assertViewHas('totalPtk', 3)
            ->assertViewHas('completedWithoutPdca', 1)
            ->assertViewHas('pdcaDraftOrRevision', 1)
            ->assertViewHas('pdcaWaitingApproval', 1)
            ->assertViewHas('pdcaCompleted', 0);

        // Dashboard QA Fitting hanya hitung milik Fitting (total 1, tanpa PDCA 1)
        $dashFitting = $this->actingAs($this->qaFitting)->get(route('dashboard'));
        $dashFitting->assertOk()
            ->assertViewHas('totalPtk', 1)
            ->assertViewHas('completedWithoutPdca', 1);

        // Badge sidebar QA Flange = 2 (flangeNoPdca + flangeDraft), Submitted tidak dihitung
        $this->actingAs($this->qaFlange)->get(route('pdca.index'))
            ->assertOk()
            ->assertSee($flangeNoPdca->number)
            ->assertSee($flangeDraft->number)
            ->assertDontSee($flangeSubmitted->number)
            ->assertDontSee($fittingNoPdca->number)
            ->assertSeeInOrder(['Tindak Lanjut PTK', 'bg-blue-600 shrink-0', '2'], false);

        // Cross-department form access blocked (403)
        $this->actingAs($this->qaFlange)->get(route('pdca.form', $fittingNoPdca))->assertForbidden();
        $this->actingAs($this->qaFlange)->post(route('pdca.save', $fittingNoPdca), ['action' => 'draft'])->assertForbidden();
    }

    public function test_draft_partial_save_submit_validation_and_lock_behavior(): void
    {
        $ptk = $this->makePtk($this->deptFlange, PTK::STATUS_COMPLETED, 'PTK/FL/10');

        // 1. Simpan Draft parsial berhasil
        $this->actingAs($this->qaFlange)
            ->post(route('pdca.save', $ptk), [
                'action' => 'draft',
                'occurrence_notes' => 'Catatan awal draft',
            ])
            ->assertRedirect(route('pdca.form', $ptk));

        $pdca = $ptk->fresh()->pdca;
        $this->assertNotNull($pdca);
        $this->assertSame(PdcaReport::STATUS_DRAFT, $pdca->status);
        $this->assertSame('Catatan awal draft', $pdca->occurrence_notes);

        // 2. Submit gagal jika field wajib belum lengkap
        $this->actingAs($this->qaFlange)
            ->from(route('pdca.form', $ptk))
            ->post(route('pdca.save', $ptk), [
                'action' => 'submit',
                'is_standardized' => '1',
            ])
            ->assertRedirect(route('pdca.form', $ptk))
            ->assertSessionHasErrors(['last_occurrence_date', 'sop_name', 'sop_number', 'verification_date']);

        // 3. Submit dengan Belum distandardisasi tidak mewajibkan SOP number/revision/link, tetapi wajib sop_change_notes
        $this->actingAs($this->qaFlange)
            ->from(route('pdca.form', $ptk))
            ->post(route('pdca.save', $ptk), $this->validSubmitPayload([
                'is_standardized' => '0',
                'sop_name' => '',
                'sop_number' => '',
                'sop_revision' => '',
                'sop_section' => '',
                'sop_section_title' => '',
                'sop_change_notes' => '',
            ]))
            ->assertSessionHasErrors(['sop_change_notes']);

        // 4. Submit berhasil dengan is_standardized = 0 + alasan
        $this->actingAs($this->qaFlange)
            ->post(route('pdca.save', $ptk), $this->validSubmitPayload([
                'is_standardized' => '0',
                'sop_name' => '',
                'sop_number' => '',
                'sop_revision' => '',
                'sop_section' => '',
                'sop_section_title' => '',
                'sop_change_notes' => 'Menunggu review dokumen QA',
            ]))
            ->assertRedirect(route('pdca.index'));

        $pdca->refresh();
        $this->assertSame(PdcaReport::STATUS_SUBMITTED, $pdca->status);
        $this->assertNotNull($pdca->submitted_at);
        $this->assertSame(PTK::STATUS_COMPLETED, $ptk->fresh()->status);

        // 5. Setelah Submit, QA terkunci dari mutasi PDCA (403) dan badge berkurang menjadi 0
        $this->actingAs($this->qaFlange)
            ->post(route('pdca.save', $ptk), ['action' => 'draft'])
            ->assertForbidden();

        $this->actingAs($this->qaFlange)->get(route('pdca.index'))
            ->assertOk()
            ->assertDontSee('bg-blue-600 shrink-0', false);
    }
}
