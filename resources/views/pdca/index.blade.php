<x-layouts.app>
  <div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-gray-900">PDCA — Tindak Lanjut PTK</h1>
        <p class="text-sm text-gray-500">Daftar PTK berstatus Completed sesuai cakupan departemen Anda.</p>
      </div>

      <div class="flex items-center gap-2">
        <a href="{{ route('pdca.index', ['pdca_filter' => 'pending']) }}"
           class="px-3 py-1.5 text-sm font-medium rounded-lg border no-underline {{ $filter === 'pending' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
          Perlu Tindak Lanjut
        </a>
        <a href="{{ route('pdca.index', ['pdca_filter' => 'all']) }}"
           class="px-3 py-1.5 text-sm font-medium rounded-lg border no-underline {{ $filter === 'all' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
          Semua PTK Completed
        </a>
      </div>
    </div>

    <div class="overflow-x-auto bg-white border border-gray-200 rounded-lg shadow-sm">
      <table class="w-full text-sm text-left">
        <thead class="bg-gray-50 text-gray-700 border-b border-gray-200">
          <tr>
            <th class="px-3 py-3">Nomor PTK</th>
            <th class="px-3 py-3 whitespace-nowrap">Tanggal PTK</th>
            <th class="px-3 py-3">Departemen</th>
            <th class="px-3 py-3">Uraian Masalah</th>
            <th class="px-3 py-3">Tindakan Korektif</th>
            <th class="px-3 py-3">Status PDCA</th>
            <th class="px-3 py-3 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          @forelse($ptks as $p)
            @php
              $pdca = $p->pdca;
              $isRevision = $pdca && $pdca->status === 'Draft' && $pdca->last_reject_reason;
              $statusLabel = !$pdca ? 'Belum Ada PDCA' : ($isRevision ? 'Revisi' : $pdca->status);
              $badgeClass = match (true) {
                  !$pdca => 'bg-red-50 text-red-700 border-red-200',
                  $isRevision => 'bg-amber-50 text-amber-700 border-amber-200',
                  $pdca->status === 'Draft' => 'bg-gray-100 text-gray-700 border-gray-200',
                  $pdca->status === 'Submitted' => 'bg-blue-50 text-blue-700 border-blue-200',
                  $pdca->status === 'Waiting Director' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                  $pdca->status === 'Completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                  default => 'bg-gray-100 text-gray-700 border-gray-200',
              };
            @endphp
            <tr class="hover:bg-gray-50 align-top">
              <td class="px-3 py-3 font-mono text-xs whitespace-nowrap">
                <a href="{{ route('ptk.show', $p) }}" class="text-blue-600 hover:underline no-underline">
                  {{ $p->number ?? '—' }}
                </a>
              </td>
              <td class="px-3 py-3 whitespace-nowrap">{{ optional($p->form_date)->format('d M Y') ?? '-' }}</td>
              <td class="px-3 py-3 whitespace-nowrap">{{ $p->department->name ?? '-' }}</td>
              <td class="px-3 py-3 max-w-[240px] whitespace-normal break-words">
                <div class="font-medium text-gray-900">{{ $p->title }}</div>
                @if($p->desc_nc)
                  <div class="text-xs text-gray-500 mt-0.5">{{ \Illuminate\Support\Str::limit($p->desc_nc, 100) }}</div>
                @endif
              </td>
              <td class="px-3 py-3 max-w-[240px] whitespace-normal break-words text-gray-700">
                {{ \Illuminate\Support\Str::limit($p->action_correction ?: ($p->action_corrective ?: '-'), 100) }}
              </td>
              <td class="px-3 py-3 whitespace-nowrap">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border {{ $badgeClass }}">
                  {{ $statusLabel }}
                </span>
              </td>
              <td class="px-3 py-3 whitespace-nowrap text-center">
                @if(!$pdca || !$pdca->isLocked())
                  <a href="{{ route('pdca.form', $p) }}"
                     class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 no-underline">
                    {{ $pdca ? ($isRevision ? 'Perbaiki Laporan' : 'Edit Draft') : 'Isi Laporan' }}
                  </a>
                @else
                  <a href="{{ route('pdca.show', $p) }}"
                     class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 no-underline">
                    Lihat Laporan
                  </a>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="px-3 py-6 text-center text-gray-500">Tidak ada PTK pada daftar ini.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="mt-4">{{ $ptks->links() }}</div>
  </div>
</x-layouts.app>
