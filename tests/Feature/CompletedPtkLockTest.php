<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\PTK;
use App\Models\PTKAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CompletedPtkLockTest extends TestCase
{
    use RefreshDatabase;

    protected Department $deptQc;

    protected Department $deptHr;

    protected Category $category;

    protected User $adminQc;

    protected User $adminHr;

    protected User $kabagQc;

    protected User $managerHr;

    protected User $director;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->deptQc = Department::create(['name' => 'QC FLANGE', 'code' => 'QCF']);
        $this->deptHr = Department::create(['name' => 'HR DAN K3', 'code' => 'HR']);
        $this->category = Category::create(['name' => 'Quality']);

        $perms = [
            'ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export',
            'ptk.approve', 'ptk.reject', 'menu.queue', 'menu.recycle', 'menu.audit', 'menu.settings',
        ];
        foreach ($perms as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        Role::firstOrCreate(['name' => 'admin_qc_flange', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export']);

        Role::firstOrCreate(['name' => 'admin_hr', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export']);

        Role::firstOrCreate(['name' => 'kabag_qc', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'ptk.approve', 'ptk.reject', 'menu.queue']);

        Role::firstOrCreate(['name' => 'manager_hr', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'ptk.approve', 'ptk.reject', 'menu.queue']);

        Role::firstOrCreate(['name' => 'director', 'guard_name' => 'web'])
            ->syncPermissions(Permission::all());

        $this->adminQc = User::factory()->create(['department_id' => $this->deptQc->id]);
        $this->adminQc->assignRole('admin_qc_flange');

        $this->adminHr = User::factory()->create(['department_id' => $this->deptHr->id]);
        $this->adminHr->assignRole('admin_hr');

        $this->kabagQc = User::factory()->create(['department_id' => $this->deptQc->id]);
        $this->kabagQc->assignRole('kabag_qc');

        $this->managerHr = User::factory()->create(['department_id' => $this->deptHr->id]);
        $this->managerHr->assignRole('manager_hr');

        $this->director = User::factory()->create(['department_id' => $this->deptQc->id]);
        $this->director->assignRole('director');
    }

    private function makePtk(string $status, string $number, ?User $pic = null, ?Department $dept = null): PTK
    {
        $pic ??= $this->adminQc;
        $dept ??= $this->deptQc;

        return PTK::create([
            'number' => $number,
            'title' => "Judul {$status}",
            'description' => 'Deskripsi asli',
            'category_id' => $this->category->id,
            'department_id' => $dept->id,
            'pic_user_id' => $pic->id,
            'created_by' => $pic->id,
            'status' => $status,
            'due_date' => now()->addDays(7),
            'form_date' => now(),
            'approved_stage1_at' => in_array($status, [PTK::STATUS_WAITING_DIRECTOR, PTK::STATUS_COMPLETED], true) ? now() : null,
            'approved_stage2_at' => $status === PTK::STATUS_COMPLETED ? now() : null,
        ]);
    }

    public function test_ui_hides_edit_and_terkunci_badge_for_locked_statuses_while_keeping_pdf(): void
    {
        $notStarted = $this->makePtk(PTK::STATUS_NOT_STARTED, 'PTK/QC/2026/N01');
        $inProgress = $this->makePtk(PTK::STATUS_IN_PROGRESS, 'PTK/QC/2026/P01');
        $submitted = $this->makePtk(PTK::STATUS_SUBMITTED, 'PTK/QC/2026/S01');
        $waiting = $this->makePtk(PTK::STATUS_WAITING_DIRECTOR, 'PTK/QC/2026/W01');
        $completed = $this->makePtk(PTK::STATUS_COMPLETED, 'PTK/QC/2026/C01');

        $indexRes = $this->actingAs($this->adminQc)->get(route('ptk.index'));
        $indexRes->assertOk()
            ->assertSee(route('ptk.show', $notStarted))
            ->assertSee(route('ptk.show', $inProgress))
            ->assertSee(route('ptk.show', $submitted))
            ->assertSee(route('ptk.show', $waiting))
            ->assertSee(route('ptk.show', $completed))
            ->assertDontSee(route('ptk.edit', $notStarted))
            ->assertDontSee(route('ptk.edit', $inProgress))
            ->assertDontSee(route('ptk.edit', $submitted))
            ->assertDontSee(route('ptk.edit', $waiting))
            ->assertDontSee(route('ptk.edit', $completed))
            ->assertDontSee('Terkunci')
            ->assertDontSee(route('exports.pdf', $completed));

        // Pada halaman Detail PTK, tombol tetap mengikuti status & permission
        $this->actingAs($this->adminQc)->get(route('ptk.show', $inProgress))
            ->assertOk()
            ->assertSee(route('ptk.edit', $inProgress))
            ->assertSee(route('exports.pdf', $inProgress));

        foreach ([$submitted, $waiting, $completed] as $locked) {
            $this->actingAs($this->adminQc)->get(route('ptk.show', $locked))
                ->assertOk()
                ->assertSee(route('exports.pdf', $locked))
                ->assertDontSee(route('ptk.edit', $locked))
                ->assertDontSee(route('ptk.destroy', $locked))
                ->assertDontSee(route('ptk.submit', $locked));
        }
    }

    public function test_backend_locks_edit_update_delete_and_submit_for_submitted_waiting_and_completed(): void
    {
        $notStarted = $this->makePtk(PTK::STATUS_NOT_STARTED, 'PTK/QC/2026/OPEN1');
        $this->actingAs($this->adminQc)->get(route('ptk.edit', $notStarted))->assertOk();

        $lockedPtks = [
            $this->makePtk(PTK::STATUS_SUBMITTED, 'PTK/QC/2026/LOCK-S'),
            $this->makePtk(PTK::STATUS_WAITING_DIRECTOR, 'PTK/QC/2026/LOCK-W'),
            $this->makePtk(PTK::STATUS_COMPLETED, 'PTK/QC/2026/LOCK-C'),
        ];

        foreach ($lockedPtks as $ptk) {
            $payload = [
                'number' => $ptk->number,
                'title' => 'Judul Diubah Paksa',
                'category_id' => $this->category->id,
                'department_id' => $this->deptQc->id,
                'pic_user_id' => $this->adminQc->id,
                'due_date' => now()->addDays(10)->format('Y-m-d'),
                'form_date' => now()->format('Y-m-d'),
            ];

            foreach ([$this->adminQc, $this->kabagQc, $this->managerHr, $this->director] as $user) {
                $this->actingAs($user)->get(route('ptk.edit', $ptk))->assertForbidden();
                $this->actingAs($user)->put(route('ptk.update', $ptk), $payload)->assertForbidden();
                $this->actingAs($user)->patch(route('ptk.update', $ptk), $payload)->assertForbidden();
                $this->actingAs($user)->delete(route('ptk.destroy', $ptk))->assertForbidden();
                $this->actingAs($user)->post(route('ptk.status', $ptk), ['status' => PTK::STATUS_IN_PROGRESS])->assertForbidden();
                $this->actingAs($user)->post(route('ptk.submit', $ptk))->assertForbidden();
            }

            $ptk->refresh();
            $this->assertNotSame('Judul Diubah Paksa', $ptk->title);
            $this->assertNull($ptk->deleted_at);
        }
    }

    public function test_locked_statuses_block_attachment_upload_caption_and_delete(): void
    {
        Storage::fake('public');

        $lockedPtks = [
            $this->makePtk(PTK::STATUS_SUBMITTED, 'PTK/QC/2026/ATT-S'),
            $this->makePtk(PTK::STATUS_WAITING_DIRECTOR, 'PTK/QC/2026/ATT-W'),
            $this->makePtk(PTK::STATUS_COMPLETED, 'PTK/QC/2026/ATT-C'),
        ];

        foreach ($lockedPtks as $ptk) {
            $path = "ptk/{$ptk->id}/locked.png";
            Storage::disk('public')->put($path, 'locked-content');

            $att = PTKAttachment::create([
                'ptk_id' => $ptk->id,
                'path' => $path,
                'original_name' => 'locked.png',
                'mime' => 'image/png',
            ]);

            $this->actingAs($this->adminQc)->put(route('ptk.update', $ptk), [
                'number' => $ptk->number,
                'title' => $ptk->title,
                'category_id' => $this->category->id,
                'department_id' => $this->deptQc->id,
                'pic_user_id' => $this->adminQc->id,
                'due_date' => now()->addDays(10)->format('Y-m-d'),
                'form_date' => now()->format('Y-m-d'),
                'attachments' => [UploadedFile::fake()->image('new.png')],
            ])->assertForbidden();

            $this->actingAs($this->director)->patch(route('attachments.caption', $att->id), ['caption' => 'Ubah'])->assertForbidden();
            $this->actingAs($this->director)->delete(route('ptk.attachment.delete', $att->id))->assertForbidden();

            Storage::disk('public')->assertExists($path);
            $this->assertDatabaseHas('attachments', ['id' => $att->id]);
        }
    }

    public function test_approval_and_rejection_still_work_and_unlock_after_rejection(): void
    {
        $ptkQc = $this->makePtk(PTK::STATUS_SUBMITTED, 'PTK/QC/2026/APP1', $this->adminQc, $this->deptQc);
        $ptkHr = $this->makePtk(PTK::STATUS_SUBMITTED, 'PTK/HR/2026/APP2', $this->adminHr, $this->deptHr);

        // Stage 1 Kabag QC -> Waiting Director
        $this->actingAs($this->kabagQc)->post(route('ptk.approve', $ptkQc))->assertRedirect();
        $this->assertSame(PTK::STATUS_WAITING_DIRECTOR, $ptkQc->fresh()->status);

        // Reject Stage 2 oleh Director -> In Progress, lalu kembali bisa diedit oleh adminQc
        $this->actingAs($this->director)->post(route('ptk.reject', $ptkQc), ['reason' => 'Revisi analisis'])->assertRedirect();
        $ptkQc->refresh();
        $this->assertSame(PTK::STATUS_IN_PROGRESS, $ptkQc->status);
        $this->assertSame('Revisi analisis', $ptkQc->last_reject_reason);
        $this->actingAs($this->adminQc)->get(route('ptk.edit', $ptkQc))->assertOk();

        // Reject Stage 1 oleh Manager HR -> In Progress, lalu kembali bisa diedit oleh adminHr
        $this->actingAs($this->managerHr)->post(route('ptk.reject', $ptkHr), ['reason' => 'Kurang bukti'])->assertRedirect();
        $this->assertSame(PTK::STATUS_IN_PROGRESS, $ptkHr->fresh()->status);
        $this->actingAs($this->adminHr)->get(route('ptk.edit', $ptkHr))->assertOk();

        // Admin HR submit ulang -> Kabag/Manager Stage 1 -> Director Stage 2 hingga Completed
        $this->actingAs($this->adminHr)->post(route('ptk.submit', $ptkHr))->assertRedirect();
        $this->actingAs($this->managerHr)->post(route('ptk.approve', $ptkHr))->assertRedirect();
        $this->actingAs($this->director)->post(route('ptk.approve', $ptkHr))->assertRedirect();
        $this->assertSame(PTK::STATUS_COMPLETED, $ptkHr->fresh()->status);
    }

    public function test_non_regression_pdf_show_audit_and_active_ptk_remain_functional(): void
    {
        $completed = $this->makePtk(PTK::STATUS_COMPLETED, 'PTK/QC/2026/READ');
        $active = $this->makePtk(PTK::STATUS_IN_PROGRESS, 'PTK/QC/2026/ACT');

        $this->actingAs($this->director)->get(route('ptk.show', $completed))->assertOk();
        $pdfRes = $this->actingAs($this->director)->get(route('exports.pdf', $completed));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->actingAs($this->director)->get(route('exports.audits.index'))->assertOk();

        $this->actingAs($this->adminQc)->get(route('ptk.edit', $active))->assertOk();
    }
}
