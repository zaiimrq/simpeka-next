<x-filament-panels::page>
    <form
        wire:key="template-studio"
        x-data="templateStudio(@js($this->getWorkspaceConfig()))"
        x-init="init()"
        @submit.prevent="submitRecord()"
        class="space-y-6"
    >
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Panel Kiri: Informasi & Upload File PDF --}}
            <section class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6 lg:col-span-5 dark:border-gray-800 dark:bg-gray-900">
                <div class="border-b border-gray-200 pb-4 dark:border-gray-800">
                    <h2 class="text-base font-bold text-gray-950 dark:text-white">
                        Detail Template PDF
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">
                        Unggah file PDF yang memiliki field AcroForm (Text Field atau Pushbutton Image).
                    </p>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="tpl-name" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Nama Template
                        </label>
                        <input
                            id="tpl-name"
                            type="text"
                            x-model="name"
                            placeholder="Contoh: Tiket Pesawat A4"
                            required
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div
                        x-on:livewire-upload-start="isUploadingFile = true"
                        x-on:livewire-upload-finish="isUploadingFile = false"
                        x-on:livewire-upload-cancel="isUploadingFile = false"
                        x-on:livewire-upload-error="handleUploadError()"
                    >
                        <label for="tpl-pdf-file" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            File PDF Template (AcroForm)
                        </label>

                        <div class="flex flex-wrap items-center gap-3">
                            <label
                                for="tpl-pdf-file"
                                class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-900 hover:bg-gray-100 active:bg-gray-200 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700"
                            >
                                <span x-text="savedPdfUrl || hasPendingFile ? 'Ganti File PDF' : 'Pilih File PDF'"></span>
                                <input
                                    id="tpl-pdf-file"
                                    type="file"
                                    wire:model="pdfFile"
                                    accept="application/pdf"
                                    @change="handleLocalPdfSelected($event)"
                                    class="sr-only"
                                >
                            </label>

                            <span
                                class="truncate text-xs text-gray-700 dark:text-gray-300"
                                x-text="selectedFileName || originalFilename || 'Belum ada file dipilih'"
                            ></span>
                        </div>

                        <p class="mt-1.5 text-xs text-gray-600 dark:text-gray-400">
                            Format wajib .pdf, ukuran maksimal 10 MB.
                        </p>

                        <p x-show="isUploadingFile" x-cloak class="mt-2 text-xs font-medium text-primary-700 dark:text-primary-400">
                            Mengunggah file PDF ke penyimpanan sementara...
                        </p>
                    </div>

                    <div>
                        <label for="tpl-description" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Keterangan (Opsional)
                        </label>
                        <textarea
                            id="tpl-description"
                            rows="3"
                            x-model="description"
                            placeholder="Catatan penggunaan atau versi template."
                            class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        ></textarea>
                    </div>

                    <label for="tpl-active" class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm font-medium text-gray-900 dark:text-gray-100">
                        <input
                            id="tpl-active"
                            type="checkbox"
                            x-model="isActive"
                            class="h-4 w-4 cursor-pointer rounded border-gray-300 text-primary-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                        >
                        <span>Aktif (tampil di pilihan Custom Template)</span>
                    </label>
                </div>

                {{-- Ringkasan Field AcroForm Terdeteksi --}}
                <div class="mt-5 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-gray-950 dark:text-white">
                            Field AcroForm Terdeteksi (<span x-text="acroformSchema.length"></span>)
                        </h3>
                        <span
                            x-show="pageCount > 0"
                            x-cloak
                            class="inline-flex rounded border border-gray-300 bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                            x-text="`${pageCount} halaman`"
                        ></span>
                    </div>

                    <div x-show="acroformSchema.length === 0" class="mt-2 rounded-lg border border-gray-200 bg-gray-50 p-3 text-xs text-gray-700 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300">
                        Pilih file PDF AcroForm untuk memindai daftar field secara otomatis.
                    </div>

                    <ul x-show="acroformSchema.length > 0" x-cloak class="mt-2 max-h-[240px] space-y-1.5 overflow-y-auto pr-1">
                        <template x-for="item in acroformSchema" :key="item.name">
                            <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs dark:border-gray-800 dark:bg-gray-950">
                                <span class="break-all font-mono font-semibold text-gray-950 dark:text-white" x-text="item.name"></span>
                                <span class="text-gray-600 dark:text-gray-400" x-text="`Hal. ${item.pageNumber} | ${item.nativeKind}`"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Aksi Utama --}}
                <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <button
                        type="submit"
                        :disabled="isSaving || isUploadingFile || isScanning"
                        class="inline-flex min-h-[44px] flex-1 cursor-pointer items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700 active:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 disabled:cursor-not-allowed disabled:opacity-50 sm:flex-none"
                    >
                        <span x-show="!isSaving" x-text="isEditMode ? 'Simpan Perubahan' : 'Simpan Template PDF'"></span>
                        <span x-show="isSaving">Menyimpan...</span>
                    </button>

                    <a
                        x-show="savedPdfUrl"
                        x-cloak
                        :href="savedPdfUrl"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-900 hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700"
                    >
                        Buka PDF Asli
                    </a>
                </div>

                <div class="mt-3">
                    <a
                        :href="listUrl"
                        class="inline-flex min-h-[44px] cursor-pointer items-center text-xs font-semibold text-gray-700 underline hover:text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-gray-300 dark:hover:text-white"
                    >
                        Kembali ke daftar Template PDF
                    </a>
                </div>
            </section>

            {{-- Panel Kanan: Pratinjau PDF (wire:ignore agar canvas tidak terhapus saat Livewire upload) --}}
            <section class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6 lg:col-span-7 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-4 dark:border-gray-800">
                    <div>
                        <h2 class="text-base font-bold text-gray-950 dark:text-white">
                            Pratinjau Master PDF
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">
                            Menampilkan halaman PDF template langsung di browser sebelum dan sesudah disimpan.
                        </p>
                    </div>
                </div>

                <div class="mt-4">
                    <div
                        x-show="!hasPreview && !isScanning"
                        class="flex min-h-[440px] flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 p-6 text-center dark:border-gray-700 dark:bg-gray-950"
                    >
                        <p class="text-sm font-semibold text-gray-950 dark:text-white">
                            Belum ada pratinjau PDF
                        </p>
                        <p class="mt-1 max-w-sm text-xs text-gray-700 dark:text-gray-300">
                            Pilih file PDF pada panel kiri untuk melihat isi halaman dan hasil pemindaian field AcroForm.
                        </p>
                    </div>

                    <div
                        x-show="isScanning"
                        x-cloak
                        class="flex min-h-[440px] items-center justify-center rounded-xl border border-gray-300 bg-gray-50 p-6 text-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-300"
                    >
                        Memindai struktur AcroForm dan merender pratinjau PDF...
                    </div>

                    <div
                        wire:ignore
                        x-show="hasPreview && !isScanning"
                        x-cloak
                        x-ref="previewStage"
                        class="flex max-h-[680px] min-h-[440px] flex-col items-center gap-4 overflow-auto rounded-xl border border-gray-300 bg-gray-200 p-3 sm:p-5 dark:border-gray-700 dark:bg-gray-950"
                    ></div>
                </div>
            </section>
        </div>
    </form>

    @include('filament.partials.notification-helper')

    <script
        src="https://cdn.jsdelivr.net/npm/pdf-lib@1.17.1/dist/pdf-lib.min.js"
        onerror="this.onerror=null;this.src='https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js';"
    ></script>
    <script
        src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js"
        onerror="this.onerror=null;this.src='https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';"
    ></script>

    <script>
        function templateStudio(config) {
            const initial = config.initialState || {};

            return {
                isEditMode: Boolean(config.isEditMode),
                listUrl: config.listUrl,

                name: initial.name || '',
                description: initial.description || '',
                isActive: initial.is_active !== undefined ? Boolean(initial.is_active) : true,
                originalFilename: initial.original_filename || '',
                selectedFileName: '',
                savedPdfUrl: initial.pdf_url || null,
                pageCount: Number(initial.page_count || 0),
                acroformSchema: Array.isArray(initial.acroform_schema) ? initial.acroform_schema : [],

                hasPendingFile: false,
                hasPreview: false,
                isScanning: false,
                isUploadingFile: false,
                isSaving: false,

                notify(type, title, body = '') {
                    window.filamentNotify(type, title, body, this.$wire);
                },

                async init() {
                    try {
                        await this.waitForLibraries();
                        window.pdfjsLib.GlobalWorkerOptions.workerSrc =
                            'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';

                        if (this.savedPdfUrl) {
                            await this.loadExistingPdf(this.savedPdfUrl);
                        }
                    } catch (err) {
                        this.notify('danger', 'Library PDF gagal dimuat', err.message);
                    }
                },

                waitForLibraries(timeoutMs = 15000) {
                    return new Promise((resolve, reject) => {
                        const start = Date.now();
                        const check = () => {
                            if (window.PDFLib && window.pdfjsLib) {
                                resolve();
                                return;
                            }
                            if (Date.now() - start >= timeoutMs) {
                                reject(new Error('Periksa koneksi internet Anda lalu muat ulang halaman.'));
                                return;
                            }
                            setTimeout(check, 120);
                        };
                        check();
                    });
                },

                handleUploadError() {
                    this.isUploadingFile = false;
                    this.hasPendingFile = false;
                    this.notify('danger', 'Upload file PDF gagal', 'Pastikan file berformat .pdf dengan ukuran maksimal 10 MB.');
                },

                async loadExistingPdf(url) {
                    this.isScanning = true;
                    try {
                        const res = await fetch(url, { credentials: 'same-origin' });
                        if (!res.ok) {
                            throw new Error(`HTTP ${res.status}`);
                        }
                        const bytes = new Uint8Array(await res.arrayBuffer());
                        await this.inspectAndRender(bytes, this.acroformSchema.length === 0, false);
                    } catch (err) {
                        this.hasPreview = false;
                        this.notify('danger', 'Gagal memuat pratinjau PDF', err.message);
                    } finally {
                        this.isScanning = false;
                    }
                },

                async handleLocalPdfSelected(event) {
                    const file = event.target.files?.[0];
                    if (!file) {
                        return;
                    }

                    if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
                        this.notify('danger', 'Format file tidak valid', 'Pilih file berekstensi .pdf.');
                        return;
                    }

                    this.selectedFileName = file.name;
                    this.hasPendingFile = true;

                    if (!this.name.trim()) {
                        this.name = file.name.replace(/\.pdf$/i, '');
                    }

                    this.isScanning = true;
                    try {
                        await this.waitForLibraries();
                        const bytes = new Uint8Array(await file.arrayBuffer());
                        await this.inspectAndRender(bytes, true, true);
                    } catch (err) {
                        this.hasPreview = false;
                        this.notify('danger', 'Gagal membaca file PDF', err.message);
                    } finally {
                        this.isScanning = false;
                    }
                },

                async inspectAndRender(bytes, shouldScan, showToast) {
                    const pdfDoc = await window.PDFLib.PDFDocument.load(bytes.slice(), { ignoreEncryption: true });
                    const pages = pdfDoc.getPages();
                    this.pageCount = pages.length;

                    if (shouldScan) {
                        const rawFields = pdfDoc.getForm().getFields();
                        const detected = [];

                        rawFields.forEach((field) => {
                            const isText = field instanceof window.PDFLib.PDFTextField;
                            const isButton = field instanceof window.PDFLib.PDFButton;
                            if (!isText && !isButton) {
                                return;
                            }

                            const widgets = field.acroField.getWidgets();
                            let pageNumber = 1;
                            if (widgets.length > 0 && widgets[0].P()) {
                                const idx = pages.findIndex((p) => p.ref === widgets[0].P());
                                if (idx >= 0) {
                                    pageNumber = idx + 1;
                                }
                            }

                            let isMultiline = false;
                            if (isText) {
                                try {
                                    isMultiline = field.isMultiline();
                                } catch {
                                    isMultiline = false;
                                }
                            }

                            detected.push({
                                name: field.getName(),
                                nativeKind: isButton ? 'PDFButton' : 'PDFTextField',
                                pageNumber,
                                isMultiline,
                            });
                        });

                        this.acroformSchema = detected;

                        if (showToast) {
                            if (detected.length > 0) {
                                this.notify('success', 'PDF berhasil dipindai', `Terdeteksi ${detected.length} field AcroForm pada ${this.pageCount} halaman.`);
                            } else {
                                this.notify('warning', 'Tidak ada field AcroForm', 'File PDF dapat diunggah, tetapi tidak memiliki Text Field atau Pushbutton Image.');
                            }
                        }
                    }

                    const stage = this.$refs.previewStage;
                    if (!stage) {
                        return;
                    }

                    const renderDoc = await window.pdfjsLib.getDocument({ data: bytes.slice() }).promise;
                    stage.innerHTML = '';

                    for (let pageNo = 1; pageNo <= renderDoc.numPages; pageNo++) {
                        const page = await renderDoc.getPage(pageNo);
                        const viewport = page.getViewport({ scale: 1.15 });

                        const wrapper = document.createElement('div');
                        wrapper.className = 'max-w-full overflow-x-auto bg-white shadow-sm';

                        const canvas = document.createElement('canvas');
                        canvas.width = Math.ceil(viewport.width);
                        canvas.height = Math.ceil(viewport.height);
                        canvas.className = 'block h-auto max-w-full';

                        await page.render({
                            canvasContext: canvas.getContext('2d'),
                            viewport,
                        }).promise;

                        wrapper.appendChild(canvas);
                        stage.appendChild(wrapper);
                    }

                    this.hasPreview = true;
                },

                async submitRecord() {
                    if (this.isSaving || this.isUploadingFile) {
                        return;
                    }

                    if (!this.name.trim()) {
                        this.notify('danger', 'Validasi gagal', 'Nama Template wajib diisi.');
                        return;
                    }

                    if (!this.isEditMode && !this.hasPendingFile) {
                        this.notify('danger', 'File PDF belum dipilih', 'Pilih file PDF AcroForm sebelum menyimpan.');
                        return;
                    }

                    this.isSaving = true;
                    try {
                        const result = await this.$wire.saveTemplate({
                            name: this.name.trim(),
                            description: this.description || null,
                            is_active: Boolean(this.isActive),
                            page_count: this.pageCount,
                            acroform_schema: this.acroformSchema,
                        });

                        if (result && result.ok === true && this.isEditMode) {
                            this.originalFilename = result.original_filename || this.originalFilename;
                            this.selectedFileName = '';
                            this.hasPendingFile = false;
                            this.pageCount = Number(result.page_count || this.pageCount);
                            this.acroformSchema = Array.isArray(result.acroform_schema) ? result.acroform_schema : this.acroformSchema;
                            this.savedPdfUrl = result.pdf_url ? `${result.pdf_url}?v=${Date.now()}` : this.savedPdfUrl;
                        }
                    } catch (err) {
                        this.notify('danger', 'Gagal menghubungi server', err.message || 'Terjadi kesalahan saat menyimpan template.');
                    } finally {
                        this.isSaving = false;
                    }
                },
            };
        }
    </script>
</x-filament-panels::page>
