<!-- STEP 1: Informasi BASTK -->
<div x-show="step === 1" x-cloak>
    <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-3 sm:mb-4 pb-2 border-b-2 border-blue-500">
        Step 1: Informasi BASTK (Induk)
    </h2>
    <p class="text-xs sm:text-sm text-gray-500 mb-4 sm:mb-6">Data Utama Berita Acara Serah Terima Kendaraan</p>

    <!-- User Selection (created_by) -->
    <div class="mb-5 sm:mb-6">
        <label for="created_by" class="block text-sm font-medium text-gray-700 mb-2">
            Diisi Oleh (Pilih User) <span class="text-red-500">*</span>
        </label>
        <select name="created_by" id="created_by" class="w-full" required>
            <option value="">-- Pilih User --</option>
        </select>
        <p class="text-xs text-gray-500 mt-1">Ketik nama atau email user untuk mencari, lalu pilih.</p>
        @error('created_by')
            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5 sm:mb-6">
        <!-- Jenis BASTK -->
        <div>
            <label for="type_bastk" class="block text-sm font-medium text-gray-700 mb-2">
                Jenis BASTK <span class="text-red-500">*</span>
            </label>
            <select name="type_bastk" id="type_bastk" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                <option value="">-- Pilih Jenis --</option>
                <option value="serah" {{ old('type_bastk') == 'serah' ? 'selected' : '' }}>Penyerahan</option>
                <option value="terima" {{ old('type_bastk') == 'terima' ? 'selected' : '' }}>Pengambilan</option>
            </select>
            @error('type_bastk')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Kode BASTK -->
        <div>
            <label for="kode" class="block text-sm font-medium text-gray-700 mb-2">
                Kode BASTK <span class="text-red-500">*</span>
            </label>
            <select name="kode" id="kode" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                <option value="">-- Pilih Kode --</option>
                @foreach($kode as $key => $val)
                    <option value="{{ $key }}" {{ old('kode') == $key ? 'selected' : '' }}>{{ $val }}</option>
                @endforeach
            </select>
            @error('kode')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Pilih Unit -->
        <div>
            <label for="unit_id" class="block text-sm font-medium text-gray-700 mb-2">
                Pilih Unit <span class="text-red-500">*</span>
            </label>
            <select name="unit_id" id="unit_id" class="w-full" required>
                <option value="">-- Pilih Unit --</option>
            </select>
            <p class="text-xs text-gray-500 mt-1">Ketik nomor polisi atau tipe unit untuk mencari.</p>
            @error('unit_id')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5 sm:mb-6">
        <!-- Kepada -->
        <div>
            <label for="kepada" class="block text-sm font-medium text-gray-700 mb-2">
                Kepada <span class="text-red-500">*</span>
            </label>
            <input type="text" name="kepada" id="kepada" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" value="{{ old('kepada') }}" required placeholder="Nama penerima atau instansi yang dituju">
            @error('kepada')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- No HP -->
        <div>
            <label for="no_hp" class="block text-sm font-medium text-gray-700 mb-2">
                No HP
            </label>
            <input type="tel" name="no_hp" id="no_hp" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" value="{{ old('no_hp') }}" placeholder="Contoh: 08123456789" inputmode="tel">
            @error('no_hp')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Alamat -->
    <div class="mb-5 sm:mb-6">
        <label for="alamat" class="block text-sm font-medium text-gray-700 mb-2">Alamat</label>
        <textarea name="alamat" id="alamat" rows="2" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Alamat lengkap">{{ old('alamat') }}</textarea>
        @error('alamat')
            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5 sm:mb-6">
        <!-- Tanggal Serah -->
        <div x-data="{ v: @js(old('tgl_serah')) }" @bastk-form-reset.window="v = ''">
            <label for="tgl_serah" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Serah</label>
            <div class="flex items-center gap-2">
                <input type="date" name="tgl_serah" id="tgl_serah" x-model="v"
                       class="flex-1 min-w-0 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <button type="button" x-show="v" x-cloak @click="v = ''"
                        class="shrink-0 w-9 h-9 inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-500 hover:bg-gray-100 hover:text-gray-700 transition"
                        title="Kosongkan tanggal" aria-label="Kosongkan tanggal serah">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            @error('tgl_serah')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Tanggal Kembali -->
        <div x-data="{ v: @js(old('tgl_kembali')) }" @bastk-form-reset.window="v = ''">
            <label for="tgl_kembali" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Kembali</label>
            <div class="flex items-center gap-2">
                <input type="date" name="tgl_kembali" id="tgl_kembali" x-model="v"
                       class="flex-1 min-w-0 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <button type="button" x-show="v" x-cloak @click="v = ''"
                        class="shrink-0 w-9 h-9 inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-500 hover:bg-gray-100 hover:text-gray-700 transition"
                        title="Kosongkan tanggal" aria-label="Kosongkan tanggal kembali">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            @error('tgl_kembali')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5 sm:mb-6">
        <!-- Nama Penyerah -->
        <div>
            <label for="nama_penyerah" class="block text-sm font-medium text-gray-700 mb-2">Nama Penyerah</label>
            <input type="text" name="nama_penyerah" id="nama_penyerah" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" value="{{ old('nama_penyerah') }}">
            @error('nama_penyerah')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Nama Penerima -->
        <div>
            <label for="nama_penerima" class="block text-sm font-medium text-gray-700 mb-2">Nama Penerima</label>
            <input type="text" name="nama_penerima" id="nama_penerima" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" value="{{ old('nama_penerima') }}">
            @error('nama_penerima')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Kondisi Unit (Checkbox List) -->
    <div class="mb-5 sm:mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-2">
            Kondisi Unit <span class="text-red-500">*</span>
        </label>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 bg-gray-50 p-4 rounded-lg border border-gray-200">
            @foreach($kondisi as $kVal => $kLabel)
                <label class="inline-flex items-center space-x-2 text-sm text-gray-700 cursor-pointer">
                    <input type="checkbox" name="kondisi_unit[]" value="{{ $kVal }}"
                           x-model="kondisiSelected"
                           class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                    <span>{{ $kLabel }}</span>
                </label>
            @endforeach
        </div>
        @error('kondisi_unit')
            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>

    <!-- Exchange (Visible when 'exchange' is checked in kondisi_unit) -->
    <div class="mb-5 sm:mb-6" x-show="kondisiSelected.includes('exchange')" x-cloak>
        <label for="exchange" class="block text-sm font-medium text-gray-700 mb-2">
            Exchange Detail <span class="text-red-500">*</span>
        </label>
        <textarea name="exchange" id="exchange" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Rincian Exchange unit">{{ old('exchange') }}</textarea>
        @error('exchange')
            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>

    <!-- Step 1 Navigation -->
    <div class="flex justify-end mt-6 sm:mt-8">
        <button type="button" @click="goToStep(2)" class="w-full sm:w-auto px-5 sm:px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200 font-medium">
            Lanjut: Kelengkapan &amp; Kondisi &rarr;
        </button>
    </div>
</div>
