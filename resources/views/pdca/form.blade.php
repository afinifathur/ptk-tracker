<x-layouts.app>
  @php
    $isRecurringOld = old('is_recurring', $pdca->is_recurring ? '1' : '0');
    $isStandardizedOld = old('is_standardized', $pdca->is_standardized === null ? '1' : ($pdca->is_standardized ? '1' : '0'));
  @endphp

  <div class="space-y-6"
       x-data="{
         isRecurring: '{{ $isRecurringOld }}' === '1',
         isStandardized: '{{ $isStandardizedOld }}' === '1'
       }">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-gray-900">Laporan PDCA — {{ $ptk->number }}</h1>
        <p class="text-sm text-gray-500">{{ $ptk->title }} ({{ $ptk->department->name ?? '-' }})</p>
      </div>
      <a href="{{ route('pdca.index') }}" class="text-sm text-gray-600 hover:underline no-underline">← Kembali ke Daftar</a>
    </div>

    @if($pdca->last_reject_reason)
      <div class="p-4 rounded-lg border border-amber-200 bg-amber-50 text-amber-900 text-sm">
        <div class="font-semibold">Dikembalikan untuk Revisi ({{ strtoupper($pdca->last_reject_stage ?? 'approval') }}):</div>
        <div class="mt-1">{{ $pdca->last_reject_reason }}</div>
      </div>
    @endif

    @if($errors->any())
      <div class="p-4 rounded-lg border border-red-200 bg-red-50 text-red-700 text-sm">
        <div class="font-semibold mb-1">Mohon lengkapi field berikut sebelum Submit:</div>
        <ul class="list-disc ml-5 space-y-0.5">
          @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('pdca.save', $ptk) }}" class="space-y-6">
      @csrf

      {{-- A. RIWAYAT MASALAH --}}
      <section class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm space-y-4">
        <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">A. Riwayat Masalah</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label for="last_occurrence_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal terakhir kejadian sebelum PTK</label>
            <input id="last_occurrence_date" type="date" name="last_occurrence_date"
                   value="{{ old('last_occurrence_date', optional($pdca->last_occurrence_date)->format('Y-m-d')) }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @error('last_occurrence_date') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Apakah masalah berulang setelah PTK Completed?</label>
            <div class="flex items-center gap-4 pt-2 text-sm">
              <label class="inline-flex items-center gap-1.5">
                <input type="radio" name="is_recurring" value="0" x-on:change="isRecurring = false" @checked($isRecurringOld === '0')>
                <span>Tidak</span>
              </label>
              <label class="inline-flex items-center gap-1.5">
                <input type="radio" name="is_recurring" value="1" x-on:change="isRecurring = true" @checked($isRecurringOld === '1')>
                <span>Ya</span>
              </label>
            </div>
            @error('is_recurring') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>

          <div x-show="isRecurring" x-cloak>
            <label for="recurrence_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal kejadian berulang (setelah PTK Completed)</label>
            <input id="recurrence_date" type="date" name="recurrence_date"
                   value="{{ old('recurrence_date', optional($pdca->recurrence_date)->format('Y-m-d')) }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @error('recurrence_date') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
        </div>

        <div>
          <label for="occurrence_notes" class="block text-sm font-medium text-gray-700 mb-1">Keterangan kejadian</label>
          <textarea id="occurrence_notes" name="occurrence_notes" rows="3"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('occurrence_notes', $pdca->occurrence_notes) }}</textarea>
          @error('occurrence_notes') <small class="text-red-600">{{ $message }}</small> @enderror
        </div>
      </section>

      {{-- B. PERUBAHAN --}}
      <section class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm space-y-4">
        <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">B. Perubahan</h2>

        <div>
          <label for="change_type" class="block text-sm font-medium text-gray-700 mb-1">Jenis perubahan</label>
          <input id="change_type" type="text" name="change_type"
                 value="{{ old('change_type', $pdca->change_type) }}"
                 placeholder="Contoh: Metode Kerja / Parameter Mesin / Material / Desain"
                 class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
          @error('change_type') <small class="text-red-600">{{ $message }}</small> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label for="previous_condition" class="block text-sm font-medium text-gray-700 mb-1">Kondisi sebelumnya</label>
            <textarea id="previous_condition" name="previous_condition" rows="3"
                      class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('previous_condition', $pdca->previous_condition) }}</textarea>
            @error('previous_condition') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
          <div>
            <label for="new_condition" class="block text-sm font-medium text-gray-700 mb-1">Kondisi terbaru</label>
            <textarea id="new_condition" name="new_condition" rows="3"
                      class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('new_condition', $pdca->new_condition) }}</textarea>
            @error('new_condition') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
        </div>
      </section>

      {{-- C. STANDARDISASI SOP/WI --}}
      <section class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm space-y-4">
        <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">C. Standardisasi SOP/WI</h2>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Status Standardisasi</label>
          <div class="flex flex-wrap items-center gap-4 text-sm">
            <label class="inline-flex items-center gap-1.5">
              <input type="radio" name="is_standardized" value="1" x-on:change="isStandardized = true" @checked($isStandardizedOld === '1')>
              <span>Sudah distandardisasi</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
              <input type="radio" name="is_standardized" value="0" x-on:change="isStandardized = false" @checked($isStandardizedOld === '0')>
              <span>Belum distandardisasi</span>
            </label>
          </div>
          @error('is_standardized') <small class="text-red-600">{{ $message }}</small> @enderror
        </div>

        <div x-show="isStandardized" class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label for="sop_name" class="block text-sm font-medium text-gray-700 mb-1">Nama dokumen</label>
            <input id="sop_name" type="text" name="sop_name" value="{{ old('sop_name', $pdca->sop_name) }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @error('sop_name') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
          <div>
            <label for="sop_number" class="block text-sm font-medium text-gray-700 mb-1">Nomor dokumen</label>
            <input id="sop_number" type="text" name="sop_number" value="{{ old('sop_number', $pdca->sop_number) }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @error('sop_number') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
          <div>
            <label for="sop_revision" class="block text-sm font-medium text-gray-700 mb-1">Revisi</label>
            <input id="sop_revision" type="text" name="sop_revision" value="{{ old('sop_revision', $pdca->sop_revision) }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @error('sop_revision') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
          <div>
            <label for="sop_section" class="block text-sm font-medium text-gray-700 mb-1">Bab/bagian</label>
            <input id="sop_section" type="text" name="sop_section" value="{{ old('sop_section', $pdca->sop_section) }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @error('sop_section') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
          <div>
            <label for="sop_section_title" class="block text-sm font-medium text-gray-700 mb-1">Judul bagian</label>
            <input id="sop_section_title" type="text" name="sop_section_title" value="{{ old('sop_section_title', $pdca->sop_section_title) }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @error('sop_section_title') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
          <div>
            <label for="sop_link" class="block text-sm font-medium text-gray-700 mb-1">Link dokumen manual (opsional)</label>
            <input id="sop_link" type="text" name="sop_link" value="{{ old('sop_link', $pdca->sop_link) }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @error('sop_link') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
        </div>

        <div>
          <label for="sop_change_notes" class="block text-sm font-medium text-gray-700 mb-1">
            Keterangan perubahan <span x-show="!isStandardized" class="text-red-600">(Wajib jika belum distandardisasi)</span>
          </label>
          <textarea id="sop_change_notes" name="sop_change_notes" rows="3"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('sop_change_notes', $pdca->sop_change_notes) }}</textarea>
          @error('sop_change_notes') <small class="text-red-600">{{ $message }}</small> @enderror
        </div>
      </section>

      {{-- D. VERIFIKASI QA --}}
      <section class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm space-y-4">
        <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">D. Verifikasi QA</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
          @foreach ([
            'sop_available_on_site' => 'SOP/WI tersedia di area kerja?',
            'operator_aware' => 'Operator mengetahui perubahan?',
            'process_matches_sop' => 'Proses aktual sesuai SOP/WI?',
            'parameter_matches_standard' => 'Parameter aktual sesuai standar?',
          ] as $boolCol => $boolLabel)
            @php $val = old($boolCol, $pdca->{$boolCol} === null ? '' : ($pdca->{$boolCol} ? '1' : '0')); @endphp
            <div class="p-3 rounded-lg border border-gray-200 bg-gray-50">
              <div class="font-medium text-gray-700 mb-2">{{ $boolLabel }}</div>
              <div class="flex items-center gap-4">
                <label class="inline-flex items-center gap-1.5">
                  <input type="radio" name="{{ $boolCol }}" value="1" @checked($val === '1')>
                  <span>Ya</span>
                </label>
                <label class="inline-flex items-center gap-1.5">
                  <input type="radio" name="{{ $boolCol }}" value="0" @checked($val === '0')>
                  <span>Tidak</span>
                </label>
              </div>
              @error($boolCol) <small class="text-red-600 block mt-1">{{ $message }}</small> @enderror
            </div>
          @endforeach
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label for="verification_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal pemeriksaan</label>
            <input id="verification_date" type="date" name="verification_date"
                   value="{{ old('verification_date', optional($pdca->verification_date)->format('Y-m-d')) }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @error('verification_date') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
          <div>
            <label for="verification_area" class="block text-sm font-medium text-gray-700 mb-1">Area pemeriksaan</label>
            <input id="verification_area" type="text" name="verification_area"
                   value="{{ old('verification_area', $pdca->verification_area) }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @error('verification_area') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label for="qa_findings" class="block text-sm font-medium text-gray-700 mb-1">Temuan QA</label>
            <textarea id="qa_findings" name="qa_findings" rows="3"
                      class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('qa_findings', $pdca->qa_findings) }}</textarea>
            @error('qa_findings') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
          <div>
            <label for="follow_up_recommendation" class="block text-sm font-medium text-gray-700 mb-1">Rekomendasi tindak lanjut</label>
            <textarea id="follow_up_recommendation" name="follow_up_recommendation" rows="3"
                      class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('follow_up_recommendation', $pdca->follow_up_recommendation) }}</textarea>
            @error('follow_up_recommendation') <small class="text-red-600">{{ $message }}</small> @enderror
          </div>
        </div>
      </section>

      {{-- ACTIONS --}}
      <div class="flex flex-wrap items-center gap-3">
        <button type="submit" name="action" value="draft"
                class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
          Simpan Draft
        </button>
        <button type="submit" name="action" value="submit"
                class="px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700">
          Submit Laporan PDCA
        </button>
      </div>
    </form>
  </div>
</x-layouts.app>
