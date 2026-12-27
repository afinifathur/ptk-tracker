{{-- resources/views/ptk/index.blade.php --}}

<x-layouts.app>
  @php
    $tz = config('app.timezone');
    $today = \Carbon\Carbon::today($tz);
  @endphp

  {{-- HEADER & PRIMARY ACTIONS --}}
  <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div>
      <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Daftar PTK</h2>
      <p class="text-xs text-gray-500 dark:text-gray-400">Urutan FIFO berdasarkan Tanggal Form (terlama terlebih dahulu)</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      @can('ptk.create')
        <a href="{{ route('ptk.create') }}"
           class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors no-underline">
          <span>+ New PTK</span>
        </a>
      @endcan
      <a href="{{ route('exports.excel') }}"
         class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors no-underline">
        <span>Export Excel</span>
      </a>
    </div>
  </div>

  {{-- FILTER BAR --}}
  <form method="GET" action="{{ route('ptk.index') }}"
        class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-3 mb-4 shadow-sm">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-center">
      {{-- 1. Search --}}
      <div class="lg:col-span-3">
        <input type="text"
               name="q"
               value="{{ request('q') }}"
               placeholder="Cari judul / nomor PTK..."
               class="w-full h-9 px-3 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
      </div>

      {{-- 2. Divisi / Role Admin --}}
      <div class="lg:col-span-3">
        <select name="role_filter"
                class="w-full h-9 px-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
          <option value="">Semua Divisi</option>
          <option value="admin_qc_flange" @selected(request('role_filter') == 'admin_qc_flange')>Admin QC Flange</option>
          <option value="admin_qc_fitting" @selected(request('role_filter') == 'admin_qc_fitting')>Admin QC Fitting</option>
          <option value="admin_hr" @selected(request('role_filter') == 'admin_hr')>Admin HR</option>
          <option value="admin_k3" @selected(request('role_filter') == 'admin_k3')>Admin K3</option>
        </select>
      </div>

      {{-- 3. Status --}}
      <div class="lg:col-span-2">
        <select name="status"
                class="w-full h-9 px-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
          <option value="">Semua Status</option>
          <option value="Not Started" @selected(request('status')=='Not Started')>Not Started</option>
          <option value="In Progress" @selected(request('status')=='In Progress')>In Progress</option>
          <option value="Submitted" @selected(request('status')=='Submitted')>Submitted</option>
          <option value="Waiting Director" @selected(request('status')=='Waiting Director')>Waiting Director</option>
          <option value="Completed" @selected(request('status')=='Completed')>Completed</option>
        </select>
      </div>

      {{-- 4. Due Date Priority --}}
      <div class="lg:col-span-2">
        <select name="due_filter"
                class="w-full h-9 px-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
          <option value="">Semua Due</option>
          <option value="overdue" @selected(request('due_filter')=='overdue')>Terlambat</option>
          <option value="today" @selected(request('due_filter')=='today')>Jatuh Tempo Hari Ini</option>
          <option value="week" @selected(request('due_filter')=='week')>1–7 Hari Lagi</option>
          <option value="later" @selected(request('due_filter')=='later')>Lebih dari 7 Hari Lagi</option>
          <option value="none" @selected(request('due_filter')=='none')>Tanpa Due Date</option>
        </select>
      </div>

      {{-- 5 & 6. Tombol Filter + Reset --}}
      <div class="lg:col-span-2 flex items-center gap-2">
        <button type="submit"
                class="flex-1 h-9 px-3 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
          Filter
        </button>
        @if(request()->hasAny(['q', 'role_filter', 'status', 'due_filter']) && (request('q') || request('role_filter') || request('status') || request('due_filter')))
          <a href="{{ route('ptk.index') }}"
             class="h-9 px-3 inline-flex items-center justify-center text-sm font-medium text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 no-underline transition-colors">
            Reset
          </a>
        @endif
      </div>
    </div>
  </form>

  {{-- TABLE --}}
  <div class="overflow-x-auto bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
    <table id="ptkTable" class="display stripe hover order-column w-full text-sm">
      <thead>
        <tr class="bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-200">
          <th class="px-3 py-3 text-left">Nomor</th>
          <th class="px-3 py-3 text-left whitespace-nowrap">Tanggal Form</th>
          <th class="px-3 py-3 text-left">Judul</th>
          <th class="px-3 py-3 text-left">PIC</th>
          <th class="px-3 py-3 text-left">Departemen</th>
          <th class="px-3 py-3 text-left">Kategori</th>
          <th class="px-3 py-3 text-left">Status</th>
          <th class="px-3 py-3 text-left">Due</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
        @forelse($ptks as $p)
          @php
            if ($p->status === 'Completed') {
                $dueBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800';
                $dueLabel = 'Selesai';
            } elseif (!$p->due_date) {
                $dueBadgeClass = 'bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700';
                $dueLabel = 'Belum ditentukan';
            } else {
                $dueDay = $p->due_date->copy()->timezone($tz)->startOfDay();
                $diff = (int) $today->diffInDays($dueDay, false);

                if ($diff < 0) {
                    $dueBadgeClass = 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800';
                    $dueLabel = 'Terlambat ' . abs($diff) . ' hari';
                } elseif ($diff === 0) {
                    $dueBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800';
                    $dueLabel = 'Jatuh tempo hari ini';
                } elseif ($diff <= 7) {
                    $dueBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800';
                    $dueLabel = $diff . ' hari lagi';
                } else {
                    $dueBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800';
                    $dueLabel = $diff . ' hari lagi';
                }
            }
          @endphp
          <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-800/40 align-top">
            {{-- 1. Nomor --}}
            <td class="px-3 py-3 font-mono text-xs whitespace-nowrap">
              <a href="{{ route('ptk.show', $p) }}"
                 class="text-gray-800 hover:text-blue-600 no-underline hover:underline">
                {{ $p->number ?? '—' }}
              </a>
            </td>

            {{-- 2. Tanggal Form --}}
            <td class="px-3 py-3 whitespace-nowrap text-gray-700 dark:text-gray-300"
                data-order="{{ optional($p->form_date)->format('Y-m-d') ?? '' }}">
              {{ optional($p->form_date)->format('d M Y') ?? '-' }}
            </td>

            {{-- 3. Judul (wrapping, natural case) --}}
            <td class="px-3 py-3 min-w-[230px] max-w-[340px] whitespace-normal break-words leading-snug">
              <a href="{{ route('ptk.show', $p) }}"
                 class="font-medium text-gray-900 dark:text-gray-100 hover:text-blue-600 dark:hover:text-blue-400 no-underline hover:underline">
                {{ $p->title }}
              </a>
            </td>

            {{-- 4. PIC --}}
            <td class="px-3 py-3 max-w-[150px] whitespace-normal break-words text-gray-700 dark:text-gray-300">
              {{ $p->pic->name ?? '-' }}
            </td>

            {{-- 5. Departemen --}}
            <td class="px-3 py-3 max-w-[160px] whitespace-normal break-words text-gray-700 dark:text-gray-300">
              {{ $p->department->name ?? '-' }}
            </td>

            {{-- 6. Kategori / Subkategori --}}
            <td class="px-3 py-3 max-w-[170px] whitespace-normal break-words">
              <div class="text-gray-800 dark:text-gray-200">{{ $p->category->name ?? '-' }}</div>
              @if($p->subcategory)
                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $p->subcategory->name }}</div>
              @endif
            </td>

            {{-- 7. Status badge --}}
            <td class="px-3 py-3 whitespace-nowrap">
              <x-ui.stat-badge :status="$p->status" />
              @php $trialCount = $p->trialCount(); @endphp
              @if($trialCount > 1)
                <div class="mt-1">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-blue-50 text-blue-700 border border-blue-200">
                    {{ $trialCount }}X Uji Coba
                  </span>
                </div>
              @endif
            </td>

            {{-- 8. Due + Urgency Indicator --}}
            <td class="px-3 py-3 whitespace-nowrap"
                data-order="{{ $p->due_date ? $p->due_date->format('Y-m-d') : '9999-12-31' }}">
              <div class="text-xs font-medium text-gray-800 dark:text-gray-200 mb-1">
                {{ optional($p->due_date)->format('d M Y') ?? '-' }}
              </div>
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium border {{ $dueBadgeClass }}">
                {{ $dueLabel }}
              </span>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="8" class="text-center text-gray-500 py-6">Belum ada data PTK.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Pagination --}}
  <div class="mt-4">{{ $ptks->links() }}</div>

  {{-- DataTables init (mempertahankan urutan FIFO server-side, mendukung sorting manual header) --}}
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      if (window.jQuery && $.fn.dataTable) {
        if ($.fn.dataTable.isDataTable('#ptkTable')) {
          $('#ptkTable').DataTable().destroy();
        }

        $('#ptkTable').DataTable({
          paging: false,
          info: false,
          order: [],
          autoWidth: false,
          language: { search: "_INPUT_", searchPlaceholder: "Cari di halaman ini..." }
        });
      }
    });
  </script>
</x-layouts.app>
