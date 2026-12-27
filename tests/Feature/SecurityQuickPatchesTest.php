<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\PTK;
use App\Models\PTKAttachment;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SecurityQuickPatchesTest extends TestCase
{
    use RefreshDatabase;

    protected Department $deptQc;

    protected Department $deptHr;

    protected Category $category;

    protected Subcategory $subcategory;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->deptQc = Department::create(['name' => 'QC FLANGE', 'code' => 'QCF']);
        $this->deptHr = Department::create(['name' => 'HR DAN K3', 'code' => 'HR']);
        $this->category = Category::create(['name' => 'Quality']);
        $this->subcategory = Subcategory::create(['category_id' => $this->category->id, 'name' => 'Bocor']);

        $perms = [
            'ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export',
            'ptk.approve', 'ptk.reject',
            'menu.queue', 'menu.recycle', 'menu.audit', 'menu.settings',
        ];

        foreach ($perms as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        Role::firstOrCreate(['name' => 'admin_qc_flange', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'menu.settings']);

        Role::firstOrCreate(['name' => 'admin_hr', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'menu.settings']);

        Role::firstOrCreate(['name' => 'kabag_qc', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'menu.settings', 'ptk.approve', 'ptk.reject', 'menu.queue']);

        Role::firstOrCreate(['name' => 'manager_hr', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'menu.settings', 'ptk.approve', 'ptk.reject', 'menu.queue']);

        Role::firstOrCreate(['name' => 'director', 'guard_name' => 'web'])
            ->syncPermissions(Permission::all());

        Role::firstOrCreate(['name' => 'auditor', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.view', 'ptk.export', 'menu.audit']);
    }

    private function makeUser(string $role, ?Department $dept = null): User
    {
        $user = User::factory()->create(['department_id' => $dept?->id]);
        $user->assignRole($role);

        return $user;
    }

    private function makePtk(User $pic, Department $dept, string $status, string $number): PTK
    {
        return PTK::create([
            'number' => $number,
            'title' => "PTK {$number}",
            'description' => 'Deskripsi test',
            'category_id' => $this->category->id,
            'subcategory_id' => $this->subcategory->id,
            'department_id' => $dept->id,
            'pic_user_id' => $pic->id,
            'created_by' => $pic->id,
            'status' => $status,
            'due_date' => now()->addDays(7),
            'form_date' => now(),
        ]);
    }

    public function test_attachment_destroy_blocks_unauthorized_and_preserves_file_and_record(): void
    {
        Storage::fake('public');

        $adminQc = $this->makeUser('admin_qc_flange', $this->deptQc);
        $adminHr = $this->makeUser('admin_hr', $this->deptHr);
        $auditor = $this->makeUser('auditor');

        $ptkHr = $this->makePtk($adminHr, $this->deptHr, PTK::STATUS_IN_PROGRESS, 'PTK/HR/001');
        $path = "ptk/{$ptkHr->id}/evidence.png";
        Storage::disk('public')->put($path, 'fake-image-content');

        $att = PTKAttachment::create([
            'ptk_id' => $ptkHr->id,
            'path' => $path,
            'original_name' => 'evidence.png',
            'mime' => 'image/png',
        ]);

        // Cross-division admin_qc_flange ditolak (403)
        $this->actingAs($adminQc)
            ->delete(route('ptk.attachment.delete', $att->id))
            ->assertForbidden();

        // Auditor ditolak (403)
        $this->actingAs($auditor)
            ->delete(route('ptk.attachment.delete', $att->id))
            ->assertForbidden();

        Storage::disk('public')->assertExists($path);
        $this->assertDatabaseHas('attachments', ['id' => $att->id]);

        // Pemilik PTK (admin_hr) berhasil menghapus
        $this->actingAs($adminHr)
            ->delete(route('ptk.attachment.delete', $att->id))
            ->assertRedirect(route('ptk.edit', $ptkHr->id));

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('attachments', ['id' => $att->id]);
    }

    public function test_settings_routes_require_menu_settings_permission(): void
    {
        $auditor = $this->makeUser('auditor');
        $director = $this->makeUser('director');

        $this->actingAs($auditor)->get(route('settings.categories'))->assertForbidden();
        $this->actingAs($auditor)->post(route('settings.categories.store'), ['name' => 'Unauthorized'])->assertForbidden();
        $this->actingAs($auditor)->patch(route('settings.categories.update', $this->category), ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($auditor)->delete(route('settings.categories.delete', $this->category))->assertForbidden();

        $this->actingAs($auditor)->post(route('settings.subcategories.store'), ['category_id' => $this->category->id, 'name' => 'X'])->assertForbidden();
        $this->actingAs($auditor)->patch(route('settings.subcategories.update', $this->subcategory), ['category_id' => $this->category->id, 'name' => 'Y'])->assertForbidden();
        $this->actingAs($auditor)->delete(route('settings.subcategories.delete', $this->subcategory))->assertForbidden();

        $this->assertDatabaseMissing('categories', ['name' => 'Unauthorized']);

        // User dengan menu.settings tetap dapat mengakses & mengelola Settings
        $this->actingAs($director)->get(route('settings.categories'))->assertOk();
        $this->actingAs($director)->post(route('settings.categories.store'), ['name' => 'Safety'])->assertRedirect();
        $this->assertDatabaseHas('categories', ['name' => 'Safety']);
    }

    public function test_ptk_import_requires_ptk_create_permission(): void
    {
        $auditor = $this->makeUser('auditor');
        $adminQc = $this->makeUser('admin_qc_flange', $this->deptQc);

        // Tanpa ptk.create mendapat 403
        $this->actingAs($auditor)
            ->post(route('ptk.import'), [])
            ->assertForbidden();

        // Dengan ptk.create lolos otorisasi ke validasi file (tidak mengimport data)
        $this->actingAs($adminQc)
            ->from(route('ptk.index'))
            ->post(route('ptk.import'), [])
            ->assertRedirect(route('ptk.index'))
            ->assertSessionHasErrors(['file']);

        $this->assertDatabaseCount('ptks', 0);
    }

    public function test_approval_and_rejection_enforce_visibility_and_preserve_multistage_workflow(): void
    {
        $adminQc = $this->makeUser('admin_qc_flange', $this->deptQc);
        $adminHr = $this->makeUser('admin_hr', $this->deptHr);
        $kabagQc = $this->makeUser('kabag_qc', $this->deptQc);
        $managerHr = $this->makeUser('manager_hr', $this->deptHr);
        $director = $this->makeUser('director');

        $ptkQc = $this->makePtk($adminQc, $this->deptQc, PTK::STATUS_SUBMITTED, 'PTK/QC/101');
        $ptkHr = $this->makePtk($adminHr, $this->deptHr, PTK::STATUS_SUBMITTED, 'PTK/HR/101');

        // Cross-division approve & reject ditolak (403)
        $this->actingAs($kabagQc)->post(route('ptk.approve', $ptkHr))->assertForbidden();
        $this->actingAs($kabagQc)->post(route('ptk.reject', $ptkHr), ['reason' => 'Cross div'])->assertForbidden();
        $this->actingAs($managerHr)->post(route('ptk.approve', $ptkQc))->assertForbidden();
        $this->actingAs($managerHr)->post(route('ptk.reject', $ptkQc), ['reason' => 'Cross div'])->assertForbidden();

        $this->assertSame(PTK::STATUS_SUBMITTED, $ptkHr->fresh()->status);
        $this->assertSame(PTK::STATUS_SUBMITTED, $ptkQc->fresh()->status);

        // Kabag QC berhasil approve Stage 1 untuk PTK QC -> Waiting Director
        $this->actingAs($kabagQc)->post(route('ptk.approve', $ptkQc))->assertRedirect();
        $ptkQc->refresh();
        $this->assertSame(PTK::STATUS_WAITING_DIRECTOR, $ptkQc->status);
        $this->assertSame($kabagQc->id, $ptkQc->approved_stage1_by);
        $this->assertNotNull($ptkQc->approved_stage1_at);

        // Director berhasil approve Stage 2 -> Completed
        $this->actingAs($director)->post(route('ptk.approve', $ptkQc))->assertRedirect();
        $ptkQc->refresh();
        $this->assertSame(PTK::STATUS_COMPLETED, $ptkQc->status);
        $this->assertSame($director->id, $ptkQc->approved_stage2_by);
        $this->assertNotNull($ptkQc->approved_stage2_at);

        // Manager HR berhasil reject Stage 1 untuk PTK HR -> In Progress
        $this->actingAs($managerHr)->post(route('ptk.reject', $ptkHr), ['reason' => 'Kurang bukti'])->assertRedirect();
        $ptkHr->refresh();
        $this->assertSame(PTK::STATUS_IN_PROGRESS, $ptkHr->status);
        $this->assertSame('stage1', $ptkHr->last_reject_stage);
        $this->assertSame('Kurang bukti', $ptkHr->last_reject_reason);
    }
}
