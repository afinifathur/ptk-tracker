<x-layouts.app>
  @php
    // ===== Guards & defaults =====
    $items         = ($items ?? ($ptks ?? collect())) ?? collect();
    $categories    = $categories    ?? collect();
    $departments   = $departments   ?? collect();
    $subcategories = $subcategories ?? collect();

    // Top 3 (opsional)
    $topCategories    = $topCategories    ?? collect();
    $topDepartments   = $topDepartments   ?? collect();
    $topSubcategories = $topSubcategories ?? collect();

    // ===== Filters in-use =====
    $filters = [
      'start'          => $start ?? ($data['start'] ?? request('start')),
      'end'            => $end   ?? ($data['end']   ?? request('end')),
      'category_id'    => $selected['category_id']    ?? ($data['category_id']    ?? request('category_id')),
      'subcategory_id' => $selected['subcategory_id'] ?? ($data['subcategory_id'] ?? request('subcategory_id')),
      'department_id'  => $selected['department_id']  ?? ($data['department_id']  ?? request('department_id')),
      'status'         => $selected['status']         ?? ($data['status']         ?? request('status')),
    ];

    // ===== Labels ringkasan =====
    $metaCategory   = ($category_name    ?? null);
    $metaSubcat     = ($subcategory_name ?? null);
    $metaDept       = ($department_name  ?? null);
    $metaStatus     = ($status_label     ?? null);

    $cat = $metaCategory
          ?? optional($categories->firstWhere('id', $filters['category_id']))->name
          ?? 'Semua';
    $sub = $metaSubcat
          ?? optional($subcategories->firstWhere('id', $filters['subcategory_id']))->name
          ?? 'Semua';
    $dep = $metaDept
          ?? optional($departments->firstWhere('id', $filters['department_id']))->name
          ?? 'Semua';
    $sts = $metaStatus ?? ($filters['status'] ?: 'Semua');

    $rangeStart = $filters['start'] ?: '-';
    $rangeEnd   = $filters['end']   ?: '-';
  @endphp

  <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
    <div>
      <div class="flex flex-wrap items-center gap-2.5">
        <h2 class="text-xl font-semibold">Laporan {{ $rangeStart }} s.d. {{ $rangeEnd }}</h2>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800">
          Total PTK: {{ $items->count() }}
        </span>
      </div>
      <div class="text-sm text-gray-500 mt-1">
        Kategori <strong>{{ $cat }}</strong> ·
        Subkategori <strong>{{ $sub }}</strong> ·
        Departemen <strong>{{ $dep }}</strong> ·
        Status <strong>{{ $sts }}</strong>
      </div>
    </div>

    <div class="space-x-2">
      {{-- Form export Excel --}}
      <form method="POST" action="{{ route('exports.range.excel') }}" class="inline">
        @csrf
        <input type="hidden" name="start" value="{{ $filters['start'] }}">
        <input type="hidden" name="end" value="{{ $filters['end'] }}">
        <input type="hidden" name="category_id" value="{{ $filters['category_id'] }}">
        <input type="hidden" name="subcategory_id" value="{{ $filters['subcategory_id'] }}">
        <input type="hidden" name="department_id" value="{{ $filters['department_id'] }}">
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
        <button class="px-3 py-2 bg-green-600 text-white rounded">Export Excel</button>
      </form>

      {{-- Form export PDF (buka inline di tab baru) --}}
      <form method="POST" action="{{ route('exports.range.pdf') }}" target="_blank" class="inline">
        @csrf
        <input type="hidden" name="start" value="{{ $filters['start'] }}">
        <input type="hidden" name="end" value="{{ $filters['end'] }}">
        <input type="hidden" name="category_id" value="{{ $filters['category_id'] }}">
        <input type="hidden" name="subcategory_id" value="{{ $filters['subcategory_id'] }}">
        <input type="hidden" name="department_id" value="{{ $filters['department_id'] }}">
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
        <button type="submit" class="px-3 py-2 bg-rose-600 text-white rounded hover:bg-rose-700 transition-colors">Export PDF</button>
      </form>
    </div>
  </div>

  {{-- ===== Top 3 ===== --}}
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4 my-4">
    @foreach ([
      'Top 3 Kategori'    => $topCategories,
      'Top 3 Departemen'  => $topDepartments,
      'Top 3 Subkategori' => $topSubcategories,
    ] as $cardTitle => $rows)
      <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 shadow-sm">
        <div class="font-semibold text-gray-900 dark:text-gray-100 mb-3">{{ $cardTitle }}</div>
        @if($rows->isNotEmpty())
          <ol class="space-y-2 text-sm">
            @foreach($rows->values() as $idx => $row)
              <li class="flex items-center justify-between gap-2">
                <span class="flex items-center gap-2 min-w-0">
                  <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400 text-xs font-semibold shrink-0">
                    {{ $idx + 1 }}
                  </span>
                  <span class="truncate text-gray-700 dark:text-gray-200">{{ $row['name'] }}</span>
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200 shrink-0">
                  {{ $row['total'] }} PTK
                </span>
              </li>
            @endforeach
          </ol>
        @else
          <div class="text-sm text-gray-500 dark:text-gray-400">
            Tidak ada data untuk filter laporan ini.
          </div>
        @endif
      </div>
    @endforeach
  </div>

  {{-- ===== Tabel hasil ===== --}}
  <div class="table-responsive">
    <table class="table table-striped table-hover align-middle w-full text-sm" id="myTable">
      <thead class="table-light">
        <tr>
          <th>Nomor</th>
          <th>Judul</th>
          <th>Kategori</th>
          <th>Subkategori</th>
          <th>Departemen</th>
          <th>PIC</th>
          <th>Status</th>
          <th>Due</th>
          <th>Tanggal Form</th>
          <th>Tanggal Dibuat</th>
        </tr>
      </thead>
      <tbody>
        @forelse($items as $p)
          <tr>
            <td>{{ $p->number ?? '—' }}</td>
            <td class="truncate max-w-[320px]">{{ $p->title }}</td>
            <td>{{ $p->category->name ?? '-' }}</td>
            <td>{{ $p->subcategory->name ?? '-' }}</td>
            <td>{{ $p->department->name ?? '-' }}</td>
            <td>{{ $p->pic->name ?? '-' }}</td>
            <td>{{ $p->status }}</td>
            <td class="whitespace-nowrap">{{ optional($p->due_date)->format('Y-m-d') }}</td>
            <td class="whitespace-nowrap">{{ optional($p->form_date)->format('Y-m-d') }}</td>
            <td class="whitespace-nowrap">{{ optional($p->created_at)->format('Y-m-d') }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="10" class="text-center text-gray-500 py-4">Tidak ada data untuk rentang ini.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <script>
    $(function () {
      $('#myTable').DataTable({
        pageLength: 25,
        order: [[8, 'desc']], // urutkan berdasarkan kolom "Tanggal Form"
        language: { search: "_INPUT_", searchPlaceholder: "Cari di laporan..." },
      });
    });
  </script>
</x-layouts.app>
