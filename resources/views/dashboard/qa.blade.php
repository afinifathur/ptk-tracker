<x-layouts.app>
  <div class="space-y-6">
    <div>
      <h1 class="text-xl font-semibold text-gray-900">Dashboard QA</h1>
      <p class="text-sm text-gray-500">Ringkasan PTK &amp; tindak lanjut PDCA pada cakupan departemen Anda ({{ auth()->user()->name }})</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs font-medium text-gray-500 uppercase">Total PTK Cakupan</div>
        <div class="mt-2 text-2xl font-bold text-gray-900">{{ $totalPtk }}</div>
      </div>

      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs font-medium text-gray-500 uppercase">Belum Ada PDCA</div>
        <div class="mt-2 text-2xl font-bold text-red-600">{{ $completedWithoutPdca }}</div>
      </div>

      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs font-medium text-gray-500 uppercase">PDCA Draft / Revisi</div>
        <div class="mt-2 text-2xl font-bold text-amber-600">{{ $pdcaDraftOrRevision }}</div>
      </div>

      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs font-medium text-gray-500 uppercase">Menunggu Approval</div>
        <div class="mt-2 text-2xl font-bold text-blue-600">{{ $pdcaWaitingApproval }}</div>
      </div>

      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs font-medium text-gray-500 uppercase">PDCA Completed</div>
        <div class="mt-2 text-2xl font-bold text-emerald-600">{{ $pdcaCompleted }}</div>
      </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-base font-semibold text-gray-900">PTK Completed Terbaru</h2>
        <a href="{{ route('pdca.index') }}" class="text-sm text-blue-600 hover:underline no-underline">
          Lihat Tindak Lanjut PTK →
        </a>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
          <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
            <tr>
              <th class="px-3 py-2">Nomor</th>
              <th class="px-3 py-2">Judul</th>
              <th class="px-3 py-2">Departemen</th>
              <th class="px-3 py-2">Status PDCA</th>
              <th class="px-3 py-2">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            @forelse($recentCompleted as $p)
              @php
                $pdca = $p->pdca;
                $pdcaStatusLabel = !$pdca ? 'Belum Ada PDCA' : ($pdca->status === 'Draft' && $pdca->last_reject_reason ? 'Revisi' : $pdca->status);
              @endphp
              <tr class="hover:bg-gray-50">
                <td class="px-3 py-2 font-mono text-xs whitespace-nowrap">
                  <a href="{{ route('ptk.show', $p) }}" class="text-blue-600 hover:underline no-underline">
                    {{ $p->number ?? '—' }}
                  </a>
                </td>
                <td class="px-3 py-2">{{ $p->title }}</td>
                <td class="px-3 py-2 whitespace-nowrap">{{ $p->department->name ?? '-' }}</td>
                <td class="px-3 py-2 whitespace-nowrap text-xs font-medium">{{ $pdcaStatusLabel }}</td>
                <td class="px-3 py-2 whitespace-nowrap">
                  @if(!$pdca || !$pdca->isLocked())
                    <a href="{{ route('pdca.form', $p) }}" class="text-xs font-medium text-blue-600 hover:underline no-underline">
                      {{ $pdca ? 'Edit Draft' : 'Isi PDCA' }}
                    </a>
                  @else
                    <a href="{{ route('pdca.show', $p) }}" class="text-xs font-medium text-gray-600 hover:underline no-underline">
                      Lihat PDCA
                    </a>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada PTK Completed pada cakupan Anda.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</x-layouts.app>
