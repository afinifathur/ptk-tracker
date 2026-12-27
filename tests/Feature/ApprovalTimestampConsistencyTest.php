<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\PTK;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ApprovalTimestampConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected Department $dept;

    protected Category $category;

    protected User $director;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->dept = Department::create(['name' => 'QC FLANGE', 'code' => 'QCF']);
        $this->category = Category::create(['name' => 'Quality']);

        foreach (['ptk.view', 'ptk.export', 'ptk.approve', 'ptk.reject', 'menu.queue'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'director', 'guard_name' => 'web']);
        $role->syncPermissions(Permission::all());

        $this->director = User::factory()->create(['department_id' => $this->dept->id]);
        $this->director->assignRole($role);
    }

    private function makePtk(array $overrides = []): PTK
    {
        static $seq = 1;
        $n = $seq++;

        return PTK::create(array_merge([
            'number' => "PTK/QC/2026/{$n}",
            'title' => "PTK Test {$n}",
            'description' => 'Desc',
            'category_id' => $this->category->id,
            'department_id' => $this->dept->id,
            'pic_user_id' => $this->director->id,
            'created_by' => $this->director->id,
            'status' => PTK::STATUS_COMPLETED,
            'due_date' => '2026-12-20',
            'form_date' => '2026-12-01',
        ], $overrides));
    }

    public function test_dashboard_sla_formula_handles_stage2_legacy_null_and_incomplete_ptks(): void
    {
        // 1. Completed dengan approved_stage2_at on-time (tepat di hari due_date)
        $this->makePtk([
            'due_date' => '2026-12-20',
            'approved_stage2_at' => '2026-12-20 15:30:00',
            'approved_at' => null,
        ]);

        // 2. Completed dengan approved_stage2_at terlambat
        $this->makePtk([
            'due_date' => '2026-12-20',
            'approved_stage2_at' => '2026-12-21 09:00:00',
            'approved_at' => null,
        ]);

        // 3. Completed legacy: hanya approved_at terisi dan on-time
        $this->makePtk([
            'due_date' => '2026-12-20',
            'approved_stage2_at' => null,
            'approved_at' => '2026-12-19 10:00:00',
        ]);

        // 4. Completed dengan kedua timestamp NULL (tidak dihitung on-time)
        $this->makePtk([
            'due_date' => '2026-12-20',
            'approved_stage2_at' => null,
            'approved_at' => null,
        ]);

        // 5. Belum Completed meski approved_stage2_at terisi (tidak masuk slaBase)
        $this->makePtk([
            'status' => PTK::STATUS_IN_PROGRESS,
            'due_date' => '2026-12-20',
            'approved_stage2_at' => '2026-12-18 10:00:00',
        ]);

        $slaBase = PTK::where('status', PTK::STATUS_COMPLETED);
        $slaTotal = (clone $slaBase)->count();
        $slaOnTime = (clone $slaBase)
            ->whereRaw('DATE(COALESCE(approved_stage2_at, approved_at)) <= due_date')
            ->count();

        $this->assertSame(4, $slaTotal);
        $this->assertSame(2, $slaOnTime);
    }

    public function test_ptk_show_displays_stage2_fallback_legacy_null_and_separate_stage1(): void
    {
        // Case A: Stage 2 + Stage 1 terisi, approved_at NULL
        $ptkStage2 = $this->makePtk([
            'due_date' => '2026-12-20',
            'approved_stage1_at' => '2026-12-15 08:30:00',
            'approved_stage2_at' => '2026-12-18 14:00:00',
            'approved_at' => null,
        ]);

        $this->actingAs($this->director)->get(route('ptk.show', $ptkStage2))
            ->assertOk()
            ->assertSee('Due Date / Tanggal Final Approval')
            ->assertSee('2026-12-20 /')
            ->assertSee('2026-12-18')
            ->assertSee('Tanggal Approval Stage 1')
            ->assertSee('2026-12-15 08:30');

        // Case B: Legacy fallback (approved_at terisi, approved_stage2_at NULL)
        $ptkLegacy = $this->makePtk([
            'due_date' => '2026-12-20',
            'approved_stage1_at' => null,
            'approved_stage2_at' => null,
            'approved_at' => '2026-12-17 11:00:00',
        ]);

        $this->actingAs($this->director)->get(route('ptk.show', $ptkLegacy))
            ->assertOk()
            ->assertSee('2026-12-17');

        // Case C: Keduanya NULL -> tampil '-'
        $ptkEmpty = $this->makePtk([
            'status' => PTK::STATUS_IN_PROGRESS,
            'due_date' => '2026-12-20',
            'approved_stage1_at' => null,
            'approved_stage2_at' => null,
            'approved_at' => null,
        ]);

        $this->actingAs($this->director)->get(route('ptk.show', $ptkEmpty))
            ->assertOk()
            ->assertSee('2026-12-20 /')
            ->assertSeeInOrder(['Due Date / Tanggal Final Approval', '2026-12-20 /', '-']);
    }

    public function test_kanban_displays_stage2_and_legacy_fallback_dates(): void
    {
        $this->makePtk([
            'title' => 'Kanban Stage2 PTK',
            'approved_stage2_at' => '2026-12-18 10:00:00',
            'approved_at' => null,
        ]);

        $this->makePtk([
            'title' => 'Kanban Legacy PTK',
            'approved_stage2_at' => null,
            'approved_at' => '2026-12-14 10:00:00',
        ]);

        $this->actingAs($this->director)->get(route('ptk.kanban'))
            ->assertOk()
            ->assertSee('Kanban Stage2 PTK')
            ->assertSee('2026-12-18')
            ->assertSee('Kanban Legacy PTK')
            ->assertSee('2026-12-14');
    }

    public function test_pdf_hash_verification_remains_intact(): void
    {
        $ptk = $this->makePtk([
            'due_date' => '2026-12-20',
            'approved_stage1_at' => '2026-12-15 08:30:00',
            'approved_stage2_at' => '2026-12-18 14:00:00',
            'approved_at' => null,
        ]);

        $expectedHash = hash('sha256', json_encode([
            'id' => $ptk->id,
            'number' => $ptk->number,
            'status' => $ptk->status,
            'due' => $ptk->due_date?->format('Y-m-d'),
            'approved_at' => $ptk->approved_at?->format('c'),
            'updated_at' => $ptk->updated_at?->format('c'),
        ]));

        $this->get(route('verify.show', ['ptk' => $ptk->id, 'hash' => $expectedHash]))
            ->assertOk()
            ->assertViewHas('valid', true);

        $pdfRes = $this->actingAs($this->director)->get(route('exports.pdf', $ptk));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
    }
}
