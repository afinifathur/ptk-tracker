<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\PTK;
use App\Models\PTKAttachment;
use App\Models\User;
use Database\Seeders\PdcaRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PdcaPhase1Test extends TestCase
{
    use RefreshDatabase;

    protected Department $deptFlange;

    protected Department $deptFitting;

    protected Department $deptBahanBaku;

    protected Department $deptOther;

    protected Category $category;

    protected User $adminQcFlange;

    protected User $adminHr;

    protected User $qaFlange;

    protected User $qaFitting;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->deptFlange = Department::forceCreate(['id' => 11, 'name' => 'COR FLANGE', 'code' => 'CF']);
        Department::forceCreate(['id' => 21, 'name' => 'QC FLANGE', 'code' => 'QCF']);
        $this->deptBahanBaku = Department::forceCreate(['id' => 10, 'name' => 'BAHAN BAKU', 'code' => 'BB']);
        $this->deptFitting = Department::forceCreate(['id' => 17, 'name' => 'COR FITTING', 'code' => 'CFT']);
        Department::forceCreate(['id' => 22, 'name' => 'QC FITTING', 'code' => 'QCFT']);
        $this->deptOther = Department::forceCreate(['id' => 25, 'name' => 'MAINTENANCE', 'code' => 'MNT']);
        Department::forceCreate(['id' => 29, 'name' => 'HR DAN K3', 'code' => 'HR']);

        $this->category = Category::create(['name' => 'Quality']);

        $allPerms = [
            'ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export',
            'ptk.approve', 'ptk.reject', 'menu.queue', 'menu.audit', 'menu.recycle', 'menu.settings',
        ];
        foreach ($allPerms as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        foreach (['admin_qc', 'admin_qc_flange', 'admin_qc_fitting', 'admin_hr', 'admin_k3'] as $r) {
            Role::firstOrCreate(['name' => $r, 'guard_name' => 'web'])
                ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export']);
        }
        Role::firstOrCreate(['name' => 'kabag_qc', 'guard_name' => 'web'])->syncPermissions(['ptk.approve', 'ptk.reject', 'menu.queue']);
        Role::firstOrCreate(['name' => 'manager_hr', 'guard_name' => 'web'])->syncPermissions(['ptk.approve', 'ptk.reject', 'menu.queue']);
        Role::firstOrCreate(['name' => 'director', 'guard_name' => 'web'])->syncPermissions(Permission::all());
        Role::firstOrCreate(['name' => 'auditor', 'guard_name' => 'web'])->syncPermissions(['ptk.view', 'ptk.export', 'menu.audit']);

        $this->adminQcFlange = User::factory()->create(['department_id' => 21]);
        $this->adminQcFlange->assignRole('admin_qc_flange');

        $this->adminHr = User::factory()->create(['department_id' => 29]);
        $this->adminHr->assignRole('admin_hr');

        $this->seed(PdcaRolePermissionSeeder::class);

        $this->qaFlange = User::where('email', 'adminqaflange@peroniks.com')->firstOrFail();
        $this->qaFitting = User::where('email', 'adminqafitting@peroniks.com')->firstOrFail();
    }

    private function makePtk(Department $dept, string $status, string $number, ?User $pic = null): PTK
    {
        $pic ??= $this->adminQcFlange;

        return PTK::create([
            'number' => $number,
            'title' => "PTK {$dept->name} {$number}",
            'description' => 'Desc',
            'category_id' => $this->category->id,
            'department_id' => $dept->id,
            'pic_user_id' => $pic->id,
            'created_by' => $pic->id,
            'status' => $status,
            'due_date' => now()->addDays(5),
            'form_date' => now(),
        ]);
    }

    public function test_qa_department_scope_enforced_across_index_search_show_kanban_and_exports(): void
    {
        $ptkFlange = $this->makePtk($this->deptFlange, PTK::STATUS_COMPLETED, 'PTK/FL/01');
        $ptkBahanBaku = $this->makePtk($this->deptBahanBaku, PTK::STATUS_COMPLETED, 'PTK/BB/01');
        $ptkFitting = $this->makePtk($this->deptFitting, PTK::STATUS_COMPLETED, 'PTK/FT/01');
        $ptkOther = $this->makePtk($this->deptOther, PTK::STATUS_COMPLETED, 'PTK/OT/01');

        // Index & search
        $this->actingAs($this->qaFlange)->get(route('ptk.index'))
            ->assertOk()
            ->assertSee($ptkFlange->number)
            ->assertSee($ptkBahanBaku->number)
            ->assertDontSee($ptkFitting->number)
            ->assertDontSee($ptkOther->number);

        $searchRes = $this->actingAs($this->qaFlange)->get(route('ptk.index', ['q' => 'PTK/FT/01']));
        $searchRes->assertOk()->assertSee('Belum ada data PTK.');
        $this->assertCount(0, $searchRes->viewData('ptks'));

        // Kanban
        $this->actingAs($this->qaFlange)->get(route('ptk.kanban'))
            ->assertOk()
            ->assertSee("PTK {$this->deptFlange->name} {$ptkFlange->number}")
            ->assertDontSee("PTK {$this->deptFitting->name} {$ptkFitting->number}");

        // PDCA Tindak Lanjut
        $this->actingAs($this->qaFitting)->get(route('pdca.index'))
            ->assertOk()
            ->assertSee($ptkFitting->number)
            ->assertDontSee($ptkFlange->number)
            ->assertDontSee($ptkBahanBaku->number)
            ->assertDontSee($ptkOther->number);

        // Range Report & Exports
        $rangeRes = $this->actingAs($this->qaFitting)->post(route('exports.range.report'), []);
        $rangeRes->assertOk();
        $this->assertSame([$ptkFitting->id], $rangeRes->viewData('items')->pluck('id')->all());

        $this->actingAs($this->qaFitting)->get(route('exports.excel'))->assertOk();
        $this->actingAs($this->qaFitting)->post(route('exports.range.excel'), [])->assertOk();
        $this->actingAs($this->qaFitting)->post(route('exports.range.pdf'), [])->assertOk();

        // Detail & single PDF cross-scope blocked (403)
        $this->actingAs($this->qaFlange)->get(route('ptk.show', $ptkFlange))->assertOk();
        $this->actingAs($this->qaFlange)->get(route('exports.pdf', $ptkFlange))->assertOk();
        $this->actingAs($this->qaFlange)->get(route('ptk.show', $ptkFitting))->assertForbidden();
        $this->actingAs($this->qaFlange)->get(route('exports.pdf', $ptkFitting))->assertForbidden();
    }

    public function test_qa_accounts_are_strictly_read_only_across_all_mutation_endpoints(): void
    {
        $ptkFlange = $this->makePtk($this->deptFlange, PTK::STATUS_IN_PROGRESS, 'PTK/FL/02');
        $att = PTKAttachment::create([
            'ptk_id' => $ptkFlange->id,
            'path' => 'ptk/1/test.png',
            'original_name' => 'test.png',
            'mime' => 'image/png',
        ]);

        // Menu & Dashboard QA
        $this->actingAs($this->qaFlange)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard QA')
            ->assertSee('Tindak Lanjut PTK')
            ->assertDontSee('New PTK')
            ->assertDontSee('Antrian Persetujuan')
            ->assertDontSee('Audit Log')
            ->assertDontSee('Settings')
            ->assertDontSee('Recycle Bin');

        // Semua endpoint mutasi ditolak 403
        $this->actingAs($this->qaFlange)->get(route('ptk.create'))->assertForbidden();
        $this->actingAs($this->qaFlange)->post(route('ptk.store'), [])->assertForbidden();
        $this->actingAs($this->qaFlange)->get(route('ptk.edit', $ptkFlange))->assertForbidden();
        $this->actingAs($this->qaFlange)->put(route('ptk.update', $ptkFlange), [])->assertForbidden();
        $this->actingAs($this->qaFlange)->delete(route('ptk.destroy', $ptkFlange))->assertForbidden();
        $this->actingAs($this->qaFlange)->post(route('ptk.submit', $ptkFlange))->assertForbidden();
        $this->actingAs($this->qaFlange)->post(route('ptk.approve', $ptkFlange))->assertForbidden();
        $this->actingAs($this->qaFlange)->post(route('ptk.reject', $ptkFlange), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($this->qaFlange)->post(route('ptk.status', $ptkFlange), ['status' => PTK::STATUS_COMPLETED])->assertForbidden();
        $this->actingAs($this->qaFlange)->post(route('ptk.import'), [])->assertForbidden();
        $this->actingAs($this->qaFlange)->delete(route('ptk.attachment.delete', $att->id))->assertForbidden();
        $this->actingAs($this->qaFlange)->patch(route('attachments.caption', $att->id), ['caption' => 'x'])->assertForbidden();
        $this->actingAs($this->qaFlange)->get(route('settings.categories'))->assertForbidden();

        // Non-QA ditolak di /pdca/tindak-lanjut
        $this->actingAs($this->adminQcFlange)->get(route('pdca.index'))->assertForbidden();
    }

    public function test_existing_nine_roles_visibility_is_unchanged(): void
    {
        $adminQc = User::factory()->create(['department_id' => 21]);
        $adminQc->assignRole('admin_qc');
        $adminQcFit = User::factory()->create(['department_id' => 22]);
        $adminQcFit->assignRole('admin_qc_fitting');
        $adminK3 = User::factory()->create(['department_id' => 29]);
        $adminK3->assignRole('admin_k3');
        $kabag = User::factory()->create(['department_id' => 21]);
        $kabag->assignRole('kabag_qc');
        $mgrHr = User::factory()->create(['department_id' => 29]);
        $mgrHr->assignRole('manager_hr');
        $director = User::factory()->create();
        $director->assignRole('director');
        $auditor = User::factory()->create();
        $auditor->assignRole('auditor');

        $pFlange = $this->makePtk($this->deptFlange, PTK::STATUS_IN_PROGRESS, 'PTK/R/1', $this->adminQcFlange);
        $pFit = $this->makePtk($this->deptFitting, PTK::STATUS_IN_PROGRESS, 'PTK/R/2', $adminQcFit);
        $pHr = $this->makePtk($this->deptOther, PTK::STATUS_IN_PROGRESS, 'PTK/R/3', $this->adminHr);
        $pK3 = $this->makePtk($this->deptOther, PTK::STATUS_IN_PROGRESS, 'PTK/R/4', $adminK3);
        $pQc = $this->makePtk($this->deptFlange, PTK::STATUS_IN_PROGRESS, 'PTK/R/5', $adminQc);

        $this->assertSame(5, PTK::visibleTo($director)->count());
        $this->assertSame(5, PTK::visibleTo($auditor)->count());
        $this->assertEqualsCanonicalizing([$pFlange->id, $pFit->id], PTK::visibleTo($kabag)->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$pHr->id, $pK3->id], PTK::visibleTo($mgrHr)->pluck('id')->all());
        $this->assertSame([$pQc->id], PTK::visibleTo($adminQc)->pluck('id')->all());
        $this->assertSame([$pFlange->id], PTK::visibleTo($this->adminQcFlange)->pluck('id')->all());
        $this->assertSame([$pFit->id], PTK::visibleTo($adminQcFit)->pluck('id')->all());
        $this->assertSame([$pHr->id], PTK::visibleTo($this->adminHr)->pluck('id')->all());
        $this->assertSame([$pK3->id], PTK::visibleTo($adminK3)->pluck('id')->all());
    }

    public function test_seeder_is_idempotent_and_preserves_existing_qa_passwords(): void
    {
        $customHash = Hash::make('custom-admin-secret-999');
        $this->qaFlange->forceFill(['password' => $customHash])->save();

        // Jalankan seeder kedua kalinya
        $this->seed(PdcaRolePermissionSeeder::class);

        $this->qaFlange->refresh();
        $this->assertSame($customHash, $this->qaFlange->password);
        $this->assertSame(1, User::where('email', 'adminqaflange@peroniks.com')->count());
        $this->assertSame(1, User::where('email', 'adminqafitting@peroniks.com')->count());
    }
}
