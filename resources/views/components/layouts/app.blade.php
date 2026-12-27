<!DOCTYPE html>
<html lang="en" class="h-full"
      x-data="{
        sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === 'true',
        mobileOpen: false,
        toggleSidebar() {
          this.sidebarCollapsed = !this.sidebarCollapsed;
          localStorage.setItem('sidebarCollapsed', this.sidebarCollapsed ? 'true' : 'false');
        }
      }">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>PTK Tracker</title>

  {{-- Vite assets --}}
  @vite(['resources/css/app.css','resources/js/app.js'])

  {{-- Vendor CSS (lokal) --}}
  <link rel="stylesheet" href="{{ asset('vendor/bootstrap5/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/datatables/dataTables.bootstrap5.min.css') }}">

  {{-- Sembunyikan elemen ber-x-cloak sampai Alpine siap --}}
  <style>[x-cloak]{display:none!important}</style>

  {{-- Sentuhan kecil --}}
  <style>
    table.dataTable thead th { font-weight: 600; }
    table.dataTable thead th, table.dataTable tbody td { border-bottom: 1px solid #e5e7eb!important; }
    table.dataTable.stripe tbody tr:nth-child(odd){ background:#fafafa!important }
    table.dataTable.hover  tbody tr:hover{ background:#f3f4f6!important }
  </style>
</head>

<body class="h-full bg-gray-50 text-gray-900">
  <div class="min-h-screen flex flex-col md:flex-row">

    {{-- ===== MOBILE TOP BAR ===== --}}
    <header class="md:hidden sticky top-0 z-30 flex items-center justify-between px-4 py-3 bg-white border-b border-gray-200">
      <div class="flex items-center gap-3">
        <button type="button"
                @click="mobileOpen = true"
                class="p-2 rounded-lg text-gray-600 hover:bg-gray-100"
                aria-label="Open navigation menu">
          {{-- Lucide Menu Icon --}}
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
        </button>
        <a href="{{ route('dashboard') }}" class="text-lg font-bold tracking-tight text-gray-900 no-underline">
          PTK Tracker
        </a>
      </div>
    </header>

    {{-- ===== MOBILE BACKDROP ===== --}}
    <div x-show="mobileOpen"
         x-cloak
         x-transition.opacity
         @click="mobileOpen = false"
         class="fixed inset-0 z-40 bg-black/40 md:hidden"
         aria-hidden="true"></div>

    {{-- ===== SIDEBAR NAVIGATION ===== --}}
    <aside :class="[
             mobileOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0',
             sidebarCollapsed ? 'md:w-[72px]' : 'md:w-[260px]'
           ]"
           class="fixed inset-y-0 left-0 z-50 w-[260px] bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 flex flex-col transition-all duration-200 ease-in-out md:sticky md:top-0 md:h-screen shrink-0">

      {{-- Sidebar Brand + Toggle --}}
      <div class="h-16 flex items-center justify-between px-4 border-b border-gray-200 dark:border-gray-800 shrink-0">
        <a href="{{ route('dashboard') }}"
           class="flex items-center gap-2.5 overflow-hidden no-underline text-gray-900 dark:text-gray-100"
           :class="sidebarCollapsed ? 'md:justify-center md:w-full' : ''">
          <span class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-sm shrink-0">
            PTK
          </span>
          <span class="font-bold text-base tracking-tight whitespace-nowrap"
                x-show="!sidebarCollapsed || mobileOpen"
                x-transition.opacity>
            PTK Tracker
          </span>
        </a>

        {{-- Desktop Collapse Toggle --}}
        <button type="button"
                @click="toggleSidebar()"
                class="hidden md:inline-flex items-center justify-center p-1.5 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                aria-label="Toggle sidebar">
          <svg x-show="!sidebarCollapsed" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m16 15-3-3 3-3"/></svg>
          <svg x-show="sidebarCollapsed" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m14 9 3 3-3 3"/></svg>
        </button>

        {{-- Mobile Close Button --}}
        <button type="button"
                @click="mobileOpen = false"
                class="md:hidden inline-flex items-center justify-center p-1.5 rounded-lg text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800"
                aria-label="Close navigation menu">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
      </div>

      {{-- Navigation Links --}}
      <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6" aria-label="Sidebar Navigation">

        {{-- SECTION: MAIN MENU --}}
        <div>
          <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500"
               x-show="!sidebarCollapsed || mobileOpen">
            Main Menu
          </div>

          <div class="space-y-1">
            {{-- Dashboard --}}
            @php $isDashboard = request()->routeIs('dashboard'); @endphp
            <a href="{{ route('dashboard') }}"
               @click="mobileOpen = false"
               :title="sidebarCollapsed ? 'Dashboard' : ''"
               class="group flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium no-underline transition-colors {{ $isDashboard ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
               :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
              {{-- Lucide LayoutDashboard --}}
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 {{ $isDashboard ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
              <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">Dashboard</span>
            </a>

            {{-- Daftar PTK --}}
            @php $isPtkList = request()->routeIs('ptk.index', 'ptk.show', 'ptk.edit'); @endphp
            <a href="{{ route('ptk.index') }}"
               @click="mobileOpen = false"
               :title="sidebarCollapsed ? 'Daftar PTK' : ''"
               class="group flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium no-underline transition-colors {{ $isPtkList ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
               :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
              {{-- Lucide ClipboardList --}}
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 {{ $isPtkList ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/></svg>
              <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">Daftar PTK</span>
            </a>

            {{-- Kanban --}}
            @php $isKanban = request()->routeIs('ptk.kanban'); @endphp
            <a href="{{ route('ptk.kanban') }}"
               @click="mobileOpen = false"
               :title="sidebarCollapsed ? 'Kanban' : ''"
               class="group flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium no-underline transition-colors {{ $isKanban ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
               :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
              {{-- Lucide Columns3 --}}
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 {{ $isKanban ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="M15 3v18"/></svg>
              <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">Kanban</span>
            </a>

            {{-- PDCA Section (Tindak Lanjut untuk QA & Antrian Persetujuan untuk Kabag QC/Director) --}}
            @if(auth()->user()?->can('menu.pdca') || (auth()->user()?->can('menu.pdca_queue') && auth()->user()?->can('pdca.approve')))
              <div class="pt-1 space-y-1">
                <div class="px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-gray-400"
                     x-show="!sidebarCollapsed || mobileOpen">
                  PDCA
                </div>

                @can('menu.pdca')
                  @php $isPdca = request()->routeIs('pdca.index', 'pdca.form'); @endphp
                  <a href="{{ route('pdca.index') }}"
                     @click="mobileOpen = false"
                     :title="sidebarCollapsed ? 'Tindak Lanjut PTK{{ isset($pdcaPendingCount) && $pdcaPendingCount > 0 ? ' ('.$pdcaPendingCount.')' : '' }}' : ''"
                     class="group relative flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium no-underline transition-colors {{ $isPdca ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900' }}"
                     :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
                    <span class="flex items-center gap-3 min-w-0">
                      <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 {{ $isPdca ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect width="6" height="4" x="9" y="3" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                      <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">Tindak Lanjut PTK</span>
                    </span>

                    @if(isset($pdcaPendingCount) && $pdcaPendingCount > 0)
                      <span x-show="!sidebarCollapsed || mobileOpen"
                            class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 text-xs font-semibold rounded-full text-white bg-blue-600 shrink-0">
                        {{ $pdcaPendingCount }}
                      </span>
                      <span x-show="sidebarCollapsed && !mobileOpen"
                            x-cloak
                            class="absolute top-1.5 right-2 w-2 h-2 rounded-full bg-blue-600"></span>
                    @endif
                  </a>
                @endcan

                @can('menu.pdca_queue')
                  @can('pdca.approve')
                    @php $isPdcaQueue = request()->routeIs('pdca.queue'); @endphp
                    <a href="{{ route('pdca.queue') }}"
                       @click="mobileOpen = false"
                       :title="sidebarCollapsed ? 'Antrian Persetujuan PDCA{{ isset($pdcaApprovalQueueCount) && $pdcaApprovalQueueCount > 0 ? ' ('.$pdcaApprovalQueueCount.')' : '' }}' : ''"
                       class="group relative flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium no-underline transition-colors {{ $isPdcaQueue ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900' }}"
                       :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
                      <span class="flex items-center gap-3 min-w-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 {{ $isPdcaQueue ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">Antrian Persetujuan</span>
                      </span>

                      @if(isset($pdcaApprovalQueueCount) && $pdcaApprovalQueueCount > 0)
                        <span x-show="!sidebarCollapsed || mobileOpen"
                              class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 text-xs font-semibold rounded-full text-white bg-indigo-600 shrink-0">
                          {{ $pdcaApprovalQueueCount }}
                        </span>
                        <span x-show="sidebarCollapsed && !mobileOpen"
                              x-cloak
                              class="absolute top-1.5 right-2 w-2 h-2 rounded-full bg-indigo-600"></span>
                      @endif
                    </a>
                  @endcan
                @endcan
              </div>
            @endif

            {{-- New PTK --}}
            @can('ptk.create')
              @unlessrole('director')
                @php $isCreate = request()->routeIs('ptk.create'); @endphp
                <a href="{{ route('ptk.create') }}"
                   @click="mobileOpen = false"
                   :title="sidebarCollapsed ? 'New PTK' : ''"
                   class="group flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium no-underline transition-colors {{ $isCreate ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
                   :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
                  {{-- Lucide FilePlus2 --}}
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 {{ $isCreate ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 22h14a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v4"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M3 15h6"/><path d="M6 12v6"/></svg>
                  <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">New PTK</span>
                </a>
              @endunlessrole
            @endcan

            {{-- Antrian Persetujuan (hanya role approval: kabag_qc, manager_hr, director) --}}
            @can('menu.queue')
              @can('ptk.approve')
                @php $isQueue = request()->routeIs('ptk.queue*'); @endphp
                <a href="{{ route('ptk.queue') }}"
                   @click="mobileOpen = false"
                   :title="sidebarCollapsed ? 'Antrian Persetujuan{{ isset($approvalQueueCount) && $approvalQueueCount > 0 ? ' ('.$approvalQueueCount.')' : '' }}' : ''"
                   class="group relative flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium no-underline transition-colors {{ $isQueue ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
                   :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
                  <span class="flex items-center gap-3 min-w-0">
                    {{-- Lucide ClipboardCheck --}}
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 {{ $isQueue ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/></svg>
                    <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">Antrian Persetujuan</span>
                  </span>

                  @if(isset($approvalQueueCount) && $approvalQueueCount > 0)
                    <span x-show="!sidebarCollapsed || mobileOpen"
                          class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 text-xs font-semibold rounded-full text-white bg-red-600 shrink-0">
                      {{ $approvalQueueCount }}
                    </span>
                    <span x-show="sidebarCollapsed && !mobileOpen"
                          x-cloak
                          class="absolute top-1.5 right-2 w-2 h-2 rounded-full bg-red-600"></span>
                  @endif
                </a>
              @endcan
            @endcan
          </div>
        </div>

        {{-- SECTION: REPORTS & SYSTEM --}}
        <div>
          <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500"
               x-show="!sidebarCollapsed || mobileOpen">
            Reports &amp; System
          </div>

          <div class="space-y-1">
            {{-- Laporan Periode --}}
            @php $isRange = request()->routeIs('exports.range.*'); @endphp
            <a href="{{ route('exports.range.form') }}"
               @click="mobileOpen = false"
               :title="sidebarCollapsed ? 'Laporan Periode' : ''"
               class="group flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium no-underline transition-colors {{ $isRange ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
               :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
              {{-- Lucide FileBarChart2 --}}
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 {{ $isRange ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="M12 18v-4"/><path d="M8 18v-2"/><path d="M16 18v-6"/></svg>
              <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">Laporan Periode</span>
            </a>

            @unlessrole('admin_qc_flange|admin_qc_fitting|admin_hr|admin_k3')
              {{-- Audit Log --}}
              @can('menu.audit')
                @php $isAudit = request()->routeIs('exports.audits.*'); @endphp
                <a href="{{ route('exports.audits.index') }}"
                   @click="mobileOpen = false"
                   :title="sidebarCollapsed ? 'Audit Log' : ''"
                   class="group flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium no-underline transition-colors {{ $isAudit ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
                   :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
                  {{-- Lucide History --}}
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 {{ $isAudit ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
                  <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">Audit Log</span>
                </a>
              @endcan

              {{-- Settings --}}
              @can('menu.settings')
                @php $isSettings = request()->routeIs('settings.*'); @endphp
                <a href="{{ route('settings.categories') }}"
                   @click="mobileOpen = false"
                   :title="sidebarCollapsed ? 'Settings' : ''"
                   class="group flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium no-underline transition-colors {{ $isSettings ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
                   :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
                  {{-- Lucide Settings --}}
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 {{ $isSettings ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
                  <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">Settings</span>
                </a>
              @endcan

              {{-- Recycle Bin --}}
              @can('menu.recycle')
                @php $isRecycle = request()->routeIs('ptk.recycle'); @endphp
                <a href="{{ route('ptk.recycle') }}"
                   @click="mobileOpen = false"
                   :title="sidebarCollapsed ? 'Recycle Bin' : ''"
                   class="group flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium no-underline transition-colors {{ $isRecycle ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
                   :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
                  {{-- Lucide Trash2 --}}
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 {{ $isRecycle ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                  <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">Recycle Bin</span>
                </a>
              @endcan
            @endunlessrole
          </div>
        </div>
      </nav>

      {{-- Sidebar Footer: User Profile & Direct Logout --}}
      @auth
        <div class="border-t border-gray-200 p-3 space-y-2 shrink-0">
          {{-- User Info --}}
          <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg bg-gray-50"
               :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-1.5' : ''"
               :title="sidebarCollapsed ? '{{ auth()->user()->name }} ({{ auth()->user()->roles->pluck('name')->join(', ') ?: (auth()->user()->department->name ?? 'User') }})' : ''">
            <span class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-semibold text-xs shrink-0 uppercase">
              {{ mb_substr(auth()->user()->name, 0, 2) }}
            </span>
            <div class="min-w-0 flex-1" x-show="!sidebarCollapsed || mobileOpen">
              <div class="text-sm font-semibold text-gray-900 truncate">
                {{ auth()->user()->name }}
              </div>
              <div class="text-xs text-gray-500 truncate">
                {{ auth()->user()->roles->pluck('name')->join(', ') ?: (auth()->user()->department->name ?? 'User') }}
              </div>
              @if(auth()->user()->department)
                <div class="text-[11px] text-gray-400 truncate">
                  {{ auth()->user()->department->name }}
                </div>
              @endif
            </div>
          </div>

          {{-- Direct Logout Button --}}
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    :title="sidebarCollapsed ? 'Logout' : ''"
                    class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 transition-colors"
                    :class="sidebarCollapsed && !mobileOpen ? 'justify-center px-2' : ''">
              {{-- Lucide LogOut --}}
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
              <span class="truncate" x-show="!sidebarCollapsed || mobileOpen">Logout</span>
            </button>
          </form>
        </div>
      @endauth
    </aside>

    {{-- ===== MAIN CONTENT ===== --}}
    <main class="flex-1 min-w-0">
      <div class="max-w-7xl mx-auto p-4 sm:p-6">
        @if(session('ok'))
          <div class="p-3 bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100 rounded mb-4" role="status" aria-live="polite">
            {{ session('ok') }}
          </div>
        @endif

        {{ $slot }}
      </div>
    </main>
  </div>

  {{-- ===== JS VENDOR (ORDER PENTING) ===== --}}
  <script src="{{ asset('vendor/polyfill/polyfill.min.js') }}"></script>
  <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
  <script src="{{ asset('vendor/bootstrap5/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
  <script src="{{ asset('vendor/datatables/dataTables.bootstrap5.min.js') }}"></script>

  {{-- Chart.js + plugin (Chart.js hanya sekali) --}}
  <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
  <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>

  <script src="{{ asset('vendor/sortable/Sortable.min.js') }}"></script>
  <script src="{{ asset('vendor/alpine/alpine.min.js') }}" defer></script>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      // register plugin datalabels global bila ada
      if (window.Chart && window.ChartDataLabels) { Chart.register(ChartDataLabels); }
      // datatables auto init
      if (window.jQuery && $.fn.dataTable) {
        $('.js-dt').each(function () {
          const $t = $(this);
          if (!$t.hasClass('dataTable')) $t.DataTable({ pageLength: 10, lengthChange: true, autoWidth: false, order: [] });
        });
      }
    });
  </script>

  {{-- stack halaman: ditempatkan PALING BAWAH agar vendor sudah siap --}}
  @stack('scripts')
</body>
</html>
