<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\PTK;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PtkIndexFifoAndDuePriorityTest extends TestCase
{
    use RefreshDatabase;

    protected Department $deptQc;

    protected Department $deptHr;

    protected Category $category;

    protected User $director;

    protected User $adminQc;

    protected User $adminHr;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->deptQc = Department::create(['name' => 'QC FLANGE', 'code' => 'QCF']);
        $this->deptHr = Department::create(['name' => 'HR DAN K3', 'code' => 'HR']);
        $this->category = Category::create(['name' => 'Quality']);

        foreach (['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $rDirector = Role::firstOrCreate(['name' => 'director', 'guard_name' => 'web'])->syncPermissions(Permission::all());
        $rAdminQc = Role::firstOrCreate(['name' => 'admin_qc_flange', 'guard_name' => 'web'])->syncPermissions(Permission::all());
        $rAdminHr = Role::firstOrCreate(['name' => 'admin_hr', 'guard_name' => 'web'])->syncPermissions(Permission::all());

        $this->director = User::factory()->create(['department_id' => $this->deptQc->id]);
        $this->director->assignRole($rDirector);

        $this->adminQc = User::factory()->create(['department_id' => $this->deptQc->id]);
        $this->adminQc->assignRole($rAdminQc);

        $this->adminHr = User::factory()->create(['department_id' => $this->deptHr->id]);
        $this->adminHr->assignRole($rAdminHr);
    }

    private function makePtk(array $overrides = []): PTK
    {
        static $seq = 1;
        $n = $seq++;

        return PTK::create(array_merge([
            'number' => sprintf('PTK/QC/2026/%03d', $n),
            'title' => "PTK Item {$n}",
            'description' => 'Desc',
            'category_id' => $this->category->id,
            'department_id' => $this->deptQc->id,
            'pic_user_id' => $this->adminQc->id,
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_IN_PROGRESS,
            'due_date' => Carbon::today(config('app.timezone'))->addDays(10),
            'form_date' => '2026-12-10',
        ], $overrides));
    }

    public function test_default_sorting_is_fifo_by_form_date_then_number_across_pagination(): void
    {
        // Buat 22 PTK dengan form_date acak + 2 tanggal sama dengan nomor berbeda
        $this->makePtk(['number' => 'PTK/QC/2026/B', 'form_date' => '2026-12-01']);
        $this->makePtk(['number' => 'PTK/QC/2026/A', 'form_date' => '2026-12-01']);
        $this->makePtk(['number' => 'PTK/QC/2026/Z', 'form_date' => '2026-12-20']);

        for ($i = 1; $i <= 19; $i++) {
            $this->makePtk([
                'number' => sprintf('PTK/QC/2026/M%02d', $i),
                'form_date' => '2026-12-10',
            ]);
        }

        // Halaman 1: urutan pertama A (2026-12-01), kedua B (2026-12-01)
        $res1 = $this->actingAs($this->director)->get(route('ptk.index'));
        $res1->assertOk();
        $page1 = $res1->viewData('ptks');
        $this->assertSame('PTK/QC/2026/A', $page1->items()[0]->number);
        $this->assertSame('PTK/QC/2026/B', $page1->items()[1]->number);

        // Halaman 2: berisi PTK ke-21 dan ke-22 (terakhir adalah Z: 2026-12-20)
        $res2 = $this->actingAs($this->director)->get(route('ptk.index', ['page' => 2]));
        $res2->assertOk();
        $page2 = $res2->viewData('ptks');
        $this->assertSame('PTK/QC/2026/Z', $page2->items()[1]->number);
    }

    public function test_due_indicators_render_exact_colors_and_labels(): void
    {
        $today = Carbon::today(config('app.timezone'));

        $this->makePtk(['title' => 'PTK Telat 7', 'due_date' => $today->copy()->subDays(7)]);
        $this->makePtk(['title' => 'PTK Hari Ini', 'due_date' => $today->copy()]);
        $this->makePtk(['title' => 'PTK 4 Hari', 'due_date' => $today->copy()->addDays(4)]);
        $this->makePtk(['title' => 'PTK 14 Hari', 'due_date' => $today->copy()->addDays(14)]);
        $this->makePtk(['title' => 'PTK Tanpa Due', 'due_date' => null]);
        $this->makePtk(['title' => 'PTK Selesai Telat', 'status' => PTK::STATUS_COMPLETED, 'due_date' => $today->copy()->subDays(10)]);

        $res = $this->actingAs($this->director)->get(route('ptk.index'));

        $res->assertOk()
            ->assertSee('bg-red-50 text-red-700', false)
            ->assertSee('Terlambat 7 hari')
            ->assertSee('bg-amber-50 text-amber-700', false)
            ->assertSee('Jatuh tempo hari ini')
            ->assertSee('4 hari lagi')
            ->assertSee('bg-emerald-50 text-emerald-700', false)
            ->assertSee('14 hari lagi')
            ->assertSee('bg-gray-100 text-gray-600', false)
            ->assertSee('Belum ditentukan')
            ->assertSee('Selesai')
            ->assertDontSee('Terlambat 10 hari');
    }

    public function test_due_filters_work_individually_and_in_combination_with_visibility(): void
    {
        $today = Carbon::today(config('app.timezone'));

        $this->makePtk(['title' => 'QC Overdue', 'due_date' => $today->copy()->subDays(3)]);
        $this->makePtk(['title' => 'QC Today', 'due_date' => $today->copy()]);
        $this->makePtk(['title' => 'QC Week', 'due_date' => $today->copy()->addDays(5)]);
        $this->makePtk(['title' => 'QC Later', 'due_date' => $today->copy()->addDays(12)]);
        $this->makePtk(['title' => 'QC None', 'due_date' => null]);
        $this->makePtk(['title' => 'QC Completed', 'status' => PTK::STATUS_COMPLETED, 'due_date' => $today->copy()->subDays(5)]);

        // PTK milik HR (di luar visibility admin_qc_flange)
        $this->makePtk([
            'title' => 'HR Overdue',
            'department_id' => $this->deptHr->id,
            'pic_user_id' => $this->adminHr->id,
            'created_by' => $this->adminHr->id,
            'due_date' => $today->copy()->subDays(2),
        ]);

        $this->actingAs($this->director)->get(route('ptk.index', ['due_filter' => 'overdue']))
            ->assertOk()->assertSee('QC Overdue')->assertSee('HR Overdue')->assertDontSee('QC Completed');

        $this->actingAs($this->director)->get(route('ptk.index', ['due_filter' => 'today']))
            ->assertOk()->assertSee('QC Today')->assertDontSee('QC Overdue');

        $this->actingAs($this->director)->get(route('ptk.index', ['due_filter' => 'week']))
            ->assertOk()->assertSee('QC Week')->assertDontSee('QC Later');

        $this->actingAs($this->director)->get(route('ptk.index', ['due_filter' => 'later']))
            ->assertOk()->assertSee('QC Later')->assertDontSee('QC Week');

        $this->actingAs($this->director)->get(route('ptk.index', ['due_filter' => 'none']))
            ->assertOk()->assertSee('QC None')->assertDontSee('QC Today');

        // Kombinasi due_filter=overdue + status=Completed -> kosong
        $this->actingAs($this->director)->get(route('ptk.index', ['due_filter' => 'overdue', 'status' => PTK::STATUS_COMPLETED]))
            ->assertOk()->assertSee('Belum ada data PTK.');

        // Kombinasi due_filter=overdue + role_filter=admin_qc_flange
        $this->actingAs($this->director)->get(route('ptk.index', ['due_filter' => 'overdue', 'role_filter' => 'admin_qc_flange']))
            ->assertOk()->assertSee('QC Overdue')->assertDontSee('HR Overdue');

        // Visibility admin_qc_flange tidak melihat HR Overdue
        $this->actingAs($this->adminQc)->get(route('ptk.index', ['due_filter' => 'overdue']))
            ->assertOk()->assertSee('QC Overdue')->assertDontSee('HR Overdue');
    }

    public function test_ui_supports_wrapping_titles_clean_index_without_actions_and_responsive_filters(): void
    {
        $longTitle = 'Permintaan Tindakan Koreksi untuk Produk Flange 6 Inch Seri A00 yang Mengalami Kebocoran Uji Tekan';
        $ptk = $this->makePtk(['title' => $longTitle]);

        $res = $this->actingAs($this->director)->get(route('ptk.index'));

        $res->assertOk()
            ->assertSee($longTitle)
            ->assertSee(route('ptk.show', $ptk))
            ->assertDontSee('Aksi</th>', false)
            ->assertDontSee(route('ptk.edit', $ptk))
            ->assertDontSee(route('exports.pdf', $ptk))
            ->assertSee('whitespace-normal break-words', false)
            ->assertSee('grid-cols-1 sm:grid-cols-2 lg:grid-cols-12', false);
    }
}
