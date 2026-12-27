<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\PTK;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class RangeReportAndPdfTest extends TestCase
{
    private function director(): User
    {
        return User::role('director')->firstOrFail();
    }

    public function test_range_form_displays_complete_status_filter_options(): void
    {
        $response = $this->actingAs($this->director())
            ->get(route('exports.range.form'));

        $response->assertOk()
            ->assertSee('Semua Status')
            ->assertSee('value="Not Started"', false)
            ->assertSee('value="In Progress"', false)
            ->assertSee('value="Submitted"', false)
            ->assertSee('value="Waiting Director"', false)
            ->assertSee('value="Completed"', false)
            ->assertSee('value="Overdue"', false);
    }

    public function test_range_report_displays_total_ptk_date_columns_and_deterministic_top_3(): void
    {
        $response = $this->actingAs($this->director())
            ->post(route('exports.range.report'), []);

        $response->assertOk()
            ->assertSee('Total PTK: 45')
            ->assertSee('<th>Tanggal Form</th>', false)
            ->assertSee('<th>Tanggal Dibuat</th>', false)
            ->assertSee('target="_blank"', false)
            ->assertSeeInOrder(['Quality', '43 PTK', 'Delivery', '1 PTK', 'Safety', '1 PTK']);
    }

    public function test_range_report_filters_submitted_and_updates_top_3(): void
    {
        $response = $this->actingAs($this->director())
            ->post(route('exports.range.report'), [
                'status' => PTK::STATUS_SUBMITTED,
            ]);

        $response->assertOk()
            ->assertSee('Total PTK: 3');

        $items = $response->viewData('items');
        $this->assertCount(3, $items);
        $this->assertTrue($items->every(fn ($p) => $p->status === PTK::STATUS_SUBMITTED));

        $this->assertSame(3, $response->viewData('topCategories')->sum('total'));
        $this->assertSame(3, $response->viewData('topDepartments')->sum('total'));
        $this->assertLessThanOrEqual(3, $response->viewData('topSubcategories')->sum('total'));
    }

    public function test_range_report_filters_waiting_director_and_updates_top_3(): void
    {
        $response = $this->actingAs($this->director())
            ->post(route('exports.range.report'), [
                'status' => PTK::STATUS_WAITING_DIRECTOR,
            ]);

        $response->assertOk()
            ->assertSee('Total PTK: 1');

        $items = $response->viewData('items');
        $this->assertCount(1, $items);
        $this->assertSame(PTK::STATUS_WAITING_DIRECTOR, $items->first()->status);
    }

    public function test_range_report_filters_completed_and_overdue_consistently(): void
    {
        $completedRes = $this->actingAs($this->director())
            ->post(route('exports.range.report'), [
                'status' => PTK::STATUS_COMPLETED,
            ]);

        $completedRes->assertOk()
            ->assertSee('Total PTK: 30');
        $completedItems = $completedRes->viewData('items');
        $this->assertCount(30, $completedItems);
        $this->assertTrue($completedItems->every(fn ($p) => $p->status === PTK::STATUS_COMPLETED));

        $overdueRes = $this->actingAs($this->director())
            ->post(route('exports.range.report'), [
                'status' => 'Overdue',
            ]);

        $overdueRes->assertOk();
        $overdueItems = $overdueRes->viewData('items');
        $expectedOverdueCount = PTK::where('status', '!=', PTK::STATUS_COMPLETED)
            ->whereDate('due_date', '<', Carbon::today())
            ->count();

        $this->assertCount($expectedOverdueCount, $overdueItems);
        $overdueRes->assertSee("Total PTK: {$expectedOverdueCount}");
    }

    public function test_range_report_date_and_entity_filters_affect_top_3(): void
    {
        $dept = Department::where('name', 'COR FLANGE')->firstOrFail();
        $cat = Category::where('name', 'Quality')->firstOrFail();

        $response = $this->actingAs($this->director())
            ->post(route('exports.range.report'), [
                'start' => '2025-10-01',
                'end' => '2025-12-31',
                'department_id' => $dept->id,
                'category_id' => $cat->id,
            ]);

        $response->assertOk();

        $topDepts = $response->viewData('topDepartments');
        $this->assertCount(1, $topDepts);
        $this->assertSame('COR FLANGE', $topDepts->first()['name']);
    }

    public function test_range_report_shows_zero_total_and_empty_state_when_no_data_matches(): void
    {
        $response = $this->actingAs($this->director())
            ->post(route('exports.range.report'), [
                'start' => '1990-01-01',
                'end' => '1990-01-31',
            ]);

        $response->assertOk()
            ->assertSee('Total PTK: 0')
            ->assertSee('Tidak ada data untuk filter laporan ini.');
    }

    public function test_range_pdf_renders_landscape_corporate_report_summary_top3_signature_and_streams_inline(): void
    {
        $director = $this->director();
        $items = PTK::with(['department', 'pic', 'category', 'subcategory'])
            ->orderBy('form_date', 'desc')
            ->get();

        $html = view('exports.range_pdf', [
            'items' => $items,
            'start' => '2025-09-01',
            'end' => '2026-01-31',
            'authorName' => $director->name,
            'authorRole' => 'DIRECTOR',
        ])->render();

        $this->assertStringContainsString('size: A4 landscape;', $html);
        $this->assertStringContainsString('PT Peroni Karya Sentra', $html);
        $this->assertStringContainsString('LAPORAN PERIODE PTK', $html);
        $this->assertStringContainsString('Corrective Action Report', $html);
        $this->assertStringContainsString('Executive Summary', $html);
        $this->assertStringContainsString('Top 3 Analysis', $html);
        $this->assertStringContainsString('>No.</th>', $html);
        $this->assertStringContainsString('>Nomor PTK</th>', $html);
        $this->assertStringContainsString('>Tanggal Form</th>', $html);
        $this->assertStringContainsString('>PIC</th>', $html);
        $this->assertStringContainsString('>Due Date</th>', $html);
        $this->assertStringContainsString('Disusun oleh,', $html);
        $this->assertSame(1, substr_count($html, 'Disusun oleh,'));
        $this->assertStringContainsString($director->name, $html);
        $this->assertStringContainsString('DIRECTOR', $html);

        // Empty state PDF render
        $emptyHtml = view('exports.range_pdf', [
            'items' => collect(),
            'start' => '1990-01-01',
            'end' => '1990-01-31',
            'authorName' => $director->name,
            'authorRole' => 'DIRECTOR',
        ])->render();
        $this->assertStringContainsString('Tidak ada data untuk filter ini.', $emptyHtml);
        $this->assertStringContainsString('Disusun oleh,', $emptyHtml);

        // Multi-page & filtered PDF HTTP checks
        $fullPdfRes = $this->actingAs($director)->post(route('exports.range.pdf'), []);
        $fullPdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $fullPdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline', (string) $fullPdfRes->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $fullPdfRes->getContent());

        foreach ([PTK::STATUS_SUBMITTED, PTK::STATUS_WAITING_DIRECTOR] as $status) {
            $pdfRes = $this->actingAs($director)
                ->post(route('exports.range.pdf'), ['status' => $status]);

            $pdfRes->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
            $this->assertStringStartsWith('inline', (string) $pdfRes->headers->get('Content-Disposition'));

            $excelRes = $this->actingAs($director)
                ->post(route('exports.range.excel'), ['status' => $status]);

            $excelRes->assertOk();
            $this->assertStringContainsString('.xlsx', (string) $excelRes->headers->get('Content-Disposition'));
        }
    }

    public function test_reversed_date_range_fails_validation_on_report_pdf_and_excel(): void
    {
        $payload = [
            'start' => '2025-12-31',
            'end' => '2025-10-01',
        ];

        $this->actingAs($this->director())
            ->from(route('exports.range.form'))
            ->post(route('exports.range.report'), $payload)
            ->assertRedirect(route('exports.range.form'))
            ->assertSessionHasErrors(['end']);

        $this->actingAs($this->director())
            ->post(route('exports.range.pdf'), $payload)
            ->assertSessionHasErrors(['end']);

        $this->actingAs($this->director())
            ->post(route('exports.range.excel'), $payload)
            ->assertSessionHasErrors(['end']);
    }

    public function test_range_report_respects_user_visibility_scope_with_total_and_status_filter(): void
    {
        $managerHr = User::role('manager_hr')->firstOrFail();

        $response = $this->actingAs($managerHr)
            ->post(route('exports.range.report'), []);

        $expectedCount = PTK::visibleTo($managerHr)->count();

        $response->assertOk()
            ->assertSee("Total PTK: {$expectedCount}");

        $this->assertCount($expectedCount, $response->viewData('items'));
    }
}
