<!-- STEP 2: Kelengkapan & Kondisi Unit -->
<div x-show="step === 2" x-cloak>
    <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-3 sm:mb-4 pb-2 border-b-2 border-blue-500">
        Step 2: Kelengkapan &amp; Kondisi
    </h2>
    <p class="text-xs sm:text-sm text-gray-500 mb-4 sm:mb-6">
        Checklist Kelengkapan dan Status Unit
        <span class="block mt-1 text-gray-400">Pilih status untuk setiap item kelengkapan.</span>
    </p>

    @php
        // Susun data item kelengkapan (digabung dengan old input agar error validasi tidak menghilangkan pilihan)
        $oldItems  = old('items', []);
        $itemsJson = [];

        foreach ($kelengkapan as $index => $item) {
            $prev = $oldItems[$index] ?? [];

            $itemsJson[] = [
                'kelengkapan' => $item,
                'baik'        => !empty($prev['baik']),
                'rusak'       => !empty($prev['rusak']),
                'tidak_ada'   => !empty($prev['tidak_ada']),
                'jenis_bbm'   => $prev['jenis_bbm'] ?? '',
                'bbm'         => $prev['bbm'] ?? '',
                'km'          => $prev['km'] ?? '',
                'label_baik'  => match ($item) {
                    'Velg Ban'         => 'Original',
                    'Tutup Dop', 'Apar' => 'Ada',
                    default            => 'Baik',
                },
                'label_rusak' => $item === 'Velg Ban' ? 'Racing' : 'Rusak',
                'show_rusak'  => !in_array($item, ['Tutup Dop', 'Apar']),
                'show_tidak_ada' => $item !== 'Velg Ban',
                'is_bbm'      => $item === 'BBM & KM',
            ];
        }
    @endphp

    <div class="space-y-3 mb-5 sm:mb-6" x-data='{ items: @json($itemsJson) }'
         @bastk-form-reset.window="items.forEach(function (i) { i.baik = false; i.rusak = false; i.tidak_ada = false; i.jenis_bbm = ''; i.bbm = ''; i.km = ''; })">
        <template x-for="(item, index) in items" :key="item.kelengkapan">
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 sm:p-4">

                <!-- Nama kelengkapan -->
                <div class="mb-2 sm:mb-3">
                    <p class="text-sm font-semibold text-gray-800" x-text="item.kelengkapan"></p>
                    <input type="hidden" :name="`items[${index}][kelengkapan]`" :value="item.kelengkapan">
                </div>

                <!-- Special layout untuk BBM & KM -->
                <template x-if="item.is_bbm">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis BBM</label>
                            <select :name="`items[${index}][jenis_bbm]`" x-model="item.jenis_bbm"
                                    class="w-full text-sm px-3 py-2 border border-gray-300 rounded focus:ring-1 focus:ring-blue-500">
                                <option value="">-- Jenis BBM --</option>
                                <option value="Pertalite">Pertalite</option>
                                <option value="Pertamax">Pertamax</option>
                                <option value="Solar">Solar</option>
                                <option value="Dexlite">Dexlite</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">BBM (Bar)</label>
                            <select :name="`items[${index}][bbm]`" x-model="item.bbm"
                                    class="w-full text-sm px-3 py-2 border border-gray-300 rounded focus:ring-1 focus:ring-blue-500">
                                <option value="">-- Pilih Bar --</option>
                                <template x-for="b in 8" :key="b">
                                    <option :value="b" x-text="b + ' Bar'"></option>
                                </template>
                            </select>
                            <!-- Visual Bar Indicator -->
                            <div class="flex items-end gap-1 mt-2" x-show="item.bbm > 0">
                                <span class="text-[10px] text-gray-500 font-bold">E</span>
                                <template x-for="i in 8" :key="i">
                                    <div class="w-3 rounded-xs border transition-all duration-150"
                                         :style="'height: ' + (12 + i*2) + 'px;'"
                                         :class="i <= item.bbm ? 'bg-green-500 border-green-600' : 'bg-gray-200 border-gray-300'"></div>
                                </template>
                                <span class="text-[10px] text-gray-500 font-bold">F</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">KM Kendaraan</label>
                            <div class="flex items-center">
                                <input type="number" inputmode="numeric" :name="`items[${index}][km]`" x-model="item.km"
                                       onwheel="this.blur()"
                                       class="w-full text-sm px-3 py-2 border border-gray-300 rounded-l focus:ring-1 focus:ring-blue-500"
                                       placeholder="Contoh: 12345" min="0" step="1">
                                <span class="bg-gray-100 text-gray-500 text-xs px-3 py-2 border border-l-0 border-gray-300 rounded-r">km</span>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Status buttons: Baik / Rusak / Tidak Ada -->
                <template x-if="!item.is_bbm">
                    <div class="flex flex-wrap gap-2">
                        <label class="status-btn inline-flex items-center justify-center gap-1.5 px-3 py-2 border rounded-lg cursor-pointer text-xs font-medium transition"
                               :class="item.baik ? 'bg-green-600 text-white border-green-600' : 'text-green-700 bg-green-50 border-green-300'">
                            <input type="checkbox" :name="`items[${index}][baik]`" value="1"
                                   x-model="item.baik" @change="if (item.baik) { item.rusak = false; item.tidak_ada = false; }"
                                   class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 shrink-0">
                            <span x-text="item.label_baik"></span>
                        </label>

                        <label x-show="item.show_rusak"
                               class="status-btn inline-flex items-center justify-center gap-1.5 px-3 py-2 border rounded-lg cursor-pointer text-xs font-medium transition"
                               :class="item.rusak ? 'bg-yellow-500 text-white border-yellow-500' : 'text-yellow-700 bg-yellow-50 border-yellow-300'">
                            <input type="checkbox" :name="`items[${index}][rusak]`" value="1"
                                   x-model="item.rusak" @change="if (item.rusak) { item.baik = false; item.tidak_ada = false; }"
                                   class="h-4 w-4 rounded border-gray-300 text-yellow-600 focus:ring-yellow-500 shrink-0">
                            <span x-text="item.label_rusak"></span>
                        </label>

                        <label x-show="item.show_tidak_ada"
                               class="status-btn inline-flex items-center justify-center gap-1.5 px-2 py-2 border rounded-lg cursor-pointer text-xs font-medium transition whitespace-nowrap"
                               :class="item.tidak_ada ? 'bg-slate-600 text-white border-slate-600' : 'text-slate-600 bg-slate-50 border-slate-300'">
                            <input type="checkbox" :name="`items[${index}][tidak_ada]`" value="1"
                                   x-model="item.tidak_ada" @change="if (item.tidak_ada) { item.baik = false; item.rusak = false; }"
                                   class="h-4 w-4 rounded border-gray-300 text-slate-600 focus:ring-slate-500 shrink-0">
                            <span>Tdk Ada</span>
                        </label>
                    </div>
                </template>
            </div>
        </template>
    </div>

    <!-- Keterangan Tambahan Step 2 -->
    <div class="mb-5 sm:mb-6">
        <label for="keterangan" class="block text-sm font-medium text-gray-700 mb-2">Keterangan Catatan Kelengkapan</label>
        <textarea name="keterangan" id="keterangan" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Catatan tambahan mengenai kondisi fisik unit...">{{ old('keterangan') }}</textarea>
        @error('keterangan')
            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>

    <!-- Step 2 Navigation -->
    <div class="flex flex-col sm:flex-row sm:justify-between gap-3 mt-6 sm:mt-8">
        <button type="button" @click="goToStep(1)" class="w-full sm:w-auto px-5 sm:px-6 py-3 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition duration-200 font-medium">
            &larr; Kembali ke Informasi BASTK
        </button>
        <button type="button" @click="goToStep(3)" class="w-full sm:w-auto px-5 sm:px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200 font-medium">
            Lanjut: Dokumentasi Foto &rarr;
        </button>
    </div>
</div>
