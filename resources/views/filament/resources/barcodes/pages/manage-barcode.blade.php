<x-filament-panels::page>
    <form
        wire:ignore
        x-data="barcodeStudio(@js($this->getWorkspaceConfig()))"
        x-init="init()"
        @submit.prevent="submitRecord()"
        class="space-y-6"
    >
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Panel Kiri: Konfigurasi Barcode --}}
            <section class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6 lg:col-span-5 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-4 dark:border-gray-800">
                    <div>
                        <h2 class="text-base font-bold text-gray-950 dark:text-white">
                            Pengaturan Barcode
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">
                            Gambar PNG dibuat langsung di browser dan siap disematkan ke field Gambar AcroForm.
                        </p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="min-w-0 md:col-span-2">
                        <label for="bc-name" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Nama Barcode
                        </label>
                        <input
                            id="bc-name"
                            type="text"
                            x-model="name"
                            placeholder="Contoh: Boarding Pass IW-1634"
                            required
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div class="min-w-0 md:col-span-2">
                        <label for="bc-symbology" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Jenis Simbologi
                        </label>
                        <select
                            id="bc-symbology"
                            x-model="symbology"
                            @change="handleSymbologyChange()"
                            class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                            <template x-for="item in symbologyOptions" :key="item.value">
                                <option :value="item.value" x-text="item.label"></option>
                            </template>
                        </select>
                    </div>

                    <div class="min-w-0 md:col-span-2">
                        <label for="bc-content" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Isi / Kode Barcode
                        </label>
                        <textarea
                            id="bc-content"
                            rows="4"
                            x-model="content"
                            @input="handleSettingChange()"
                            :placeholder="contentPlaceholder"
                            required
                            class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 font-mono text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        ></textarea>
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400" x-text="contentHint"></p>
                    </div>

                    <div class="min-w-0">
                        <label for="bc-scale" class="mb-1.5 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                            Skala Resolusi (1 sampai 6)
                        </label>
                        <input
                            id="bc-scale"
                            type="number"
                            min="1"
                            max="6"
                            step="1"
                            x-model.number="scale"
                            @input="handleSettingChange()"
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div class="min-w-0">
                        <label for="bc-padding" class="mb-1.5 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                            Margin Tenang (pt)
                        </label>
                        <input
                            id="bc-padding"
                            type="number"
                            min="0"
                            max="20"
                            step="1"
                            x-model.number="padding"
                            @input="handleSettingChange()"
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div class="min-w-0" x-show="isLinear || symbology === 'pdf417'" x-cloak>
                        <label for="bc-height" class="mb-1.5 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                            Tinggi Batang (mm)
                        </label>
                        <input
                            id="bc-height"
                            type="number"
                            :min="symbology === 'pdf417' ? 4 : 5"
                            :max="symbology === 'pdf417' ? 25 : 40"
                            step="1"
                            x-model.number="barHeight"
                            @input="handleSettingChange()"
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div class="min-w-0" x-show="symbology === 'pdf417'" x-cloak>
                        <label for="bc-pdf417-cols" class="mb-1.5 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                            Kolom Data PDF417 (Opsional)
                        </label>
                        <input
                            id="bc-pdf417-cols"
                            type="number"
                            min="1"
                            max="30"
                            step="1"
                            x-model="pdf417Columns"
                            @input="handleSettingChange()"
                            placeholder="Otomatis"
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div class="min-w-0" x-show="symbology === 'pdf417'" x-cloak>
                        <label for="bc-pdf417-ec" class="mb-1.5 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                            Koreksi Error PDF417 (0 sampai 8)
                        </label>
                        <input
                            id="bc-pdf417-ec"
                            type="number"
                            min="0"
                            max="8"
                            step="1"
                            x-model.number="pdf417EcLevel"
                            @input="handleSettingChange()"
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div class="min-w-0" x-show="symbology === 'qrcode'" x-cloak>
                        <label for="bc-qr-ec" class="mb-1.5 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                            Koreksi Error QR
                        </label>
                        <select
                            id="bc-qr-ec"
                            x-model="qrEcLevel"
                            @change="handleSettingChange()"
                            class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                            <option value="L">L (7%)</option>
                            <option value="M">M (15%)</option>
                            <option value="Q">Q (25%)</option>
                            <option value="H">H (30%)</option>
                        </select>
                    </div>

                    <div class="min-w-0 space-y-1 md:col-span-2">
                        <label
                            x-show="isLinear"
                            x-cloak
                            for="bc-include-text"
                            class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-xs font-medium text-gray-900 dark:text-gray-100"
                        >
                            <input
                                id="bc-include-text"
                                type="checkbox"
                                x-model="includeText"
                                @change="handleSettingChange()"
                                class="h-4 w-4 cursor-pointer rounded border-gray-300 text-primary-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                            >
                            <span>Tampilkan teks kode di bawah batang barcode</span>
                        </label>

                        <label
                            for="bc-transparent"
                            class="flex min-h-[44px] cursor-pointer items-center gap-2.5 text-xs font-medium text-gray-900 dark:text-gray-100"
                        >
                            <input
                                id="bc-transparent"
                                type="checkbox"
                                x-model="transparentBg"
                                @change="handleSettingChange()"
                                class="h-4 w-4 cursor-pointer rounded border-gray-300 text-primary-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                            >
                            <span>Latar belakang transparan (hapus centang agar mudah dipindai di PDF berwarna)</span>
                        </label>
                    </div>
                </div>

                {{-- Aksi Utama --}}
                <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <button
                        type="submit"
                        :disabled="isSaving || isRendering"
                        class="inline-flex min-h-[44px] flex-1 cursor-pointer items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700 active:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 disabled:cursor-not-allowed disabled:opacity-50 sm:flex-none"
                    >
                        <span x-show="!isSaving" x-text="isEditMode ? 'Simpan Perubahan' : 'Simpan Barcode'"></span>
                        <span x-show="isSaving">Menyimpan...</span>
                    </button>

                    <button
                        type="button"
                        @click="renderBarcode()"
                        :disabled="!libraryReady || !content.trim() || isRendering"
                        class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-900 hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700"
                    >
                        Muat Ulang Pratinjau
                    </button>

                    <button
                        type="button"
                        @click="downloadPng()"
                        :disabled="!canDownload"
                        class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-900 hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700"
                    >
                        Download PNG
                    </button>
                </div>

                <div class="mt-3">
                    <a
                        :href="listUrl"
                        class="inline-flex min-h-[44px] cursor-pointer items-center text-xs font-semibold text-gray-700 underline hover:text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-gray-300 dark:hover:text-white"
                    >
                        Kembali ke daftar Barcode
                    </a>
                </div>

                {{-- Status Banner: Loading / Sukses / Peringatan / Error --}}
                <div
                    x-show="statusMessage"
                    x-cloak
                    role="status"
                    aria-live="polite"
                    :class="{
                        'border-blue-300 bg-blue-50 text-blue-900 dark:border-blue-800 dark:bg-blue-950/60 dark:text-blue-200': statusType === 'info',
                        'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200': statusType === 'success',
                        'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200': statusType === 'warning',
                        'border-red-300 bg-red-50 text-red-900 dark:border-red-800 dark:bg-red-950/60 dark:text-red-200': statusType === 'error',
                    }"
                    class="mt-4 rounded-lg border px-4 py-2.5 text-xs font-medium"
                    x-text="statusMessage"
                ></div>
            </section>

            {{-- Panel Kanan: Pratinjau Real-Time Barcode PNG --}}
            <section class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6 lg:col-span-7 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-4 dark:border-gray-800">
                    <div>
                        <h2 class="text-base font-bold text-gray-950 dark:text-white">
                            Pratinjau Barcode PNG
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">
                            Ditampilkan di atas bingkai putih agar kontras batang kode selalu terbaca pada mode terang maupun gelap.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            x-show="isPreviewReady && canvasWidth > 0"
                            x-cloak
                            class="inline-flex rounded border border-gray-300 bg-gray-100 px-2 py-0.5 font-mono text-xs font-semibold text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                            x-text="`${canvasWidth}x${canvasHeight} px`"
                        ></span>

                        <span
                            x-show="isEditMode && !hasUnsavedRenderChanges && savedImageUrl"
                            x-cloak
                            class="inline-flex rounded border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-200"
                        >
                            Tersimpan
                        </span>

                        <span
                            x-show="hasUnsavedRenderChanges && isPreviewReady"
                            x-cloak
                            class="inline-flex rounded border border-amber-300 bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-900 dark:border-amber-800 dark:bg-amber-950/70 dark:text-amber-200"
                        >
                            Belum disimpan
                        </span>
                    </div>
                </div>

                {{-- Area Stage Pratinjau (Reserved Min Height untuk mencegah pergeseran layout) --}}
                <div class="mt-4 flex min-h-[300px] flex-col items-center justify-center overflow-x-auto rounded-xl border border-gray-300 bg-gray-100 p-4 sm:p-8 dark:border-gray-700 dark:bg-gray-950">
                    {{-- Loading State CDN --}}
                    <div
                        x-show="isLoadingLibrary"
                        class="text-center text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Memuat library generator barcode...
                    </div>

                    {{-- Empty State --}}
                    <div
                        x-show="!isLoadingLibrary && !isPreviewReady && !savedImageUrl && !renderError"
                        x-cloak
                        class="max-w-sm text-center"
                    >
                        <p class="text-sm font-semibold text-gray-950 dark:text-white">
                            Pratinjau belum tersedia
                        </p>
                        <p class="mt-1 text-xs text-gray-700 dark:text-gray-300">
                            Isi kolom Isi / Kode Barcode di sisi kiri untuk membuat pratinjau PNG secara langsung.
                        </p>
                    </div>

                    {{-- Error State Render --}}
                    <div
                        x-show="!isLoadingLibrary && renderError"
                        x-cloak
                        class="max-w-md rounded-lg border border-red-300 bg-red-50 p-4 text-center text-xs text-red-900 dark:border-red-800 dark:bg-red-950/60 dark:text-red-200"
                    >
                        <p class="font-bold">Gagal membuat barcode</p>
                        <p class="mt-1" x-text="renderError"></p>
                    </div>

                    {{-- Live Canvas (tetap berada di DOM dengan x-show agar x-ref selalu valid) --}}
                    <div
                        x-show="isPreviewReady && !renderError"
                        x-cloak
                        class="max-w-full overflow-x-auto rounded-lg border border-gray-300 bg-white p-4 shadow-sm"
                    >
                        <canvas
                            x-ref="barcodeCanvas"
                            aria-label="Pratinjau barcode hasil generator"
                            class="mx-auto block h-auto max-w-full"
                        ></canvas>
                    </div>

                    {{-- Fallback Gambar Tersimpan saat baru membuka halaman Edit atau jika CDN offline --}}
                    <div
                        x-show="isEditMode && !isPreviewReady && !renderError && savedImageUrl"
                        x-cloak
                        class="max-w-full overflow-x-auto rounded-lg border border-gray-300 bg-white p-4 shadow-sm"
                    >
                        <img
                            :src="savedImageUrl"
                            :alt="`Gambar barcode tersimpan untuk ${name || symbology}`"
                            width="260"
                            height="120"
                            class="mx-auto block h-auto max-h-[260px] max-w-full object-contain"
                        >
                    </div>
                </div>

                {{-- Info File Tersimpan pada Mode Edit --}}
                <div
                    x-show="isEditMode && savedImageUrl"
                    x-cloak
                    class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-gray-700 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300"
                >
                    <span>
                        <span x-show="hasUnsavedRenderChanges">Perubahan pengaturan akan mengganti file PNG tersimpan setelah Anda klik Simpan Perubahan.</span>
                        <span x-show="!hasUnsavedRenderChanges">File PNG tersimpan saat ini sinkron dengan database.</span>
                    </span>
                    <a
                        :href="savedImageUrl"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex min-h-[44px] cursor-pointer items-center font-semibold text-primary-700 underline hover:text-primary-800 dark:text-primary-400"
                    >
                        Buka PNG Tersimpan
                    </a>
                </div>
            </section>
        </div>
    </form>

    <script
        src="https://cdn.jsdelivr.net/npm/bwip-js@4/dist/bwip-js-min.js"
        onerror="this.onerror=null;this.src='https://unpkg.com/bwip-js@4/dist/bwip-js-min.js';"
    ></script>

    <script>
        function barcodeStudio(config) {
            const initial = config.initialState || {};
            const symbologyMap = config.symbologies || {};
            const symbologyOptions = Object.entries(symbologyMap).map(([value, label]) => ({ value, label }));

            return {
                isEditMode: Boolean(config.isEditMode),
                listUrl: config.listUrl,
                symbologyOptions,

                name: initial.name || '',
                symbology: initial.symbology || 'pdf417',
                content: initial.content || '',
                savedImageUrl: initial.saved_image_url || null,

                scale: 3,
                padding: 6,
                barHeight: (initial.symbology || 'pdf417') === 'pdf417' ? 10 : 12,
                pdf417Columns: '',
                pdf417EcLevel: 2,
                qrEcLevel: 'M',
                includeText: true,
                transparentBg: false,

                libraryReady: false,
                isLoadingLibrary: true,
                isRendering: false,
                isSaving: false,
                isPreviewReady: false,
                hasUnsavedRenderChanges: false,

                canvasWidth: 0,
                canvasHeight: 0,
                renderError: '',
                statusMessage: '',
                statusType: 'info',
                debounceTimer: null,

                get isLinear() {
                    return ['code128', 'code39', 'ean13', 'interleaved2of5'].includes(this.symbology);
                },

                get canDownload() {
                    return (this.isPreviewReady && !this.renderError) || Boolean(this.savedImageUrl);
                },

                get contentPlaceholder() {
                    switch (this.symbology) {
                        case 'pdf417':
                            return 'Contoh: M1KODE/TIKET 1234567 DJJWMX IW 1634';
                        case 'qrcode':
                            return 'Contoh: https://contoh.id/verifikasi/12345';
                        case 'ean13':
                            return 'Contoh: 899123456789';
                        case 'interleaved2of5':
                            return 'Contoh: 1234567890';
                        case 'code39':
                            return 'Contoh: IW-1634';
                        default:
                            return 'Contoh: IW-1634-2026';
                    }
                },

                get contentHint() {
                    switch (this.symbology) {
                        case 'pdf417':
                            return 'Cocok untuk boarding pass, dokumen, dan payload teks panjang.';
                        case 'qrcode':
                            return 'Mendukung URL, teks bebas, maupun format baris ganda.';
                        case 'ean13':
                            return 'Masukkan 12 digit (check digit dihitung otomatis) atau 13 digit valid.';
                        case 'interleaved2of5':
                            return 'Hanya angka dengan jumlah digit genap.';
                        case 'code39':
                            return 'Mendukung huruf kapital A sampai Z, angka, dan karakter -. $/+%';
                        default:
                            return 'Mendukung huruf, angka, dan simbol ASCII standar.';
                    }
                },

                async init() {
                    try {
                        await this.waitForLibrary();
                        this.libraryReady = true;
                        this.isLoadingLibrary = false;

                        if (this.content.trim() !== '') {
                            await this.renderBarcode(false);
                        }
                    } catch (err) {
                        this.isLoadingLibrary = false;
                        this.libraryReady = false;
                        this.setStatus(err.message, 'error');
                    }
                },

                waitForLibrary(timeoutMs = 15000) {
                    return new Promise((resolve, reject) => {
                        const start = Date.now();
                        const check = () => {
                            if (window.bwipjs && typeof window.bwipjs.toCanvas === 'function') {
                                resolve();
                                return;
                            }
                            if (Date.now() - start >= timeoutMs) {
                                reject(new Error('Library bwip-js gagal dimuat dari CDN. Periksa koneksi internet lalu muat ulang halaman.'));
                                return;
                            }
                            setTimeout(check, 120);
                        };
                        check();
                    });
                },

                setStatus(message, type = 'info') {
                    this.statusMessage = message;
                    this.statusType = type;
                },

                handleSymbologyChange() {
                    this.barHeight = this.symbology === 'pdf417' ? 10 : 12;
                    this.handleSettingChange();
                },

                handleSettingChange() {
                    this.hasUnsavedRenderChanges = true;
                    clearTimeout(this.debounceTimer);
                    this.debounceTimer = setTimeout(() => {
                        this.renderBarcode(true);
                    }, 220);
                },

                buildBwipOptions() {
                    const opts = {
                        bcid: this.symbology,
                        text: this.content,
                        scale: Math.min(6, Math.max(1, Number(this.scale) || 3)),
                        paddingwidth: Math.min(20, Math.max(0, Number(this.padding) || 0)),
                        paddingheight: Math.min(20, Math.max(0, Number(this.padding) || 0)),
                        barcolor: '000000',
                    };

                    if (!this.transparentBg) {
                        opts.backgroundcolor = 'FFFFFF';
                    }

                    if (this.isLinear) {
                        opts.height = Math.min(40, Math.max(5, Number(this.barHeight) || 12));
                        opts.includetext = Boolean(this.includeText);
                        if (this.includeText && this.symbology !== 'ean13') {
                            opts.textxalign = 'center';
                        }
                    } else if (this.symbology === 'pdf417') {
                        opts.height = Math.min(25, Math.max(4, Number(this.barHeight) || 10));
                        const ec = Number(this.pdf417EcLevel);
                        opts.eclevel = Number.isNaN(ec) ? 2 : Math.min(8, Math.max(0, ec));
                        const cols = Number(this.pdf417Columns);
                        if (this.pdf417Columns !== '' && Number.isInteger(cols) && cols >= 1 && cols <= 30) {
                            opts.columns = cols;
                        }
                    } else if (this.symbology === 'qrcode') {
                        opts.eclevel = ['L', 'M', 'Q', 'H'].includes(this.qrEcLevel) ? this.qrEcLevel : 'M';
                    }

                    return opts;
                },

                async renderBarcode(markDirty = true) {
                    this.renderError = '';

                    if (this.content.trim() === '') {
                        this.isPreviewReady = false;
                        this.canvasWidth = 0;
                        this.canvasHeight = 0;
                        return false;
                    }

                    if (!this.libraryReady || !window.bwipjs) {
                        this.isPreviewReady = false;
                        this.renderError = 'Library generator barcode belum siap dimuat.';
                        return false;
                    }

                    const canvas = this.$refs.barcodeCanvas;
                    if (!canvas) {
                        return false;
                    }

                    this.isRendering = true;

                    try {
                        window.bwipjs.toCanvas(canvas, this.buildBwipOptions());
                        this.canvasWidth = canvas.width;
                        this.canvasHeight = canvas.height;
                        this.isPreviewReady = true;
                        if (markDirty) {
                            this.hasUnsavedRenderChanges = true;
                        }
                        return true;
                    } catch (err) {
                        this.isPreviewReady = false;
                        this.canvasWidth = 0;
                        this.canvasHeight = 0;
                        this.renderError = (err && err.message) ? err.message : 'Format isi tidak sesuai untuk jenis simbologi ini.';
                        return false;
                    } finally {
                        this.isRendering = false;
                    }
                },

                downloadPng() {
                    const slug = (this.name || this.symbology || 'barcode')
                        .toLowerCase()
                        .replace(/[^a-z0-9]+/g, '-');

                    if (this.isPreviewReady && !this.renderError && this.$refs.barcodeCanvas) {
                        const link = document.createElement('a');
                        link.href = this.$refs.barcodeCanvas.toDataURL('image/png');
                        link.download = `${slug}.png`;
                        document.body.appendChild(link);
                        link.click();
                        link.remove();
                        return;
                    }

                    if (this.savedImageUrl) {
                        const link = document.createElement('a');
                        link.href = this.savedImageUrl;
                        link.download = `${slug}.png`;
                        document.body.appendChild(link);
                        link.click();
                        link.remove();
                    }
                },

                async submitRecord() {
                    if (this.isSaving) return;

                    if (!this.name.trim()) {
                        this.setStatus('Nama Barcode wajib diisi.', 'error');
                        return;
                    }

                    if (!this.content.trim()) {
                        this.setStatus('Isi / Kode Barcode wajib diisi.', 'error');
                        return;
                    }

                    let imageDataUrl = null;
                    const needsNewImage = !this.isEditMode || this.hasUnsavedRenderChanges || !this.savedImageUrl;

                    if (needsNewImage) {
                        const ok = await this.renderBarcode(this.hasUnsavedRenderChanges);
                        if (!ok || !this.$refs.barcodeCanvas) {
                            this.setStatus(this.renderError || 'Perbaiki format isi barcode sebelum menyimpan.', 'error');
                            return;
                        }
                        imageDataUrl = this.$refs.barcodeCanvas.toDataURL('image/png');
                    }

                    this.isSaving = true;
                    this.setStatus('Menyimpan barcode dan file PNG...', 'info');

                    try {
                        const result = await this.$wire.saveRecord({
                            name: this.name.trim(),
                            symbology: this.symbology,
                            content: this.content,
                            image_data_url: imageDataUrl,
                        });

                        if (result && result.ok === false) {
                            this.setStatus(result.message || 'Gagal menyimpan barcode.', 'error');
                            return;
                        }

                        if (result && result.ok === true && result.image_url) {
                            this.savedImageUrl = `${result.image_url}?v=${Date.now()}`;
                            this.hasUnsavedRenderChanges = false;
                            this.setStatus(result.message || 'Perubahan barcode berhasil disimpan.', 'success');
                        }
                    } catch (err) {
                        this.setStatus('Gagal menghubungi server: ' + (err.message || 'Terjadi kesalahan saat menyimpan.'), 'error');
                    } finally {
                        this.isSaving = false;
                    }
                },
            };
        }
    </script>
</x-filament-panels::page>
