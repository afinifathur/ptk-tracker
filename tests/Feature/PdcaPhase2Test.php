<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\PdcaReport;
use App\Models\PTK;
use App\Models\User;
use Database\Seeders\PdcaRolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PdcaPhase2Test extends TestCase
{
    use RefreshDatabase;

    protected Department $deptFlange;

    protected Department $deptFitting;

    protected Department $deptOther;

    protected Category $category;

    protected User $adminQc;

    protected User $qaFlange;

    protected User $qaFitting;

    protected User $kabagQc;

    protected User $director;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->deptFlange = Department::forceCreate(['id' => 11, 'name' => 'COR FLANGE', 'code' => 'CF']);
        Department::forceCreate(['id' => 21, 'name' => 'QC FLANGE', 'code' => 'QCF']);
        $this->deptFitting = Department::forceCreate(['id' => 17, 'name' => 'COR FITTING', 'code' => 'CFT']);
        Department::forceCreate(['id' => 22, 'name' => 'QC FITTING', 'code' => 'QCFT']);
        $this->deptOther = Department::forceCreate(['id' => 25, 'name' => 'MAINTENANCE', 'code' => 'MNT']);

        $this->category = Category::create(['name' => 'Quality']);

        foreach (['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'ptk.approve', 'ptk.reject', 'menu.queue'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $rKabag = Role::firstOrCreate(['name' => 'kabag_qc', 'guard_name' => 'web'])->syncPermissions(['ptk.approve', 'ptk.reject', 'menu.queue']);
        $rDirector = Role::firstOrCreate(['name' => 'director', 'guard_name' => 'web'])->syncPermissions(Permission::all());
        $rAdmin = Role::firstOrCreate(['name' => 'admin_qc_flange', 'guard_name' => 'web'])->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export']);

        $this->adminQc = User::factory()->create(['department_id' => 21]);
        $this->adminQc->assignRole($rAdmin);

        $this->kabagQc = User::factory()->create(['department_id' => 21]);
        $this->kabagQc->assignRole($rKabag);

        $this->director = User::factory()->create();
        $this->director->assignRole($rDirector);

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

    public function test_migration_columns_relation_unique_ptk_id_and_restrict_delete(): void
    {
        $this->assertTrue(Schema::hasTable('pdca_reports'));
        $this->assertTrue(Schema::hasColumns('pdca_reports', [
            'ptk_id', 'created_by', 'last_occurrence_date', 'occurrence_notes', 'is_recurring',
            'recurrence_date', 'change_type', 'previous_condition', 'new_condition',
            'sop_name', 'sop_number', 'sop_revision', 'sop_section', 'sop_section_title',
            'sop_link', 'sop_change_notes', 'sop_available_on_site', 'operator_aware',
            'process_matches_sop', 'parameter_matches_standard', 'verification_date',
            'verification_area', 'qa_findings', 'follow_up_recommendation', 'status',
            'submitted_at', 'approved_stage1_by', 'approved_stage1_at',
            'approved_stage2_by', 'approved_stage2_at', 'last_reject_stage',
            'last_reject_reason', 'last_reject_by', 'last_reject_at',
        ]));

        $ptk = $this->makePtk($this->deptFlange, PTK::STATUS_COMPLETED, 'PTK/PDCA/01');

        $pdca = PdcaReport::create([
            'ptk_id' => $ptk->id,
            'created_by' => $this->qaFlange->id,
            'status' => PdcaReport::STATUS_DRAFT,
            'sop_name' => 'SOP Pengecoran',
        ]);

        $this->assertSame($pdca->id, $ptk->fresh()->pdca->id);
        $this->assertSame($ptk->id, $pdca->ptk->id);

        // Unique ptk_id menolak duplikasi laporan PDCA untuk PTK yang sama
        $this->expectException(QueryException::class);
        PdcaReport::create([
            'ptk_id' => $ptk->id,
            'created_by' => $this->qaFlange->id,
            'status' => PdcaReport::STATUS_DRAFT,
        ]);
    }

    public function test_soft_deleting_ptk_does_not_delete_pdca_and_force_delete_is_restricted(): void
    {
        $ptk = $this->makePtk($this->deptFlange, PTK::STATUS_COMPLETED, 'PTK/PDCA/02');
        $pdca = PdcaReport::create([
            'ptk_id' => $ptk->id,
            'created_by' => $this->qaFlange->id,
            'status' => PdcaReport::STATUS_COMPLETED,
        ]);

        // Soft delete PTK tidak menghapus PDCA
        $ptk->delete();
        $this->assertNotNull(PdcaReport::find($pdca->id));

        // Force delete PTK ditolak oleh FK restrictOnDelete
        $this->expectException(QueryException::class);
        $ptk->forceDelete();
    }

    public function test_pdca_policy_enforces_department_scope_and_completed_ptk_requirement(): void
    {
        $ptkFlangeCompleted = $this->makePtk($this->deptFlange, PTK::STATUS_COMPLETED, 'PTK/FL/C1');
        $ptkFlangeInProgress = $this->makePtk($this->deptFlange, PTK::STATUS_IN_PROGRESS, 'PTK/FL/P1');
        $ptkFittingCompleted = $this->makePtk($this->deptFitting, PTK::STATUS_COMPLETED, 'PTK/FT/C1');
        $ptkOtherCompleted = $this->makePtk($this->deptOther, PTK::STATUS_COMPLETED, 'PTK/OT/C1');

        // QA Flange hanya boleh buat untuk PTK Flange yang Completed
        $this->assertTrue($this->qaFlange->can('createForPtk', [PdcaReport::class, $ptkFlangeCompleted]));
        $this->assertFalse($this->qaFlange->can('createForPtk', [PdcaReport::class, $ptkFlangeInProgress]));
        $this->assertFalse($this->qaFlange->can('createForPtk', [PdcaReport::class, $ptkFittingCompleted]));
        $this->assertFalse($this->qaFlange->can('createForPtk', [PdcaReport::class, $ptkOtherCompleted]));

        // QA Fitting hanya boleh buat untuk PTK Fitting yang Completed
        $this->assertTrue($this->qaFitting->can('createForPtk', [PdcaReport::class, $ptkFittingCompleted]));
        $this->assertFalse($this->qaFitting->can('createForPtk', [PdcaReport::class, $ptkFlangeCompleted]));

        // Scope visibility PdcaReport
        $pdcaFlange = PdcaReport::create(['ptk_id' => $ptkFlangeCompleted->id, 'created_by' => $this->qaFlange->id, 'status' => PdcaReport::STATUS_DRAFT]);
        $pdcaFitting = PdcaReport::create(['ptk_id' => $ptkFittingCompleted->id, 'created_by' => $this->qaFitting->id, 'status' => PdcaReport::STATUS_DRAFT]);

        $this->assertSame([$pdcaFlange->id], PdcaReport::visibleTo($this->qaFlange)->pluck('id')->all());
        $this->assertSame([$pdcaFitting->id], PdcaReport::visibleTo($this->qaFitting)->pluck('id')->all());
        $this->assertTrue($this->qaFlange->can('view', $pdcaFlange));
        $this->assertFalse($this->qaFlange->can('view', $pdcaFitting));
    }

    public function test_pdca_policy_locks_after_submit_unlocks_on_reject_and_locks_completed(): void
    {
        $ptkFlange = $this->makePtk($this->deptFlange, PTK::STATUS_COMPLETED, 'PTK/FL/LOCK');
        $pdca = PdcaReport::create([
            'ptk_id' => $ptkFlange->id,
            'created_by' => $this->qaFlange->id,
            'status' => PdcaReport::STATUS_DRAFT,
        ]);

        // Draft: QA Flange boleh update & submit; belum bisa di-approve
        $this->assertTrue($this->qaFlange->can('update', $pdca));
        $this->assertTrue($this->qaFlange->can('submit', $pdca));
        $this->assertFalse($this->kabagQc->can('approve', $pdca));

        // Submitted: QA terkunci; Kabag QC boleh approve/reject Stage 1; Director belum boleh
        $pdca->update(['status' => PdcaReport::STATUS_SUBMITTED, 'submitted_at' => now()]);
        $this->assertFalse($this->qaFlange->can('update', $pdca));
        $this->assertFalse($this->qaFlange->can('submit', $pdca));
        $this->assertTrue($this->kabagQc->can('approve', $pdca));
        $this->assertTrue($this->kabagQc->can('reject', $pdca));
        $this->assertFalse($this->director->can('approve', $pdca));
        $this->assertFalse($this->qaFlange->can('approve', $pdca));

        // Reject -> kembali ke Draft: QA boleh update & submit lagi
        $pdca->update(['status' => PdcaReport::STATUS_DRAFT, 'last_reject_stage' => 'stage1', 'last_reject_reason' => 'Perbaiki SOP']);
        $this->assertTrue($this->qaFlange->can('update', $pdca));
        $this->assertTrue($this->qaFlange->can('submit', $pdca));

        // Waiting Director: QA & Kabag terkunci; Director boleh approve/reject Stage 2
        $pdca->update(['status' => PdcaReport::STATUS_WAITING_DIRECTOR, 'approved_stage1_at' => now()]);
        $this->assertFalse($this->qaFlange->can('update', $pdca));
        $this->assertFalse($this->kabagQc->can('approve', $pdca));
        $this->assertTrue($this->director->can('approve', $pdca));
        $this->assertTrue($this->director->can('reject', $pdca));

        // Completed: semua terkunci
        $pdca->update(['status' => PdcaReport::STATUS_COMPLETED, 'approved_stage2_at' => now()]);
        $this->assertFalse($this->qaFlange->can('update', $pdca));
        $this->assertFalse($this->qaFlange->can('submit', $pdca));
        $this->assertFalse($this->kabagQc->can('approve', $pdca));
        $this->assertFalse($this->director->can('approve', $pdca));
        $this->assertFalse($this->director->can('reject', $pdca));

        // PTK sumber tetap Completed
        $this->assertSame(PTK::STATUS_COMPLETED, $ptkFlange->fresh()->status);
    }
}
