<x-layouts.app>
  <div class="space-y-6" x-data="{ rejectOpen: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-gray-900">Detail Laporan PDCA — {{ $ptk->number }}</h1>
        <p class="text-sm text-gray-500">
          {{ $ptk->title }} ({{ $ptk->department->name ?? '-' }}) • Status PDCA:
          <strong class="text-gray-900">{{ $pdca->status }}</strong>
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('pdca.pdf', $ptk) }}" target="_blank" rel="noopener"
           class="px-3 py-2 text-sm font-medium rounded-lg bg-gray-800 text-white hover:bg-gray-900 no-underline">
          Preview / Unduh PDF
        </a>

        @can('approve', $pdca)
          <form method="POST" action="{{ route('pdca.approve', $pdca) }}" class="inline">
            @csrf
            <button type="submit" class="px-4 py-2 text-sm font-medium rounded-lg bg-emerald-600 text-white hover:bg-emerald-700">
              Approve PDCA
            </button>
          </form>
        @endcan

        @can('reject', $pdca)
          <button type="button" @click="rejectOpen = !rejectOpen"
                  class="px-4 py-2 text-sm font-medium rounded-lg bg-rose-600 text-white hover:bg-rose-700">
            Reject PDCA
          </button>
        @endcan
      </div>
    </div>

    @can('reject', $pdca)
      <div x-show="rejectOpen" x-cloak class="bg-white border border-rose-200 rounded-xl p-4 shadow-sm">
        <form method="POST" action="{{ route('pdca.reject', $pdca) }}" class="space-y-3">
          @csrf
          <label for="reason" class="block text-sm font-medium text-gray-800">Alasan Penolakan / Revisi (Wajib)</label>
          <textarea id="reason" name="reason" rows="3" required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"
                    placeholder="Tuliskan alasan penolakan agar QA dapat memperbaiki laporan..."></textarea>
          @error('reason') <small class="text-red-600">{{ $message }}</small> @enderror
          <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 text-sm font-medium rounded-lg bg-rose-600 text-white hover:bg-rose-700">
              Kirim Penolakan
            </button>
            <button type="button" @click="rejectOpen = false" class="px-3 py-2 text-sm text-gray-600 hover:underline">
              Batal
            </button>
          </div>
        </form>
      </div>
    @endcan

    @if($pdca->last_reject_reason)
      <div class="p-4 rounded-lg border border-amber-200 bg-amber-50 text-amber-900 text-sm">
        <div class="font-semibold">Catatan Revisi Terakhir ({{ strtoupper($pdca->last_reject_stage ?? 'approval') }}):</div>
        <div class="mt-1">{{ $pdca->last_reject_reason }}</div>
      </div>
    @endif

    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm space-y-4 text-sm">
      <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">A. Riwayat Masalah</h2>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div><span class="text-gray-500">Tanggal terakhir kejadian:</span> <strong>{{ optional($pdca->last_occurrence_date)->format('d M Y') ?? '-' }}</strong></div>
        <div><span class="text-gray-500">Berulang setelah PTK?</span> <strong>{{ $pdca->is_recurring ? 'Ya' : 'Tidak' }}</strong></div>
        <div><span class="text-gray-500">Tanggal berulang:</span> <strong>{{ optional($pdca->recurrence_date)->format('d M Y') ?? '-' }}</strong></div>
      </div>
      <div>{!! nl2br(e($pdca->occurrence_notes ?? '-')) !!}</div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm space-y-3 text-sm">
      <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">B. Perubahan</h2>
      <div><span class="text-gray-500">Jenis perubahan:</span> <strong>{{ $pdca->change_type ?? '-' }}</strong></div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><div class="text-gray-500 mb-1">Kondisi sebelumnya</div>{!! nl2br(e($pdca->previous_condition ?? '-')) !!}</div>
        <div><div class="text-gray-500 mb-1">Kondisi terbaru</div>{!! nl2br(e($pdca->new_condition ?? '-')) !!}</div>
      </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm space-y-3 text-sm">
      <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">C. Standardisasi SOP/WI</h2>
      <div><span class="text-gray-500">Status:</span> <strong>{{ $pdca->is_standardized ? 'Sudah distandardisasi' : 'Belum distandardisasi' }}</strong></div>
      @if($pdca->is_standardized)
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
          <div><span class="text-gray-500">Dokumen:</span> {{ $pdca->sop_name ?? '-' }} ({{ $pdca->sop_number ?? '-' }})</div>
          <div><span class="text-gray-500">Revisi:</span> {{ $pdca->sop_revision ?? '-' }}</div>
          <div><span class="text-gray-500">Bab/Bagian:</span> {{ $pdca->sop_section ?? '-' }} — {{ $pdca->sop_section_title ?? '-' }}</div>
        </div>
        @if($pdca->sop_link)
          <div><span class="text-gray-500">Link:</span> {{ $pdca->sop_link }}</div>
        @endif
      @endif
      <div>{!! nl2br(e($pdca->sop_change_notes ?? '-')) !!}</div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm space-y-3 text-sm">
      <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">D. Verifikasi QA</h2>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div><span class="text-gray-500">SOP/WI tersedia di area kerja:</span> <strong>{{ $pdca->sop_available_on_site === null ? '-' : ($pdca->sop_available_on_site ? 'Ya' : 'Tidak') }}</strong></div>
        <div><span class="text-gray-500">Operator mengetahui perubahan:</span> <strong>{{ $pdca->operator_aware === null ? '-' : ($pdca->operator_aware ? 'Ya' : 'Tidak') }}</strong></div>
        <div><span class="text-gray-500">Proses aktual sesuai SOP/WI:</span> <strong>{{ $pdca->process_matches_sop === null ? '-' : ($pdca->process_matches_sop ? 'Ya' : 'Tidak') }}</strong></div>
        <div><span class="text-gray-500">Parameter aktual sesuai standar:</span> <strong>{{ $pdca->parameter_matches_standard === null ? '-' : ($pdca->parameter_matches_standard ? 'Ya' : 'Tidak') }}</strong></div>
        <div><span class="text-gray-500">Tanggal pemeriksaan:</span> <strong>{{ optional($pdca->verification_date)->format('d M Y') ?? '-' }}</strong></div>
        <div><span class="text-gray-500">Area pemeriksaan:</span> <strong>{{ $pdca->verification_area ?? '-' }}</strong></div>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><div class="text-gray-500 mb-1">Temuan QA</div>{!! nl2br(e($pdca->qa_findings ?? '-')) !!}</div>
        <div><div class="text-gray-500 mb-1">Rekomendasi tindak lanjut</div>{!! nl2br(e($pdca->follow_up_recommendation ?? '-')) !!}</div>
      </div>
    </div>

    {{-- Histori Approval & Reject --}}
    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm space-y-3 text-sm">
      <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">Riwayat Persetujuan &amp; Revisi</h2>
      @if($pdca->approvalLogs->isNotEmpty())
        <ul class="space-y-2">
          @foreach($pdca->approvalLogs as $log)
            <li class="flex flex-wrap items-start justify-between gap-2 p-2.5 rounded-lg bg-gray-50 border border-gray-100">
              <div>
                <span class="font-semibold uppercase text-xs">{{ $log->stage }} — {{ $log->action }}</span>
                <span class="text-gray-600">oleh {{ $log->actor->name ?? '-' }}</span>
                @if($log->reason)
                  <div class="text-xs text-rose-700 mt-1">Alasan: {{ $log->reason }}</div>
                @endif
              </div>
              <div class="text-xs text-gray-500">{{ optional($log->action_at)->format('d M Y H:i') }}</div>
            </li>
          @endforeach
        </ul>
      @else
        <div class="text-gray-500">Belum ada riwayat submit atau approval.</div>
      @endif
    </div>
  </div>
</x-layouts.app>
