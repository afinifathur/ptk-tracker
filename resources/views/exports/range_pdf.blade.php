<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Laporan Periode PTK</title>
  <style>
    @page {
      size: A4 landscape;
      margin: 12mm 12mm 16mm 12mm;
    }

    body {
      font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
      font-size: 9.5px;
      line-height: 1.35;
      color: #1e293b;
      background: #ffffff;
      margin: 0;
      padding: 0;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    .mb-8 { margin-bottom: 8px; }
    .mb-10 { margin-bottom: 10px; }

    /* Header */
    .header-table td {
      border: 0;
      vertical-align: top;
      padding: 0;
    }
    .company-name {
      font-size: 11px;
      font-weight: 700;
      color: #1d4ed8;
      letter-spacing: 0.4px;
      text-transform: uppercase;
      margin-bottom: 2px;
    }
    .doc-title {
      font-size: 16px;
      font-weight: 700;
      color: #0f172a;
      margin: 0;
    }
    .doc-subtitle {
      font-size: 10px;
      color: #64748b;
      margin-top: 2px;
    }
    .meta-box {
      text-align: right;
      font-size: 9px;
      color: #334155;
      line-height: 1.45;
    }
    .divider {
      border-top: 2px solid #1d4ed8;
      margin: 6px 0 8px 0;
    }

    /* Filter strip */
    .filter-table {
      margin-bottom: 8px;
    }
    .filter-table td {
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      padding: 4px 7px;
      font-size: 8.8px;
      color: #334155;
    }
    .filter-label {
      color: #64748b;
      font-weight: 700;
    }

    /* Executive Summary */
    .section-title {
      font-size: 9.5px;
      font-weight: 700;
      color: #1e3a8a;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin: 0 0 4px 0;
    }
    .summary-table td {
      border: 1px solid #cbd5e1;
      padding: 5px 6px;
      text-align: center;
      width: 14.28%;
    }
    .summary-label {
      font-size: 8px;
      color: #64748b;
      text-transform: uppercase;
      display: block;
      margin-bottom: 2px;
    }
    .summary-val {
      font-size: 12px;
      font-weight: 700;
      color: #0f172a;
    }
    .summary-val-blue { color: #1d4ed8; }
    .summary-val-green { color: #15803d; }
    .summary-val-red { color: #b91c1c; }

    /* Top 3 Analysis */
    .top3-table td.top3-cell {
      border: 1px solid #cbd5e1;
      padding: 5px 8px;
      vertical-align: top;
      width: 33.33%;
      background: #ffffff;
    }
    .top3-head {
      font-size: 8.8px;
      font-weight: 700;
      color: #1e3a8a;
      border-bottom: 1px solid #e2e8f0;
      padding-bottom: 3px;
      margin-bottom: 4px;
    }
    .top3-row {
      width: 100%;
      border: 0;
    }
    .top3-row td {
      border: 0;
      padding: 1.5px 0;
      font-size: 8.5px;
    }
    .top3-count {
      text-align: right;
      font-weight: 700;
      color: #0f172a;
      white-space: nowrap;
    }
    .muted { color: #64748b; }

    /* Detail Table */
    .detail-table thead {
      display: table-header-group;
    }
    .detail-table th {
      background: #1e3a8a;
      color: #ffffff;
      border: 1px solid #1e3a8a;
      padding: 5px 5px;
      font-size: 8.5px;
      font-weight: 700;
      text-align: left;
      white-space: nowrap;
    }
    .detail-table td {
      border: 1px solid #cbd5e1;
      padding: 4.5px 5px;
      font-size: 8.5px;
      vertical-align: top;
      word-wrap: break-word;
    }
    .detail-table tbody tr:nth-child(even) {
      background: #f8fafc;
    }
    .detail-table tbody tr {
      page-break-inside: avoid;
    }
    .text-center { text-align: center; }
    .nowrap { white-space: nowrap; }

    .badge {
      display: inline-block;
      padding: 1px 5px;
      border-radius: 3px;
      font-size: 7.8px;
      font-weight: 700;
      border: 1px solid #cbd5e1;
      background: #f1f5f9;
      color: #334155;
      white-space: nowrap;
    }
    .badge-completed { background: #dcfce7; border-color: #bbf7d0; color: #166534; }
    .badge-progress  { background: #fef9c3; border-color: #fde68a; color: #854d0e; }
    .badge-submitted { background: #dbeafe; border-color: #bfdbfe; color: #1e40af; }
    .badge-director  { background: #ede9fe; border-color: #ddd6fe; color: #5b21b6; }
    .due-overdue     { color: #b91c1c; font-weight: 700; }

    /* Signature */
    .signature-wrap {
      margin-top: 14px;
      page-break-inside: avoid;
    }
    .signature-table td {
      border: 0;
      padding: 0;
      vertical-align: top;
    }
    .signature-box {
      width: 220px;
      text-align: left;
      font-size: 9px;
      color: #1e293b;
    }
    .signature-space {
      height: 44px;
      border-bottom: 1px solid #94a3b8;
      margin: 6px 0 4px 0;
    }

    /* Fixed Footer */
    .pdf-footer {
      position: fixed;
      bottom: -10mm;
      left: 0;
      right: 0;
      border-top: 1px solid #cbd5e1;
      padding-top: 3px;
      font-size: 8px;
      color: #64748b;
    }
  </style>
</head>
<body>
  @php
    $metaStart = $start ?? ($data['start'] ?? null);
    $metaEnd   = $end   ?? ($data['end']   ?? null);

    $catLabel  = $category_name    ?? 'Semua';
    $subLabel  = $subcategory_name ?? 'Semua';
    $depLabel  = $department_name  ?? 'Semua';
    $stsLabel  = $status_label     ?? 'Semua';

    $tz        = config('app.timezone');
    $today     = \Carbon\Carbon::today($tz);
    $printed   = $printedAt ?? now($tz);
    $printStr  = $printed->format('d M Y H:i');
    $printDate = $printed->format('d M Y');

    $summary = $summary ?? [
        'total'            => $items->count(),
        'not_started'      => $items->where('status', 'Not Started')->count(),
        'in_progress'      => $items->where('status', 'In Progress')->count(),
        'submitted'        => $items->where('status', 'Submitted')->count(),
        'waiting_director' => $items->where('status', 'Waiting Director')->count(),
        'completed'        => $items->where('status', 'Completed')->count(),
        'overdue'          => $items->filter(fn ($p) => $p->status !== 'Completed' && $p->due_date && $p->due_date->copy()->timezone($tz)->startOfDay()->lt($today))->count(),
    ];

    $topCategories    = $topCategories    ?? collect();
    $topDepartments   = $topDepartments   ?? collect();
    $topSubcategories = $topSubcategories ?? collect();

    $authorName = $authorName ?? (auth()->user()?->name ?: 'Pengguna Sistem');
    $authorRole = $authorRole ?? 'Pengguna';
  @endphp

  {{-- FIXED FOOTER --}}
  <div class="pdf-footer">
    Laporan Periode PTK | Dicetak {{ $printStr }}
  </div>

  {{-- HEADER PERUSAHAAN & JUDUL --}}
  <table class="header-table">
    <tr>
      <td style="width: 60%;">
        <div class="company-name">PT Peroni Karya Sentra</div>
        <h1 class="doc-title">LAPORAN PERIODE PTK</h1>
        <div class="doc-subtitle">Corrective Action Report</div>
      </td>
      <td class="meta-box" style="width: 40%;">
        <div><strong>Periode:</strong> {{ $metaStart ?: 'Semua' }} s.d. {{ $metaEnd ?: 'Semua' }}</div>
        <div><strong>Tanggal Cetak:</strong> {{ $printStr }}</div>
        <div><strong>Total PTK:</strong> {{ $summary['total'] }}</div>
      </td>
    </tr>
  </table>
  <div class="divider"></div>

  {{-- FILTER AKTIF --}}
  <table class="filter-table">
    <tr>
      <td><span class="filter-label">Kategori:</span> {{ $catLabel }}</td>
      <td><span class="filter-label">Subkategori:</span> {{ $subLabel }}</td>
      <td><span class="filter-label">Departemen:</span> {{ $depLabel }}</td>
      <td><span class="filter-label">Status:</span> {{ $stsLabel }}</td>
    </tr>
  </table>

  {{-- EXECUTIVE SUMMARY --}}
  <div class="section-title">Executive Summary</div>
  <table class="summary-table mb-8">
    <tr>
      <td>
        <span class="summary-label">Total PTK</span>
        <span class="summary-val summary-val-blue">{{ $summary['total'] }}</span>
      </td>
      <td>
        <span class="summary-label">Not Started</span>
        <span class="summary-val">{{ $summary['not_started'] }}</span>
      </td>
      <td>
        <span class="summary-label">In Progress</span>
        <span class="summary-val">{{ $summary['in_progress'] }}</span>
      </td>
      <td>
        <span class="summary-label">Submitted</span>
        <span class="summary-val">{{ $summary['submitted'] }}</span>
      </td>
      <td>
        <span class="summary-label">Waiting Director</span>
        <span class="summary-val">{{ $summary['waiting_director'] }}</span>
      </td>
      <td>
        <span class="summary-label">Completed</span>
        <span class="summary-val summary-val-green">{{ $summary['completed'] }}</span>
      </td>
      <td>
        <span class="summary-label">Overdue</span>
        <span class="summary-val summary-val-red">{{ $summary['overdue'] }}</span>
      </td>
    </tr>
  </table>

  {{-- TOP 3 ANALYSIS --}}
  <div class="section-title">Top 3 Analysis</div>
  <table class="top3-table mb-10">
    <tr>
      @foreach ([
        'Top 3 Kategori'    => $topCategories,
        'Top 3 Departemen'  => $topDepartments,
        'Top 3 Subkategori' => $topSubcategories,
      ] as $topTitle => $topRows)
        <td class="top3-cell">
          <div class="top3-head">{{ $topTitle }}</div>
          @if($topRows->isNotEmpty())
            <table class="top3-row">
              @foreach($topRows->values() as $idx => $row)
                <tr>
                  <td>{{ $idx + 1 }}. {{ $row['name'] }}</td>
                  <td class="top3-count">{{ $row['total'] }} PTK</td>
                </tr>
              @endforeach
            </table>
          @else
            <div class="muted" style="font-size: 8.5px;">Tidak ada data.</div>
          @endif
        </td>
      @endforeach
    </tr>
  </table>

  {{-- DETAIL PTK TABLE --}}
  <div class="section-title">Detail PTK</div>
  <table class="detail-table">
    <thead>
      <tr>
        <th style="width: 3%; text-align: center;">No.</th>
        <th style="width: 12%;">Nomor PTK</th>
        <th style="width: 8%;">Tanggal Form</th>
        <th style="width: 24%;">Judul</th>
        <th style="width: 10%;">PIC</th>
        <th style="width: 11%;">Departemen</th>
        <th style="width: 8%;">Kategori</th>
        <th style="width: 9%;">Subkategori</th>
        <th style="width: 8%;">Status</th>
        <th style="width: 7%;">Due Date</th>
      </tr>
    </thead>
    <tbody>
      @forelse($items as $idx => $p)
        @php
          $statusClass = match ($p->status) {
              'Completed'        => 'badge-completed',
              'In Progress'      => 'badge-progress',
              'Submitted'        => 'badge-submitted',
              'Waiting Director' => 'badge-director',
              default            => '',
          };
          $isOverdue = $p->status !== 'Completed'
              && $p->due_date
              && $p->due_date->copy()->timezone($tz)->startOfDay()->lt($today);
        @endphp
        <tr>
          <td class="text-center">{{ $idx + 1 }}</td>
          <td class="nowrap">{{ $p->number ?? '—' }}</td>
          <td class="nowrap">{{ optional($p->form_date)->format('Y-m-d') ?? '-' }}</td>
          <td>{{ $p->title }}</td>
          <td>{{ $p->pic->name ?? '-' }}</td>
          <td>{{ $p->department->name ?? '-' }}</td>
          <td>{{ $p->category->name ?? '-' }}</td>
          <td>{{ $p->subcategory->name ?? '-' }}</td>
          <td><span class="badge {{ $statusClass }}">{{ $p->status }}</span></td>
          <td class="nowrap {{ $isOverdue ? 'due-overdue' : '' }}">{{ optional($p->due_date)->format('Y-m-d') ?? '-' }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="10" class="text-center muted" style="padding: 12px;">
            Tidak ada data untuk filter ini.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>

  {{-- AREA TANDA TANGAN ADMIN (HANYA SEKALI DI AKHIR) --}}
  <div class="signature-wrap">
    <table class="signature-table">
      <tr>
        <td style="width: 72%;"></td>
        <td style="width: 28%;">
          <div class="signature-box">
            <div>Disusun oleh,</div>
            <div class="signature-space"></div>
            <div style="font-weight: 700;">{{ $authorName }}</div>
            <div class="muted">{{ $authorRole }}</div>
            <div class="muted" style="margin-top: 2px;">Tanggal: {{ $printDate }}</div>
          </div>
        </td>
      </tr>
    </table>
  </div>

  {{-- DOMPDF PAGE NUMBERING --}}
  <script type="text/php">
    if (isset($pdf)) {
        $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
        $font = $fontMetrics->getFont("DejaVu Sans", "normal");
        $size = 8;
        $width = $fontMetrics->getTextWidth($text, $font, $size);
        $x = $pdf->get_width() - $width - 34;
        $y = $pdf->get_height() - 28;
        $pdf->page_text($x, $y, $text, $font, $size, [0.39, 0.45, 0.55]);
    }
  </script>
</body>
</html>
