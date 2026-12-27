<x-layouts.app>
  <div class="space-y-4">
    <div>
      <h1 class="text-xl font-semibold text-gray-900">PDCA — Antrian Persetujuan</h1>
      <p class="text-sm text-gray-500">
        Tahap: <strong>{{ $stage === 'director' ? 'Director (Stage 2)' : 'Kabag QC (Stage 1)' }}</strong>
      </p>
    </div>

    <div class="overflow-x-auto bg-white border border-gray-200 rounded-lg shadow-sm">
      <table class="w-full text-sm text-left">
        <thead class="bg-gray-50 text-gray-700 border-b border-gray-200">
          <tr>
            <th class="px-3 py-3">Nomor PTK</th>
            <th class="px-3 py-3">Departemen</th>
            <th class="px-3 py-3 whitespace-nowrap">Tanggal PTK</th>
            <th class="px-3 py-3">QA Pembuat</th>
            <th class="px-3 py-3 whitespace-nowrap">Tanggal Submit</th>
            <th class="px-3 py-3">Ringkasan Masalah</th>
            <th class="px-3 py-3">Status PDCA</th>
            <th class="px-3 py-3 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          @forelse($items as $pdca)
            <tr class="hover:bg-gray-50 align-top">
              <td class="px-3 py-3 font-mono text-xs whitespace-nowrap">{{ $pdca->ptk->number ?? '—' }}</td>
              <td class="px-3 py-3 whitespace-nowrap">{{ $pdca->ptk->department->name ?? '-' }}</td>
              <td class="px-3 py-3 whitespace-nowrap">{{ optional($pdca->ptk->form_date)->format('d M Y') ?? '-' }}</td>
              <td class="px-3 py-3 whitespace-nowrap">{{ $pdca->creator->name ?? '-' }}</td>
              <td class="px-3 py-3 whitespace-nowrap">{{ optional($pdca->submitted_at)->format('d M Y H:i') ?? '-' }}</td>
              <td class="px-3 py-3 max-w-[260px] whitespace-normal break-words">
                <div class="font-medium text-gray-900">{{ $pdca->ptk->title ?? '-' }}</div>
                @if($pdca->occurrence_notes)
                  <div class="text-xs text-gray-500 mt-0.5">{{ \Illuminate\Support\Str::limit($pdca->occurrence_notes, 90) }}</div>
                @endif
              </td>
              <td class="px-3 py-3 whitespace-nowrap">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border bg-blue-50 text-blue-700 border-blue-200">
                  {{ $pdca->status }}
                </span>
              </td>
              <td class="px-3 py-3 whitespace-nowrap text-center">
                <a href="{{ route('pdca.show', $pdca->ptk) }}"
                   class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 no-underline">
                  Review
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="px-3 py-6 text-center text-gray-500">Tidak ada laporan PDCA yang menunggu persetujuan.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</x-layouts.app>
