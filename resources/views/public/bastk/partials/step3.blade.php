<!-- STEP 3: Dokumentasi Foto -->
<div x-show="step === 3" x-cloak>
    <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-3 sm:mb-4 pb-2 border-b-2 border-blue-500">
        Step 3: Dokumentasi Foto
    </h2>
    <p class="text-xs sm:text-sm text-gray-500 mb-4 sm:mb-6">
        Foto Fisik Unit dan Dokumen Pendukung
        <span class="block mt-1 text-gray-400">Ambil langsung dari kamera atau pilih dari galeri. Foto yang sudah dipilih bisa ditambah lagi tanpa menghapus yang lama.</span>
    </p>

    @php
        $fotoSingle = [
            'unit_depan' => 'Foto Unit Depan',
            'unit_belakang' => 'Foto Unit Belakang',
            'unit_samping_kanan' => 'Foto Samping Kanan',
            'unit_samping_kiri' => 'Foto Samping Kiri',
            'kabin_depan' => 'Foto Kabin Depan',
            'kabin_tengah' => 'Foto Kabin Tengah',
            'kabin_belakang' => 'Foto Kabin Belakang',
            'dashboard' => 'Foto Dashboard',
            'odometer' => 'Foto Odometer',
            'buku_service' => 'Foto Buku Service',
            'manual_book' => 'Foto Manual Book',
            'ban_serep' => 'Foto Ban Serep',
            'stnk_depan' => 'Foto STNK Depan',
            'stnk_belakang' => 'Foto STNK Belakang',
            'no_rangka' => 'Foto No. Rangka',
            'no_mesin' => 'Foto No. Mesin',
            'bastk' => 'File Scan BASTK',
        ];
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-5 sm:mb-6">
        @foreach($fotoSingle as $field => $label)
            <div class="bg-gray-50 p-3 sm:p-4 rounded-lg border border-gray-200 flex flex-col">

                <span class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $label }}
                </span>

                {{-- 
                    Input file hanya sebagai PICKER (tanpa name).
                    File asli disimpan di store JS (BastkFiles) supaya bisa
                    ditambah/dihapus, lalu disalin ke input tersembunyi
                    'sync_single_*' saat form disubmit.
                    DataTransfer hanya bisa diset via JS, bukan atribut HTML.
                --}}
                <div class="grid grid-cols-2 gap-2">
                    <label class="relative inline-flex items-center justify-center gap-1.5 px-2 py-2.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 active:bg-blue-800 transition text-xs font-medium cursor-pointer overflow-hidden">
                        <svg class="w-4 h-4 shrink-0 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h1.5l1.5-2h9L19 7h.5a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <circle cx="12" cy="13" r="3.5"/>
                        </svg>
                        <span class="pointer-events-none">Kamera</span>
                        <input type="file" id="pick_cam_{{ $field }}"
                               accept="image/*" capture="environment" x-ref="camInput"
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                               @change="window.pickSingle('{{ $field }}', $event.target, 'cam')">
                    </label>

                    <label class="relative inline-flex items-center justify-center gap-1.5 px-2 py-2.5 bg-gray-500 text-white rounded-lg hover:bg-gray-600 active:bg-gray-700 transition text-xs font-medium cursor-pointer overflow-hidden">
                        <svg class="w-4 h-4 shrink-0 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V8a2 2 0 012-2z"/>
                        </svg>
                        <span class="pointer-events-none">Galeri</span>
                        <input type="file" id="pick_gal_{{ $field }}"
                               accept="image/*" x-ref="galInput"
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                               @change="window.pickSingle('{{ $field }}', $event.target, 'gal')">
                    </label>
                </div>

                <!-- Input tersembunyi yang benar-benar dikirim ke server -->
                <input type="file" name="dokumentasi[{{ $field }}]" id="sync_single_{{ $field }}" class="hidden">

                <!-- Status file -->
                <p id="status_{{ $field }}" class="text-[11px] text-gray-500 mt-2 truncate" style="display: none"></p>

                <!-- Preview single + tombol hapus (trash) -->
                <div id="preview_wrap_{{ $field }}" class="relative mt-2 self-start w-fit" style="display: none">
                    <img id="preview_{{ $field }}" class="rounded-lg border border-gray-300 max-h-32 max-w-32 object-cover bg-white"
                         alt="Preview {{ $label }}">
                    <button type="button"
                            @click="window.removeSinglePreview('{{ $field }}')"
                            class="absolute -top-2 -right-2 w-7 h-7 inline-flex items-center justify-center rounded-full bg-red-600 text-white shadow-md hover:bg-red-700 active:bg-red-800 transition z-10"
                            title="Hapus foto" aria-label="Hapus foto {{ $label }}">
                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Multiple Files: Kerusakan & Tools -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5 sm:mb-6">
        @foreach(['kerusakan' => 'Foto Kerusakan (Bisa Banyak)', 'tools' => 'Foto Tools / Peralatan (Bisa Banyak)'] as $multiField => $multiLabel)
            <div class="bg-gray-50 p-3 sm:p-4 rounded-lg border border-gray-200 flex flex-col">

                <span class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $multiLabel }}
                </span>

                <div class="grid grid-cols-2 gap-2">
                    <label class="relative inline-flex items-center justify-center gap-1.5 px-2 py-2.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 active:bg-blue-800 transition text-xs font-medium cursor-pointer overflow-hidden">
                        <svg class="w-4 h-4 shrink-0 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h1.5l1.5-2h9L19 7h.5a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <circle cx="12" cy="13" r="3.5"/>
                        </svg>
                        <span class="pointer-events-none">Kamera</span>
                        <input type="file" id="pick_cam_{{ $multiField }}"
                               accept="image/*" capture="environment" multiple x-ref="camInput"
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                               @change="window.appendMultiFiles('{{ $multiField }}', $event.target, 'cam')">
                    </label>

                    <label class="relative inline-flex items-center justify-center gap-1.5 px-2 py-2.5 bg-gray-500 text-white rounded-lg hover:bg-gray-600 active:bg-gray-700 transition text-xs font-medium cursor-pointer overflow-hidden">
                        <svg class="w-4 h-4 shrink-0 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V8a2 2 0 012-2z"/>
                        </svg>
                        <span class="pointer-events-none">Galeri</span>
                        <input type="file" id="pick_gal_{{ $multiField }}"
                               accept="image/*" multiple x-ref="galInput"
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                               @change="window.appendMultiFiles('{{ $multiField }}', $event.target, 'gal')">
                    </label>
                </div>

                <!-- Input tersembunyi yang benar-benar dikirim ke server -->
                <input type="file" name="dokumentasi[{{ $multiField }}][]" id="sync_multi_{{ $multiField }}" multiple class="hidden">

                <!-- Status file -->
                <p id="status_multi_{{ $multiField }}" class="text-[11px] text-gray-500 mt-2" style="display: none"></p>

                <!-- Preview thumbnails (multiple) -->
                <div id="preview_{{ $multiField }}" class="grid grid-cols-3 gap-2 mt-2 w-full" style="display: none"></div>
            </div>
        @endforeach
    </div>

    <!-- Step 3 Navigation & Submit -->
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mt-6 sm:mt-8">
        <button type="button" @click="goToStep(2)" class="w-full sm:w-auto px-5 sm:px-6 py-3 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition duration-200 font-medium">
            &larr; Kembali ke Kelengkapan &amp; Kondisi
        </button>
        <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
            <button type="button" id="resetFormBtn" @click="showResetDialog = true"
                    class="w-full sm:w-auto px-5 sm:px-6 py-3 bg-gray-400 text-white rounded-lg hover:bg-gray-500 transition duration-200 font-medium">
                Reset Form
            </button>
            <button type="submit" id="submitBtn" class="w-full sm:w-auto px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200 font-medium">
                Simpan BASTK
            </button>
        </div>
    </div>
</div>
