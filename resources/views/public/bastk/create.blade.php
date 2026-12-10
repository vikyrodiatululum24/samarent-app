<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Form BASTK - Berita Acara Serah Terima Kendaraan</title>

    <link rel="icon" type="image/png" href="{{ asset('images/icon.png') }}">

    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <!-- jQuery (required for Select2) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        /* Alpine x-cloak — mencegah flicker konten sebelum Alpine ready */
        [x-cloak] { display: none !important; }

        .preview-image {
            max-width: 100%;
            max-height: 260px;
            margin-top: 10px;
        }

        /* Thumbnail preview dokumentasi */
        .preview-image.max-w-32 {
            max-width: 8rem;
            max-height: 8rem;
            object-fit: cover;
        }

        /* Select2 Custom Styling */
        .select2-container--default .select2-selection--single {
            height: 44px;
            border: 1px solid #D1D5DB;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 28px;
            padding-left: 0;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 42px;
            right: 10px;
        }

        .select2-dropdown {
            border: 1px solid #D1D5DB;
            border-radius: 0.5rem;
        }

        .select2-container--default .select2-search--dropdown .select2-search__field {
            border: 1px solid #D1D5DB;
            border-radius: 0.375rem;
            padding: 0.5rem;
        }

        .select2-container {
            width: 100% !important;
        }

        /* Loading Overlay */
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }

        .loading-overlay.active {
            display: flex;
        }

        .loading-content {
            text-align: center;
            background: white;
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            max-width: 340px;
            width: 100%;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3B82F6;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Hilangkan tombol spinner bawaan browser pada input number */
        input[type=number]::-webkit-outer-spin-button,
        input[type=number]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type=number] {
            -moz-appearance: textfield;
        }

        /* Tanggal format Indonesia (dd/mm/yyyy) */
        input[type=date]::-webkit-calendar-picker-indicator {
            cursor: pointer;
        }
        input[type=date] {
            min-height: 42px;
        }
        @media (min-width: 640px) {
            input[type=date] {
                min-height: 42px;
            }
        }

        /* Tombol pilihan status (Baik/Rusak/Tidak Ada) */
        .status-btn {
            flex: 1 1 0;
            min-width: 0;
        }

        /* Placeholder Select2: jangan terpotong di mobile */
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 28px;
            padding-left: 0;
            padding-right: 22px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        /* Error highlight untuk Select2 & checkbox group */
        .select2-error .select2-selection--single {
            border-color: #EF4444 !important;
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2);
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Toast Notification Container -->
    <div id="bastkToast"
         role="alert"
         aria-live="assertive"
         class="fixed top-4 right-4 left-4 sm:left-auto sm:w-96 z-[10000] hidden transition-all duration-300 transform translate-y-0 opacity-100">
        <div class="bg-white border-l-4 border-red-500 rounded-lg shadow-xl ring-1 ring-black/10 p-4 flex items-start gap-3">
            <div class="shrink-0 text-red-500 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <p id="bastkToastTitle" class="text-sm font-bold text-gray-900">Form Belum Lengkap</p>
                <p id="bastkToastMessage" class="text-xs text-gray-600 mt-0.5"></p>
                <ul id="bastkToastList" class="mt-1.5 text-xs text-red-700 list-disc list-inside space-y-0.5"></ul>
            </div>
            <button type="button" id="bastkToastClose"
                    class="shrink-0 text-gray-400 hover:text-gray-600 transition p-0.5 rounded"
                    aria-label="Tutup notifikasi">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-content">
            <div class="spinner"></div>
            <h3 class="text-lg font-bold text-gray-800 mb-2 sm:text-xl">Mohon Tunggu...</h3>
            <p class="text-sm text-gray-600 mb-1">Sedang mengupload dan memproses data BASTK</p>
            <p class="text-xs text-gray-500">Jangan tutup halaman ini</p>
        </div>
    </div>

    <div class="min-h-screen py-4 sm:py-8 px-3 sm:px-4" x-data="bastkWizard()"
         @bastk-go-to-step.window="goToStep($event.detail, false)"
         @bastk-form-reset.window="kondisiSelected = []; showResetDialog = false;">
        <div class="max-w-5xl mx-auto">

            <!-- Header -->
            <div class="bg-white rounded-lg shadow-md p-4 sm:p-6 mb-4 sm:mb-6">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 text-center">Form BASTK</h1>
                <p class="text-sm sm:text-base text-gray-600 text-center mt-1 sm:mt-2">
                    Berita Acara Serah Terima Kendaraan
                </p>
            </div>

            <!-- Success Message -->
            @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4 sm:mb-6 rounded-sm">
                <p class="font-bold">Berhasil!</p>
                <p class="text-sm">{{ session('success') }}</p>
            </div>
            @endif

            <!-- Error Message -->
            @if(session('error'))
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 sm:mb-6 rounded-sm">
                <p class="font-bold">Error!</p>
                <p class="text-sm">{{ session('error') }}</p>
            </div>
            @endif

            <!-- Validation Errors -->
            @if($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 sm:mb-6 rounded-sm">
                <p class="font-bold">Terdapat kesalahan:</p>
                <ul class="list-disc list-inside mt-2 text-sm space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <!-- Wizard Progress Steps Partial -->
            @include('public.bastk.partials.progress')

            <!-- Form -->
            <div class="bg-white rounded-lg shadow-md p-4 sm:p-6">
                <form action="{{ route('bastk.store') }}" method="POST" enctype="multipart/form-data" id="bastkForm" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    {{-- Honeypot: field tersembunyi yang hanya diisi bot. Jangan diubah/dihapus. --}}
                    <div class="hidden" aria-hidden="true">
                        <label for="website_url">Website</label>
                        <input type="text" id="website_url" name="website_url" value="" tabindex="-1" autocomplete="off">
                    </div>

                    <!-- Step 1 Partial -->
                    @include('public.bastk.partials.step1')

                    <!-- Step 2 Partial -->
                    @include('public.bastk.partials.step2')

                    <!-- Step 3 Partial -->
                    @include('public.bastk.partials.step3')
                </form>
            </div>

            <!-- Footer -->
            <div class="text-center mt-6 text-gray-600 text-xs sm:text-sm">
                <p>&copy; {{ date('Y') }} servicesamarent.com. All rights reserved.</p>
            </div>

            <!-- Dialog Konfirmasi Reset Form -->
            <div x-show="showResetDialog"
                 x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center p-4"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="resetDialogTitle"
                 @keydown.escape.window="showResetDialog = false">

                <!-- Backdrop -->
                <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm"
                     x-show="showResetDialog"
                     @click="showResetDialog = false"
                     x-transition.opacity></div>

                <!-- Panel -->
                <div class="relative w-full max-w-sm bg-white rounded-xl shadow-2xl p-5 sm:p-6"
                     x-show="showResetDialog"
                     x-transition.scale.origin.center>

                    <div class="flex items-start gap-3 mb-4">
                        <div class="shrink-0 w-10 h-10 rounded-full bg-red-100 flex items-center justify-center">
                            <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h3 id="resetDialogTitle" class="text-base font-bold text-gray-900">Reset Form?</h3>
                            <p class="text-sm text-gray-600 mt-1">
                                Semua data yang sudah diisi akan dikosongkan dan tidak bisa dikembalikan.
                            </p>
                        </div>
                    </div>

                    <ul class="text-xs text-gray-600 bg-gray-50 rounded-lg p-3 mb-4 space-y-1">
                        <li class="flex items-start gap-1.5">
                            <span class="text-red-500 mt-0.5">&bull;</span> Data identitas, unit, dan tanggal dikosongkan
                        </li>
                        <li class="flex items-start gap-1.5">
                            <span class="text-red-500 mt-0.5">&bull;</span> Checklist kondisi unit dihapus
                        </li>
                        <li class="flex items-start gap-1.5">
                            <span class="text-red-500 mt-0.5">&bull;</span> Semua foto dokumentasi dihapus
                        </li>
                    </ul>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                        <button type="button"
                                @click="showResetDialog = false"
                                class="w-full sm:w-auto px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition duration-200 font-medium text-sm">
                            Batal
                        </button>
                        <button type="button"
                                id="confirmResetBtn"
                                @click="showResetDialog = false; window.resetEntireForm()"
                                class="w-full sm:w-auto px-4 py-2.5 bg-red-600 hover:bg-red-700 active:bg-red-800 text-white rounded-lg transition duration-200 font-medium text-sm">
                            Ya, Reset Form
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Alpine.js Wizard Controller
        function bastkWizard() {
            return {
                step: 1,
                kondisiSelected: @json(old('kondisi_unit', [])),
                showResetDialog: false,
                goToStep(newStep, scrollTop = true) {
                    if (newStep >= 1 && newStep <= 3) {
                        this.step = newStep;
                        if (scrollTop) {
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        }
                    }
                }
            };
        }

        // Alpine.js Item Row Component (Mutual exclusion for checkboxes)
        function itemRow(name) {
            return {
                baik: false,
                rusak: false,
                tidakAda: false,
                bbmBars: '',
                onBaikChange() {
                    if (this.baik) {
                        this.rusak = false;
                        this.tidakAda = false;
                    }
                },
                onRusakChange() {
                    if (this.rusak) {
                        this.baik = false;
                        this.tidakAda = false;
                    }
                },
                onTidakAdaChange() {
                    if (this.tidakAda) {
                        this.baik = false;
                        this.rusak = false;
                    }
                }
            };
        }

        // Initialize Select2 & Form Handlers
        $(document).ready(function() {
            const token = @json($token);

            // Select2 AJAX untuk User (created_by)
            $('#created_by').select2({
                placeholder: 'Cari nama / email user',
                allowClear: true,
                width: '100%',
                delay: 300,
                minimumInputLength: 2,
                ajax: {
                    url: '{{ route('bastk.search-users') }}',
                    type: 'GET',
                    dataType: 'json',
                    data: function (params) {
                        return { q: params.term || '', token: token };
                    },
                    processResults: function (data) {
                        return { results: data.results || [] };
                    },
                    cache: true
                },
                language: {
                    noResults: function() { return "User tidak ditemukan"; },
                    searching: function() { return "Mencari..."; },
                    inputTooShort: function() { return "Ketik minimal 2 huruf"; }
                }
            });

            // Select2 AJAX untuk Unit
            $('#unit_id').select2({
                placeholder: 'Cari nopol / tipe unit',
                allowClear: true,
                width: '100%',
                delay: 300,
                minimumInputLength: 2,
                ajax: {
                    url: '{{ route('bastk.search-units') }}',
                    type: 'GET',
                    dataType: 'json',
                    data: function (params) {
                        return { q: params.term || '', token: token };
                    },
                    processResults: function (data) {
                        return { results: data.results || [] };
                    },
                    cache: true
                },
                language: {
                    noResults: function() { return "Unit tidak ditemukan"; },
                    searching: function() { return "Mencari..."; },
                    inputTooShort: function() { return "Ketik minimal 2 huruf"; }
                }
            });

            // Restore pilihan lama (old input) setelah Select2 ter-init
            @if($oldUser)
                $('#created_by').append($('<option>', {
                    value: @json($oldUser['id']),
                    text: @json($oldUser['text']),
                    selected: true
                })).trigger('change');
            @endif

            @if($oldUnit)
                $('#unit_id').append($('<option>', {
                    value: @json($oldUnit['id']),
                    text: @json($oldUnit['text']),
                    selected: true
                })).trigger('change');
            @endif

            // Toast helper
            let toastTimer = null;
            function hideValidationToast() {
                $('#bastkToast').addClass('hidden');
                if (toastTimer) {
                    clearTimeout(toastTimer);
                    toastTimer = null;
                }
            }

            function showValidationToast(missingFields) {
                if (toastTimer) {
                    clearTimeout(toastTimer);
                }

                $('#bastkToastTitle').text('Form Belum Lengkap');
                $('#bastkToastMessage').text('Silakan lengkapi field wajib berikut sebelum menyimpan:');

                const $list = $('#bastkToastList').empty();
                missingFields.forEach(function(item) {
                    $list.append($('<li>').text(item.label));
                });

                $('#bastkToast').removeClass('hidden');

                toastTimer = setTimeout(function() {
                    hideValidationToast();
                }, 7000);
            }

            $('#bastkToastClose').on('click', hideValidationToast);

            function setFieldError($el, isSelect2) {
                if (isSelect2) {
                    $el.next('.select2-container').addClass('select2-error');
                } else {
                    $el.addClass('border-red-500 ring-2 ring-red-200');
                }
            }

            function clearFieldErrors() {
                $('#created_by, #unit_id').next('.select2-container').removeClass('select2-error');
                $('#type_bastk, #kode, #kepada, #exchange').removeClass('border-red-500 ring-2 ring-red-200');
                $('input[name="kondisi_unit[]"]').first().closest('.grid').removeClass('border-red-500 ring-2 ring-red-200');
            }

            // Hapus highlight merah otomatis saat field mulai diisi
            $('#created_by, #unit_id').on('change', function() {
                if ($(this).val()) {
                    $(this).next('.select2-container').removeClass('select2-error');
                }
            });
            $('#type_bastk, #kode, #kepada, #exchange').on('input change', function() {
                if ($.trim($(this).val())) {
                    $(this).removeClass('border-red-500 ring-2 ring-red-200');
                }
            });
            $('input[name="kondisi_unit[]"]').on('change', function() {
                if ($('input[name="kondisi_unit[]"]:checked').length > 0) {
                    $('input[name="kondisi_unit[]"]').first().closest('.grid').removeClass('border-red-500 ring-2 ring-red-200');
                }
            });

            function validateRequiredFields() {
                clearFieldErrors();
                const missing = [];

                const $createdBy = $('#created_by');
                if (!$createdBy.val()) {
                    setFieldError($createdBy, true);
                    missing.push({ label: 'Diisi Oleh (Pilih User)', target: $createdBy.next('.select2-container') });
                }

                const $typeBastk = $('#type_bastk');
                if (!$typeBastk.val()) {
                    setFieldError($typeBastk, false);
                    missing.push({ label: 'Jenis BASTK', target: $typeBastk });
                }

                const $kode = $('#kode');
                if (!$kode.val()) {
                    setFieldError($kode, false);
                    missing.push({ label: 'Kode BASTK', target: $kode });
                }

                const $unitId = $('#unit_id');
                if (!$unitId.val()) {
                    setFieldError($unitId, true);
                    missing.push({ label: 'Pilih Unit', target: $unitId.next('.select2-container') });
                }

                const $kepada = $('#kepada');
                if (!$.trim($kepada.val())) {
                    setFieldError($kepada, false);
                    missing.push({ label: 'Kepada', target: $kepada });
                }

                const $kondisiChecked = $('input[name="kondisi_unit[]"]:checked');
                if ($kondisiChecked.length === 0) {
                    const $kondisiGrid = $('input[name="kondisi_unit[]"]').first().closest('.grid');
                    setFieldError($kondisiGrid, false);
                    missing.push({ label: 'Kondisi Unit (pilih minimal 1)', target: $kondisiGrid });
                }

                const isExchangeChecked = $('input[name="kondisi_unit[]"][value="exchange"]').is(':checked');
                const $exchange = $('#exchange');
                if (isExchangeChecked && !$.trim($exchange.val())) {
                    setFieldError($exchange, false);
                    missing.push({ label: 'Exchange Detail', target: $exchange });
                }

                return missing;
            }

            // Form Submit Validation & Loading State
            $('#bastkForm').on('submit', function(e) {
                const missing = validateRequiredFields();

                if (missing.length > 0) {
                    e.preventDefault();
                    showValidationToast(missing);

                    // Semua field wajib berada di Step 1; pindah ke Step 1 lalu scroll ke field pertama yang kosong
                    window.dispatchEvent(new CustomEvent('bastk-go-to-step', { detail: 1 }));
                    setTimeout(function() {
                        const $firstTarget = missing[0].target;
                        if ($firstTarget && $firstTarget.length) {
                            $firstTarget[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    }, 150);

                    return false;
                }

                hideValidationToast();
                $('#loadingOverlay').addClass('active');
                $('#submitBtn').prop('disabled', true).text('Mohon Tunggu...');
                $('button[type="reset"]').prop('disabled', true);
                return true;
            });

            // Reset Form: buka dialog konfirmasi (reset dilakukan setelah user konfirmasi)
            $('#resetFormBtn').on('click', function () {
                clearFieldErrors();
                hideValidationToast();
            });

            // Konfirmasi reset handled via Alpine @click (showResetDialog = false; window.resetEntireForm())

            /**
             * Kosongkan seluruh isian form BASTK.
             * Tidak memakai form.reset() karena nilai old() dari validasi
             * sebelumnya akan dikembalikan sebagai default value input.
             */
            function resetEntireForm() {
                clearFieldErrors();
                hideValidationToast();

                const $form = $('#bastkForm');

                // 1. Kosongkan semua input non-hidden
                $form.find('input, select, textarea').each(function () {
                    if (this.type === 'hidden') return;      // biarkan _token & token
                    if (this.type === 'file') { this.value = ''; return; }
                    if (this.type === 'checkbox' || this.type === 'radio') {
                        this.checked = false;
                        return;
                    }
                    this.value = '';
                });

                // 2. Reset Select2 (created_by & unit_id)
                $('#created_by, #unit_id').each(function () {
                    const $el = $(this);
                    if ($el.data('select2')) {
                        $el.val(null).trigger('change');
                    } else {
                        $el.val('');
                    }
                });

                // 3. Reset state Alpine & file store
                BastkFiles.reset();
                window.dispatchEvent(new CustomEvent('bastk-form-reset'));

                // 4. Kembalikan ke Step 1
                window.dispatchEvent(new CustomEvent('bastk-go-to-step', { detail: 1 }));
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            // Expose agar bisa dipanggil dari Alpine @click
            window.resetEntireForm = resetEntireForm;
        });

        // ============================================================
        //  FILE MANAGER (single & multi)
        //  <input type="file"> SELALUreplace FileList saat dipilih ulang,
        //  sehingga "tambah foto" tidak mungkin lewat input biasa.
        //  Solusi: input file hanya jadi PICKER. File asli disimpan di
        //  store JS, lalu disalin ke hidden input saat form disubmit.
        // ============================================================
        const BastkFiles = {
            // field -> array of File
            single: {},   // 'unit_depan' -> File
            multi: {},    // 'kerusakan' -> [File, ...]
            sourceLabel: {}, // 'unit_depan' -> 'Kamera: nama.jpg'

            get(field) { return this.multi[field] || []; },

            setMulti(field, files) {
                this.multi[field] = files;
                this.renderMulti(field);
                this.syncMultiInput(field);
            },

            appendMulti(field, newFiles) {
                const current = this.multi[field] || [];
                const merged = current.concat(Array.from(newFiles));
                this.setMulti(field, merged);
            },

            removeMulti(field, index) {
                const current = (this.multi[field] || []).slice();
                current.splice(index, 1);
                this.setMulti(field, current);
            },

            setSingle(field, file) {
                this.single[field] = file || null;
                this.renderSingle(field);
                this.syncSingleInput(field);
            },

            removeSingle(field) {
                this.single[field] = null;
                this.renderSingle(field);
                this.syncSingleInput(field);
                window.dispatchEvent(new CustomEvent('bastk-clear-preview', { detail: { field } }));
            },

            // Render thumbnail multi + tombol trash
            renderMulti(field) {
                const container = document.getElementById('preview_' + field);
                if (!container) return;

                container.innerHTML = '';
                const files = this.multi[field] || [];

                if (files.length === 0) {
                    container.style.display = 'none';
                    this.setStatus('status_multi_' + field, '');
                    return;
                }

                files.forEach(function (file, index) {
                    const wrapper = document.createElement('div');
                    // overflow-visible: tombol trash berada di luar batas thumbnail,
                    // jadi tidak boleh dipotong oleh overflow-hidden.
                    wrapper.className = 'relative aspect-square overflow-visible rounded-lg border border-gray-300 bg-white';

                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.className = 'w-full h-full object-cover rounded-lg';

                    // Tombol hapus (trash) di pojok kanan atas
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'absolute -top-2 -right-2 w-7 h-7 inline-flex items-center justify-center rounded-full bg-red-600 text-white shadow-md hover:bg-red-700 active:bg-red-800 transition z-10';
                    btn.title = 'Hapus foto';
                    btn.setAttribute('aria-label', 'Hapus foto ' + (index + 1));
                    btn.innerHTML = '<svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
                    btn.addEventListener('click', function () {
                        BastkFiles.removeMulti(field, index);
                    });

                    wrapper.appendChild(img);
                    wrapper.appendChild(btn);
                    container.appendChild(wrapper);
                });

                container.style.display = 'grid';
                this.setStatus('status_multi_' + field, files.length + ' foto dipilih');
            },

            setStatus(id, text) {
                const el = document.getElementById(id);
                if (!el) return;
                el.textContent = text;
                el.style.display = text ? 'block' : 'none';
            },

            // Render preview single + tombol trash
            renderSingle(field) {
                const wrap = document.getElementById('preview_wrap_' + field);
                const img = document.getElementById('preview_' + field);
                if (!wrap || !img) return;

                const file = this.single[field];
                if (!file) {
                    wrap.style.display = 'none';
                    img.removeAttribute('src');
                    this.setStatus('status_' + field, '');
                    return;
                }

                if (img.dataset.objectUrl) {
                    URL.revokeObjectURL(img.dataset.objectUrl);
                }
                const url = URL.createObjectURL(file);
                img.dataset.objectUrl = url;
                img.src = url;
                wrap.style.display = 'block';
                this.setStatus('status_' + field, this.sourceLabel[field] || 'Galeri: ' + file.name);
            },

            // Salin file dari store ke hidden input agar terkirim native
            syncSingleInput(field) {
                const hidden = document.getElementById('sync_single_' + field);
                if (!hidden) return;
                const file = this.single[field];
                if (!file) { hidden.value = ''; return; }
                const dt = new DataTransfer();
                dt.items.add(file);
                hidden.files = dt.files;
            },

            syncMultiInput(field) {
                const hidden = document.getElementById('sync_multi_' + field);
                if (!hidden) return;
                const files = this.multi[field] || [];
                if (files.length === 0) { hidden.value = ''; return; }
                const dt = new DataTransfer();
                files.forEach(function (f) { dt.items.add(f); });
                hidden.files = dt.files;
            },

            reset() {
                this.single = {};
                this.multi = {};
                document.querySelectorAll('input[type="file"]').forEach(function (input) {
                    input.value = '';
                });
                document.querySelectorAll('[id^="preview_"]').forEach(function (el) {
                    if (el.tagName === 'IMG') el.removeAttribute('src');
                    else el.innerHTML = '';
                });
                document.querySelectorAll('[id^="preview_wrap_"]').forEach(function (el) {
                    el.style.display = 'none';
                });
                window.dispatchEvent(new CustomEvent('bastk-form-reset'));
            }
        };

        // Dipanggil dari Alpine @change (field single)
        function pickSingle(field, input, source) {
            const file = input.files ? input.files[0] : null;
            if (!file) return;

            // Sumber lain dikosongkan supaya tidak ada duplikasi saat submit
            const otherId = source === 'cam'
                ? 'dokumentasi_' + field
                : 'dokumentasi_cam_' + field;
            const other = document.getElementById(otherId);
            if (other) other.value = '';

            BastkFiles.setSingle(field, file);
            input.value = ''; // picker bisa dipakai ulang

            window.dispatchEvent(new CustomEvent('bastk-single-picked', {
                detail: { field: field, source: source, name: file.name }
            }));
        }

        // Dipanggil dari Alpine @change (field multi)
        function appendMultiFiles(field, input, source) {
            const files = input.files ? Array.from(input.files) : [];
            if (files.length === 0) return;

            // Sumber lain dikosongkan supaya tidak ada duplikasi saat submit
            const other = source === 'cam'
                ? document.getElementById('dokumentasi_' + field)
                : document.getElementById('dokumentasi_cam_' + field);
            if (other) other.value = '';

            BastkFiles.appendMulti(field, files);
            input.value = ''; // picker bisa dipakai ulang untuk memilih file lagi
        }

        function removeSinglePreview(field) {
            BastkFiles.removeSingle(field);
            const cam = document.getElementById('dokumentasi_cam_' + field);
            const gal = document.getElementById('dokumentasi_' + field);
            if (cam) cam.value = '';
            if (gal) gal.value = '';
        }

        // Legacy alias (dipakai step lama / form lain)
        function previewFile(input, previewId) {
            const preview = document.getElementById(previewId);
            if (!preview) return;
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.src = '';
                preview.classList.add('hidden');
            }
        }

        function previewImage(input, previewId) {
            return previewFile(input, previewId);
        }
    </script>
</body>
</html>
