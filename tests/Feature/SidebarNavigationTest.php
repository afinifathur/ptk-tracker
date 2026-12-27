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

class SidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected Department $deptQc;

    protected Department $deptHr;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->deptQc = Department::create(['name' => 'QC FLANGE', 'code' => 'QCF']);
        $this->deptHr = Department::create(['name' => 'HR DAN K3', 'code' => 'HR']);
        $this->category = Category::create(['name' => 'Kualitas']);

        $perms = [
            'ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export',
            'ptk.approve', 'ptk.reject',
            'menu.queue', 'menu.recycle', 'menu.audit', 'menu.settings',
        ];

        foreach ($perms as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        Role::firstOrCreate(['name' => 'admin_qc', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'menu.settings', 'menu.queue', 'menu.recycle', 'menu.audit']);

        Role::firstOrCreate(['name' => 'admin_qc_flange', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'menu.settings', 'menu.queue', 'menu.recycle', 'menu.audit']);

        Role::firstOrCreate(['name' => 'admin_hr', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'menu.settings', 'menu.queue', 'menu.recycle', 'menu.audit']);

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
        $user = User::factory()->create([
            'department_id' => $dept?->id,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function makePtk(User $pic, Department $dept, string $status, string $number, array $extra = []): PTK
    {
        return PTK::create(array_merge([
            'number' => $number,
            'title' => "PTK {$number}",
            'description' => 'Deskripsi test',
            'category_id' => $this->category->id,
            'department_id' => $dept->id,
            'pic_user_id' => $pic->id,
            'created_by' => $pic->id,
            'status' => $status,
            'due_date' => now()->addDays(7),
            'form_date' => now(),
        ], $extra));
    }

    public function test_sidebar_contains_collapse_mobile_drawer_and_light_mode_only(): void
    {
        $director = $this->makeUser('director');

        $response = $this->actingAs($director)->get(route('ptk.index'));

        $response->assertOk()
            ->assertSee('sidebarCollapsed')
            ->assertSee('mobileOpen')
            ->assertDontSee('toggleTheme()')
            ->assertDontSee("localStorage.getItem('theme')", false)
            ->assertDontSee('Dark Mode')
            ->assertDontSee('Light Mode')
            ->assertSee('w-[260px]')
            ->assertSee('md:w-[72px]', false)
            ->assertSee($director->name)
            ->assertSee('Logout');
    }

    public function test_all_director_accessible_routes_load_with_active_state(): void
    {
        $director = $this->makeUser('director');

        $routes = [
            'ptk.index',
            'ptk.kanban',
            'ptk.queue',
            'exports.range.form',
            'exports.audits.index',
            'settings.categories',
            'ptk.recycle',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($director)->get(route($routeName));
            $response->assertOk();
            $response->assertSee('bg-blue-50 text-blue-600', false);
        }
    }

    public function test_approval_menu_visible_for_kabag_manager_director_and_hidden_for_non_approvers(): void
    {
        foreach (['kabag_qc', 'manager_hr', 'director'] as $approverRole) {
            $user = $this->makeUser($approverRole, $this->deptQc);
            $this->actingAs($user)->get(route('exports.range.form'))
                ->assertOk()
                ->assertSee('Antrian Persetujuan')
                ->assertSee('Settings');
        }

        // admin_qc dan admin_qc_flange tidak punya ptk.approve -> tidak melihat Antrian Persetujuan
        foreach (['admin_qc', 'admin_qc_flange'] as $adminRole) {
            $admin = $this->makeUser($adminRole, $this->deptQc);
            $this->actingAs($admin)->get(route('exports.range.form'))
                ->assertOk()
                ->assertSee('Daftar PTK')
                ->assertSee('New PTK')
                ->assertDontSee('Antrian Persetujuan');
        }

        // auditor tidak melihat Antrian Persetujuan atau Settings
        $auditor = $this->makeUser('auditor');
        $this->actingAs($auditor)->get(route('exports.range.form'))
            ->assertOk()
            ->assertSee('Audit Log')
            ->assertDontSee('New PTK')
            ->assertDontSee('Antrian Persetujuan')
            ->assertDontSee('Settings')
            ->assertDontSee('Recycle Bin');
    }

    public function test_approval_queue_badge_excludes_trashed_already_approved_and_out_of_scope_ptks(): void
    {
        $adminQc = $this->makeUser('admin_qc_flange', $this->deptQc);
        $adminHr = $this->makeUser('admin_hr', $this->deptHr);
        $kabagQc = $this->makeUser('kabag_qc', $this->deptQc);
        $managerHr = $this->makeUser('manager_hr', $this->deptHr);
        $director = $this->makeUser('director');

        // 2 Submitted valid untuk QC
        $this->makePtk($adminQc, $this->deptQc, PTK::STATUS_SUBMITTED, 'PTK/QC/2026/01');
        $this->makePtk($adminQc, $this->deptQc, PTK::STATUS_SUBMITTED, 'PTK/QC/2026/02');
        // 1 Submitted soft-deleted (tidak dihitung)
        $trashed = $this->makePtk($adminQc, $this->deptQc, PTK::STATUS_SUBMITTED, 'PTK/QC/2026/DEL');
        $trashed->delete();
        // 1 Submitted sudah punya approved_stage1_at (tidak dihitung)
        $this->makePtk($adminQc, $this->deptQc, PTK::STATUS_SUBMITTED, 'PTK/QC/2026/S1DONE', [
            'approved_stage1_at' => now(),
        ]);

        // 1 Submitted untuk HR
        $this->makePtk($adminHr, $this->deptHr, PTK::STATUS_SUBMITTED, 'PTK/HR/2026/01');

        // 1 Waiting Director valid + 1 sudah punya approved_stage2_at
        $this->makePtk($adminQc, $this->deptQc, PTK::STATUS_WAITING_DIRECTOR, 'PTK/QC/2026/03');
        $this->makePtk($adminQc, $this->deptQc, PTK::STATUS_WAITING_DIRECTOR, 'PTK/QC/2026/S2DONE', [
            'approved_stage2_at' => now(),
        ]);

        $this->actingAs($kabagQc)->get(route('exports.range.form'))
            ->assertOk()
            ->assertSeeInOrder(['Antrian Persetujuan', 'bg-red-600 shrink-0', '2'], false);

        $this->actingAs($managerHr)->get(route('exports.range.form'))
            ->assertOk()
            ->assertSeeInOrder(['Antrian Persetujuan', 'bg-red-600 shrink-0', '1'], false);

        $this->actingAs($director)->get(route('exports.range.form'))
            ->assertOk()
            ->assertSeeInOrder(['Antrian Persetujuan', 'bg-red-600 shrink-0', '1'], false);
    }

    public function test_approval_queue_menu_stays_visible_when_badge_is_zero(): void
    {
        $kabagQc = $this->makeUser('kabag_qc', $this->deptQc);

        $this->actingAs($kabagQc)->get(route('exports.range.form'))
            ->assertOk()
            ->assertSee('Antrian Persetujuan')
            ->assertDontSee('bg-red-600 shrink-0', false);
    }
}
