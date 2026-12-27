<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\PTK;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OwenIt\Auditing\Models\Audit;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MultiTrialResultsTest extends TestCase
{
    use RefreshDatabase;

    protected Department $deptQc;

    protected Category $category;

    protected User $adminQc;

    protected User $kabagQc;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->deptQc = Department::create(['name' => 'QC FLANGE', 'code' => 'QCF']);
        $this->category = Category::create(['name' => 'Quality']);

        foreach (['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'ptk.approve', 'ptk.reject'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        Role::firstOrCreate(['name' => 'admin_qc_flange', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export']);

        Role::firstOrCreate(['name' => 'kabag_qc', 'guard_name' => 'web'])
            ->syncPermissions(['ptk.create', 'ptk.update', 'ptk.delete', 'ptk.view', 'ptk.export', 'ptk.approve', 'ptk.reject']);

        $this->adminQc = User::factory()->create(['department_id' => $this->deptQc->id]);
        $this->adminQc->assignRole('admin_qc_flange');

        $this->kabagQc = User::factory()->create(['department_id' => $this->deptQc->id]);
        $this->kabagQc->assignRole('kabag_qc');
    }

    private function basePayload(string $number = 'PTK/QC/2026/T01', array $overrides = []): array
    {
        return array_merge([
            'number' => $number,
            'title' => 'PTK Multi Trial',
            'description' => 'Deskripsi test',
            'category_id' => $this->category->id,
            'department_id' => $this->deptQc->id,
            'pic_user_id' => $this->adminQc->id,
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'form_date' => now()->format('Y-m-d'),
        ], $overrides);
    }

    public function test_trial_1_through_5_can_be_stored_updated_and_counted_accurately(): void
    {
        // Store dengan Trial 1
        $this->actingAs($this->adminQc)
            ->post(route('ptk.store'), $this->basePayload('PTK/QC/2026/T01', [
                'action_corrective' => 'Uji coba pertama',
            ]))
            ->assertRedirect(route('ptk.index'));

        $ptk = PTK::firstOrFail();
        $this->assertSame(1, $ptk->trialCount());
        $this->assertSame([1 => 'Uji coba pertama'], $ptk->trialResults());

        // Update dengan Trial 1..5
        $this->actingAs($this->adminQc)
            ->put(route('ptk.update', $ptk), $this->basePayload($ptk->number, [
                'action_corrective' => 'Percobaan 1',
                'action_corrective_2' => 'Percobaan 2',
                'action_corrective_3' => 'Percobaan 3',
                'action_corrective_4' => 'Percobaan 4',
                'action_corrective_5' => 'Percobaan 5',
            ]))
            ->assertRedirect();

        $ptk->refresh();
        $this->assertSame(5, $ptk->trialCount());
        $this->assertSame([
            1 => 'Percobaan 1',
            2 => 'Percobaan 2',
            3 => 'Percobaan 3',
            4 => 'Percobaan 4',
            5 => 'Percobaan 5',
        ], $ptk->trialResults());
    }

    public function test_null_empty_and_whitespace_trials_are_not_counted(): void
    {
        $ptk = PTK::create(array_merge($this->basePayload('PTK/QC/2026/WS'), [
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_IN_PROGRESS,
            'action_corrective' => 'Hasil 1 valid',
            'action_corrective_2' => "   \n\t  ",
            'action_corrective_3' => '',
            'action_corrective_4' => null,
            'action_corrective_5' => null,
        ]));

        $this->assertSame(1, $ptk->trialCount());
        $this->assertSame([1 => 'Hasil 1 valid'], $ptk->trialResults());
    }

    public function test_sequential_validation_blocks_skipping_a_trial_number(): void
    {
        $ptk = PTK::create(array_merge($this->basePayload('PTK/QC/2026/SEQ'), [
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_IN_PROGRESS,
            'action_corrective' => 'Uji 1',
        ]));

        // Uji Coba 3 tanpa Uji Coba 2 ditolak
        $this->actingAs($this->adminQc)
            ->from(route('ptk.edit', $ptk))
            ->put(route('ptk.update', $ptk), $this->basePayload($ptk->number, [
                'action_corrective' => 'Uji 1',
                'action_corrective_3' => 'Melompat ke 3',
            ]))
            ->assertRedirect(route('ptk.edit', $ptk))
            ->assertSessionHasErrors(['action_corrective_3']);

        // Uji Coba 4 tanpa Uji Coba 3 ditolak
        $this->actingAs($this->adminQc)
            ->put(route('ptk.update', $ptk), $this->basePayload($ptk->number, [
                'action_corrective' => 'Uji 1',
                'action_corrective_2' => 'Uji 2',
                'action_corrective_4' => 'Melompat ke 4',
            ]))
            ->assertSessionHasErrors(['action_corrective_4']);

        // Uji Coba 5 tanpa Uji Coba 4 ditolak
        $this->actingAs($this->adminQc)
            ->put(route('ptk.update', $ptk), $this->basePayload($ptk->number, [
                'action_corrective' => 'Uji 1',
                'action_corrective_2' => 'Uji 2',
                'action_corrective_3' => 'Uji 3',
                'action_corrective_5' => 'Melompat ke 5',
            ]))
            ->assertSessionHasErrors(['action_corrective_5']);
    }

    public function test_audit_trail_records_multi_trial_changes_and_respects_record_lock(): void
    {
        \Illuminate\Support\Facades\Config::set('audit.console', true);

        $ptk = PTK::create(array_merge($this->basePayload('PTK/QC/2026/AUD'), [
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_NOT_STARTED,
            'action_corrective' => 'Awal',
        ]));

        // Update pada Not Started berhasil & tercatat di Audit Log
        $this->actingAs($this->adminQc)
            ->put(route('ptk.update', $ptk), $this->basePayload($ptk->number, [
                'action_corrective' => 'Awal',
                'action_corrective_2' => 'Uji Coba Kedua',
            ]))
            ->assertRedirect();

        $audit = Audit::where('auditable_type', PTK::class)
            ->where('auditable_id', $ptk->id)
            ->where('event', 'updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame('Uji Coba Kedua', $audit->new_values['action_corrective_2'] ?? null);

        // Record lock tetap menolak update pada Submitted, Waiting Director, dan Completed
        foreach ([PTK::STATUS_SUBMITTED, PTK::STATUS_WAITING_DIRECTOR, PTK::STATUS_COMPLETED] as $lockedStatus) {
            $ptk->update(['status' => $lockedStatus]);
            $this->actingAs($this->adminQc)
                ->put(route('ptk.update', $ptk), $this->basePayload($ptk->number, [
                    'action_corrective' => 'Awal',
                    'action_corrective_2' => 'Uji Coba Kedua',
                    'action_corrective_3' => 'Ubah paksa',
                ]))
                ->assertForbidden();
        }
    }

    public function test_edit_form_renders_progressive_multi_trial_inputs_and_alpine_state(): void
    {
        // 1 percobaan -> visibleTrials: 1, tombol tambah tampil
        $ptk1 = PTK::create(array_merge($this->basePayload('PTK/QC/2026/UI1'), [
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_IN_PROGRESS,
            'action_corrective' => 'Isi percobaan 1',
        ]));

        $this->actingAs($this->adminQc)->get(route('ptk.edit', $ptk1))
            ->assertOk()
            ->assertSee('visibleTrials: 1', false)
            ->assertSee('4. Hasil Uji Coba 1')
            ->assertSee('Isi percobaan 1')
            ->assertSee('name="action_corrective"', false)
            ->assertSee('name="action_corrective_2"', false)
            ->assertSee('name="action_corrective_5"', false)
            ->assertDontSee('name="action_corrective_6"', false)
            ->assertDontSee('4. Hasil Uji Coba 6')
            ->assertSee('+ Tambah Baris Uji Coba ke-');

        // 3 percobaan -> visibleTrials: 3, isi 1..3 tampil terpisah
        $ptk3 = PTK::create(array_merge($this->basePayload('PTK/QC/2026/UI3'), [
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_IN_PROGRESS,
            'action_corrective' => 'Isi A',
            'action_corrective_2' => 'Isi B',
            'action_corrective_3' => 'Isi C',
        ]));

        $this->actingAs($this->adminQc)->get(route('ptk.edit', $ptk3))
            ->assertOk()
            ->assertSee('visibleTrials: 3', false)
            ->assertSee('Isi A')
            ->assertSee('Isi B')
            ->assertSee('Isi C');

        // 5 percobaan -> visibleTrials: 5, tombol tambah disembunyikan via visibleTrials < 5
        $ptk5 = PTK::create(array_merge($this->basePayload('PTK/QC/2026/UI5'), [
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_IN_PROGRESS,
            'action_corrective' => 'T1',
            'action_corrective_2' => 'T2',
            'action_corrective_3' => 'T3',
            'action_corrective_4' => 'T4',
            'action_corrective_5' => 'T5',
        ]));

        $this->actingAs($this->adminQc)->get(route('ptk.edit', $ptk5))
            ->assertOk()
            ->assertSee('visibleTrials: 5', false)
            ->assertSee('x-show="visibleTrials < 5"', false)
            ->assertSee('T5');
    }

    public function test_detail_and_index_display_trial_counter_only_when_more_than_one(): void
    {
        // 1 percobaan (plus whitespace di kolom 2) -> counter tidak tampil
        $ptk1 = PTK::create(array_merge($this->basePayload('PTK/QC/2026/CNT1'), [
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_IN_PROGRESS,
            'action_corrective' => 'Uji 1',
            'action_corrective_2' => '   ',
        ]));

        $this->actingAs($this->adminQc)->get(route('ptk.show', $ptk1))
            ->assertOk()
            ->assertDontSee('X Uji Coba');

        $this->actingAs($this->adminQc)->get(route('ptk.index'))
            ->assertOk()
            ->assertDontSee('X Uji Coba');

        // Uji 2..5 percobaan pada Detail & Index
        $fields = [
            2 => 'action_corrective_2',
            3 => 'action_corrective_3',
            4 => 'action_corrective_4',
            5 => 'action_corrective_5',
        ];

        $data = [
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_SUBMITTED,
            'action_corrective' => 'Uji 1',
        ];

        foreach ($fields as $count => $col) {
            $data[$col] = "Uji {$count}";
            $ptk = PTK::create(array_merge($this->basePayload("PTK/QC/2026/CNT{$count}"), $data));

            $this->actingAs($this->adminQc)->get(route('ptk.show', $ptk))
                ->assertOk()
                ->assertSee("{$count}X Uji Coba");

            $this->actingAs($this->adminQc)->get(route('ptk.index'))
                ->assertOk()
                ->assertSee('Submitted')
                ->assertSee("{$count}X Uji Coba")
                ->assertDontSee(route('ptk.edit', $ptk))
                ->assertDontSee(route('exports.pdf', $ptk));
        }
    }

    public function test_detail_and_pdf_render_separated_trial_results_with_html_escaping(): void
    {
        // 1 percobaan (termasuk whitespace di kolom 2) + HTML tag + multiline
        $ptk1 = PTK::create(array_merge($this->basePayload('PTK/QC/2026/SEP1'), [
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_COMPLETED,
            'action_corrective' => "Baris 1 <script>alert(1)</script>\nBaris 2",
            'action_corrective_2' => '   ',
        ]));

        $this->actingAs($this->adminQc)->get(route('ptk.show', $ptk1))
            ->assertOk()
            ->assertSee('4. Hasil Uji Coba')
            ->assertSee('Uji Coba ke-1')
            ->assertDontSee('Uji Coba ke-2')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('<br />', false);

        $pdfHtml1 = view('exports.ptk_pdf', ['ptk' => $ptk1, 'docHash' => 'h', 'verifyUrl' => 'u'])->render();
        $this->assertStringContainsString('4) HASIL UJI COBA', $pdfHtml1);
        $this->assertStringContainsString('Uji Coba ke-1', $pdfHtml1);
        $this->assertStringNotContainsString('Uji Coba ke-2', $pdfHtml1);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $pdfHtml1);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $pdfHtml1);

        // 5 percobaan berurutan pada Detail & PDF + generate PDF biner
        $ptk5 = PTK::create(array_merge($this->basePayload('PTK/QC/2026/SEP5'), [
            'created_by' => $this->adminQc->id,
            'status' => PTK::STATUS_COMPLETED,
            'action_corrective' => 'Hasil Satu',
            'action_corrective_2' => 'Hasil Dua',
            'action_corrective_3' => 'Hasil Tiga',
            'action_corrective_4' => 'Hasil Empat',
            'action_corrective_5' => 'Hasil Lima',
        ]));

        $this->actingAs($this->adminQc)->get(route('ptk.show', $ptk5))
            ->assertOk()
            ->assertSee('5X Uji Coba')
            ->assertSeeInOrder([
                'Uji Coba ke-1', 'Hasil Satu',
                'Uji Coba ke-2', 'Hasil Dua',
                'Uji Coba ke-3', 'Hasil Tiga',
                'Uji Coba ke-4', 'Hasil Empat',
                'Uji Coba ke-5', 'Hasil Lima',
            ]);

        $pdfHtml5 = view('exports.ptk_pdf', ['ptk' => $ptk5, 'docHash' => 'h', 'verifyUrl' => 'u'])->render();
        $this->assertStringContainsString('Uji Coba ke-1', $pdfHtml5);
        $this->assertStringContainsString('Uji Coba ke-5', $pdfHtml5);
        $this->assertStringContainsString('Hasil Lima', $pdfHtml5);

        $pdfRes = $this->actingAs($this->adminQc)->get(route('exports.pdf', $ptk5));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
    }
}
