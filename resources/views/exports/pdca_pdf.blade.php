<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Laporan PDCA - {{ $ptk->number ?? 'PTK' }}</title>
  <style>
    @page { size: A4 portrait; margin: 12mm 12mm 15mm 12mm; }
    body { font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif; font-size: 10px; line-height: 1.4; color: #1e293b; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: top; text-align: left; }
    th { background: #f1f5f9; font-weight: 700; color: #0f172a; }
    .header-tbl td { border: 0; padding: 0; }
    .company { font-size: 11px; font-weight: 700; color: #1d4ed8; text-transform: uppercase; }
    .title { font-size: 15px; font-weight: 700; color: #0f172a; margin: 2px 0; }
    .hr { border-top: 2px solid #1d4ed8; margin: 6px 0 8px 0; }
    .status-banner { padding: 5px 8px; margin-bottom: 8px; font-weight: 700; font-size: 9.5px; border: 1px solid; }
    .status-final { background: #dcfce7; border-color: #86efac; color: #166534; }
    .status-pending { background: #fef9c3; border-color: #fde047; color: #854d0e; }
    .sec-head { background: #1e3a8a; color: #ffffff; font-weight: 700; font-size: 9.5px; padding: 4px 6px; }
    .muted { color: #64748b; }
    .footer { position: fixed; bottom: -10mm; left: 0; right: 0; border-top: 1px solid #cbd5e1; padding-top: 3px; font-size: 8px; color: #64748b; }
  </style>
</head>
<body>
  @php
    $isFinal = $pdca->status === \App\Models\PdcaReport::STATUS_COMPLETED;
  @endphp

  <div class="footer">
    Laporan PDCA ({{ $ptk->number }}) | Dicetak {{ now()->format('d M Y H:i') }}
  </div>

  {{-- 1. IDENTITAS PERUSAHAAN & JUDUL --}}
  <table class="header-tbl">
    <tr>
      <td style="width: 65%;">
        <div class="company">PT Peroni Karya Sentra</div>
        <div class="title">LAPORAN PDCA (PLAN-DO-CHECK-ACT)</div>
        <div class="muted">Tindak Lanjut &amp; Standardisasi PTK Completed</div>
      </td>
      <td style="width: 35%; text-align: right;">
        <div><strong>Nomor PTK:</strong> {{ $ptk->number ?? '-' }}</div>
        <div><strong>Status PDCA:</strong> {{ $pdca->status }}</div>
        <div class="muted">Dicetak: {{ now()->format('d M Y H:i') }}</div>
      </td>
    </tr>
  </table>
  <div class="hr"></div>

  <div class="status-banner {{ $isFinal ? 'status-final' : 'status-pending' }}">
    @if($isFinal)
      STATUS DOKUMEN: APPROVED / COMPLETED (FINAL)
    @else
      STATUS DOKUMEN: {{ strtoupper($pdca->status) }} — BELUM FINAL (DALAM PROSES / REVISI)
    @endif
  </div>

  {{-- 2. IDENTITAS PTK SUMBER --}}
  <table>
    <tr><th colspan="4" class="sec-head">1. IDENTITAS PTK SUMBER</th></tr>
    <tr>
      <th style="width: 20%;">Nomor PTK</th><td style="width: 30%;">{{ $ptk->number ?? '-' }}</td>
      <th style="width: 20%;">Tanggal Form PTK</th><td style="width: 30%;">{{ optional($ptk->form_date)->format('d M Y') ?? '-' }}</td>
    </tr>
    <tr>
      <th>Departemen</th><td>{{ $ptk->department->name ?? '-' }}</td>
      <th>Kategori</th><td>{{ $ptk->category->name ?? '-' }} {{ $ptk->subcategory ? '/ '.$ptk->subcategory->name : '' }}</td>
    </tr>
    <tr>
      <th>Judul PTK</th><td colspan="3">{{ $ptk->title }}</td>
    </tr>
  </table>

  {{-- 3. RIWAYAT MASALAH --}}
  <table>
    <tr><th colspan="4" class="sec-head">2. RIWAYAT MASALAH</th></tr>
    <tr>
      <th style="width: 28%;">Tanggal Terakhir Kejadian Sebelum PTK</th>
      <td style="width: 22%;">{{ optional($pdca->last_occurrence_date)->format('d M Y') ?? '-' }}</td>
      <th style="width: 28%;">Berulang Setelah PTK Completed?</th>
      <td style="width: 22%;">{{ $pdca->is_recurring ? 'Ya ('.(optional($pdca->recurrence_date)->format('d M Y') ?? '-').')' : 'Tidak' }}</td>
    </tr>
    <tr>
      <th>Keterangan Kejadian</th>
      <td colspan="3">{!! nl2br(e($pdca->occurrence_notes ?? '-')) !!}</td>
    </tr>
  </table>

  {{-- 4. PERUBAHAN --}}
  <table>
    <tr><th colspan="2" class="sec-head">3. PERUBAHAN</th></tr>
    <tr><th style="width: 25%;">Jenis Perubahan</th><td>{{ $pdca->change_type ?? '-' }}</td></tr>
    <tr><th>Kondisi Sebelumnya</th><td>{!! nl2br(e($pdca->previous_condition ?? '-')) !!}</td></tr>
    <tr><th>Kondisi Terbaru</th><td>{!! nl2br(e($pdca->new_condition ?? '-')) !!}</td></tr>
  </table>

  {{-- 5. STANDARDISASI SOP/WI --}}
  <table>
    <tr><th colspan="4" class="sec-head">4. STANDARDISASI SOP / WI</th></tr>
    <tr>
      <th style="width: 25%;">Status Standardisasi</th>
      <td colspan="3">{{ $pdca->is_standardized ? 'Sudah distandardisasi' : 'Belum distandardisasi' }}</td>
    </tr>
    @if($pdca->is_standardized)
      <tr>
        <th>Nama Dokumen</th><td>{{ $pdca->sop_name ?? '-' }}</td>
        <th>Nomor &amp; Revisi</th><td>{{ $pdca->sop_number ?? '-' }} ({{ $pdca->sop_revision ?? '-' }})</td>
      </tr>
      <tr>
        <th>Bab / Bagian</th><td>{{ $pdca->sop_section ?? '-' }} — {{ $pdca->sop_section_title ?? '-' }}</td>
        <th>Link Dokumen</th><td>{{ $pdca->sop_link ?? '-' }}</td>
      </tr>
    @endif
    <tr>
      <th>Keterangan Perubahan</th>
      <td colspan="3">{!! nl2br(e($pdca->sop_change_notes ?? '-')) !!}</td>
    </tr>
  </table>

  {{-- 6. VERIFIKASI QA & 7. KESIMPULAN --}}
  <table>
    <tr><th colspan="4" class="sec-head">5. VERIFIKASI QA &amp; KESIMPULAN</th></tr>
    <tr>
      <th style="width: 28%;">SOP/WI Tersedia di Area</th><td style="width: 22%;">{{ $pdca->sop_available_on_site === null ? '-' : ($pdca->sop_available_on_site ? 'Ya' : 'Tidak') }}</td>
      <th style="width: 28%;">Operator Mengetahui Perubahan</th><td style="width: 22%;">{{ $pdca->operator_aware === null ? '-' : ($pdca->operator_aware ? 'Ya' : 'Tidak') }}</td>
    </tr>
    <tr>
      <th>Proses Aktual Sesuai SOP/WI</th><td>{{ $pdca->process_matches_sop === null ? '-' : ($pdca->process_matches_sop ? 'Ya' : 'Tidak') }}</td>
      <th>Parameter Sesuai Standar</th><td>{{ $pdca->parameter_matches_standard === null ? '-' : ($pdca->parameter_matches_standard ? 'Ya' : 'Tidak') }}</td>
    </tr>
    <tr>
      <th>Tanggal Pemeriksaan</th><td>{{ optional($pdca->verification_date)->format('d M Y') ?? '-' }}</td>
      <th>Area Pemeriksaan</th><td>{{ $pdca->verification_area ?? '-' }}</td>
    </tr>
    <tr>
      <th>Temuan QA</th>
      <td colspan="3">{!! nl2br(e($pdca->qa_findings ?? '-')) !!}</td>
    </tr>
    <tr>
      <th>Kesimpulan / Rekomendasi</th>
      <td colspan="3">{!! nl2br(e($pdca->follow_up_recommendation ?? '-')) !!}</td>
    </tr>
  </table>

  {{-- 8. RIWAYAT PERSETUJUAN --}}
  <table style="page-break-inside: avoid;">
    <tr><th colspan="3" class="sec-head">6. RIWAYAT PERSETUJUAN (QA STAFF - KABAG QC - DIREKTUR)</th></tr>
    <tr>
      <th style="width: 33.3%; text-align: center;">Disusun / Submit (QA)</th>
      <th style="width: 33.3%; text-align: center;">Disetujui Stage 1 (Kabag QC)</th>
      <th style="width: 33.3%; text-align: center;">Disetujui Stage 2 (Direktur)</th>
    </tr>
    <tr>
      <td style="text-align: center; height: 48px;">
        <strong>{{ $pdca->creator->name ?? '-' }}</strong><br>
        <span class="muted">{{ optional($pdca->submitted_at)->format('d M Y H:i') ?? 'Belum Submit' }}</span>
      </td>
      <td style="text-align: center; height: 48px;">
        <strong>{{ $pdca->approverStage1->name ?? '-' }}</strong><br>
        <span class="muted">{{ optional($pdca->approved_stage1_at)->format('d M Y H:i') ?? 'Belum Disetujui' }}</span>
      </td>
      <td style="text-align: center; height: 48px;">
        <strong>{{ $pdca->approverStage2->name ?? '-' }}</strong><br>
        <span class="muted">{{ optional($pdca->approved_stage2_at)->format('d M Y H:i') ?? 'Belum Disetujui' }}</span>
      </td>
    </tr>
  </table>

  @if($pdca->approvalLogs->isNotEmpty())
    <table>
      <tr><th colspan="4" class="sec-head">7. LOG HISTORI SUBMIT, APPROVAL, &amp; REVISI</th></tr>
      <tr>
        <th style="width: 18%;">Waktu</th>
        <th style="width: 20%;">Tahap / Aksi</th>
        <th style="width: 22%;">Pelaku</th>
        <th style="width: 40%;">Catatan / Alasan</th>
      </tr>
      @foreach($pdca->approvalLogs as $log)
        <tr>
          <td>{{ optional($log->action_at)->format('d M Y H:i') }}</td>
          <td>{{ strtoupper($log->stage) }} — {{ strtoupper($log->action) }}</td>
          <td>{{ $log->actor->name ?? '-' }}</td>
          <td>{{ $log->reason ?? '-' }}</td>
        </tr>
      @endforeach
    </table>
  @endif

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
