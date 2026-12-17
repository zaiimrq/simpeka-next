<x-filament-panels::page>
    <form
        wire:ignore
        novalidate
        x-data="customTemplateStudio(@js($this->getWorkspaceConfig()))"
        x-init="init()"
        @submit.prevent="submitRecord()"
        class="space-y-6"
    >
        {{-- Panel Kontrol Atas --}}
        <section class="rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
            <div class="space-y-5 p-4 sm:p-6">
                {{-- Baris 1: Identitas Dokumen & Template --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label for="ct-title" class="mb-1.5 block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Nama Dokumen
                            <span class="ml-0.5 text-red-600 dark:text-red-400" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="ct-title"
                            type="text"
                            x-model="title"
                            @input="if (title.trim() !== '') titleError = ''"
                            placeholder="Contoh: Tiket Wings Air IW-1636"
                            :aria-invalid="Boolean(titleError)"
                            :class="titleError
                                ? 'border-red-500 focus-visible:outline-red-600 dark:border-red-500 dark:focus-visible:outline-red-400'
                                : 'border-gray-300 focus-visible:outline-amber-600 dark:border-gray-700 dark:focus-visible:outline-amber-400'"
                            class="min-h-[44px] w-full rounded-lg border bg-white px-3.5 py-2 text-sm text-gray-950 placeholder:text-gray-500 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 motion-reduce:transition-none dark:bg-gray-950 dark:text-gray-100 dark:placeholder:text-gray-400"
                        >
                        <p
                            x-show="titleError"
                            x-cloak
                            role="alert"
                            class="mt-1.5 text-xs font-medium text-red-700 dark:text-red-300"
                            x-text="titleError"
                        ></p>
                    </div>

                    <div class="min-w-0">
                        <label for="ct-template" class="mb-1.5 block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Template PDF
                            <span class="ml-0.5 text-red-600 dark:text-red-400" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="ct-template"
                            x-model="templateId"
                            @change="handleTemplateChange()"
                            :aria-invalid="Boolean(templateError)"
                            :class="templateError
                                ? 'border-red-500 focus-visible:outline-red-600 dark:border-red-500 dark:focus-visible:outline-red-400'
                                : 'border-gray-300 focus-visible:outline-amber-600 dark:border-gray-700 dark:focus-visible:outline-amber-400'"
                            class="min-h-[44px] w-full cursor-pointer rounded-lg border bg-white px-3.5 py-2 text-sm text-gray-950 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 motion-reduce:transition-none dark:bg-gray-950 dark:text-gray-100"
                        >
                            <option value="">Pilih template...</option>
                            <template x-for="tpl in templates" :key="tpl.id">
                                <option :value="String(tpl.id)" x-text="tpl.name"></option>
                            </template>
                        </select>
                        <p
                            x-show="templateError"
                            x-cloak
                            role="alert"
                            class="mt-1.5 text-xs font-medium text-red-700 dark:text-red-300"
                            x-text="templateError"
                        ></p>
                    </div>
                </div>

                {{-- Baris 2: Isi Otomatis Opsional --}}
                <div class="grid grid-cols-1 gap-4 border-t border-gray-200 pt-5 sm:grid-cols-2 sm:items-start dark:border-gray-800">
                    <div class="min-w-0">
                        <label for="ct-data-template" class="mb-1.5 block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Isi Otomatis (Opsional)
                        </label>
                        <select
                            id="ct-data-template"
                            x-model="dataTemplateId"
                            @change="handleDataTemplateChange()"
                            class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:focus-visible:outline-amber-400"
                        >
                            <option value="">Tidak, isi sendiri</option>
                            <template x-for="dt in dataTemplates" :key="dt.id">
                                <option :value="String(dt.id)" x-text="dt.category ? `${dt.name} (${dt.category})` : dt.name"></option>
                            </template>
                        </select>
                        <p class="mt-1.5 text-xs text-gray-600 dark:text-gray-400">
                            <span x-show="dataTemplates.length > 0 || !createDataTemplateUrl">
                                Kosongkan jika ingin mengisi semua bagian sendiri.
                            </span>
                            <a
                                x-show="dataTemplates.length === 0 && createDataTemplateUrl"
                                x-cloak
                                :href="createDataTemplateUrl"
                                class="cursor-pointer font-medium text-amber-800 underline hover:text-amber-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 dark:text-amber-300 dark:hover:text-amber-200 dark:focus-visible:outline-amber-400"
                            >
                                Buat data otomatis terlebih dahulu
                            </a>
                        </p>
                    </div>

                    <div class="min-w-0" x-show="dataTemplateId !== ''" x-cloak>
                        <label
                            :for="(!isLoadingRows && !rowsLoadError && dataTemplateRows.length > 0) ? 'ct-data-row' : null"
                            class="mb-1.5 block text-sm font-medium text-gray-900 dark:text-gray-100"
                        >
                            Pilih Data
                        </label>

                        <div
                            x-show="isLoadingRows"
                            role="status"
                            aria-live="polite"
                            class="flex min-h-[44px] items-center rounded-lg border border-gray-300 bg-gray-50 px-3.5 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-300"
                        >
                            Memuat daftar data...
                        </div>

                        <div
                            x-show="!isLoadingRows && rowsLoadError"
                            role="alert"
                            class="flex min-h-[44px] flex-wrap items-center justify-between gap-2 rounded-lg border border-red-300 bg-red-50 px-3.5 py-2 text-xs text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300"
                        >
                            <span x-text="rowsLoadError"></span>
                            <button
                                type="button"
                                @click="handleDataTemplateChange()"
                                class="cursor-pointer font-semibold underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 dark:focus-visible:outline-amber-400"
                            >
                                Coba Lagi
                            </button>
                        </div>

                        <div
                            x-show="!isLoadingRows && !rowsLoadError && dataTemplateRows.length === 0"
                            class="flex min-h-[44px] flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200"
                        >
                            <span>Belum ada data tersimpan.</span>
                            <a
                                x-show="selectedDataTemplate?.edit_url"
                                :href="selectedDataTemplate?.edit_url"
                                target="_blank"
                                rel="noopener"
                                class="cursor-pointer font-semibold underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 dark:focus-visible:outline-amber-400"
                            >
                                Tambah data
                            </a>
                        </div>

                        <select
                            x-show="!isLoadingRows && !rowsLoadError && dataTemplateRows.length > 0"
                            id="ct-data-row"
                            x-model="dataTemplateRowId"
                            @change="handleRowChange(false)"
                            class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:focus-visible:outline-amber-400"
                        >
                            <option value="">Pilih salah satu data...</option>
                            <template x-for="row in dataTemplateRows" :key="row.id">
                                <option :value="String(row.id)" x-text="row.row_label"></option>
                            </template>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Bar Bawah: Kembali & Aksi Utama --}}
            <div class="flex flex-col-reverse gap-3 border-t border-gray-200 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-6 dark:border-gray-800">
                <a
                    :href="listUrl"
                    class="inline-flex min-h-[44px] cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2 text-sm font-medium text-gray-700 transition-colors hover:text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 sm:justify-start motion-reduce:transition-none dark:text-gray-300 dark:hover:text-white dark:focus-visible:outline-amber-400"
                >
                    <svg
                        aria-hidden="true"
                        viewBox="0 0 20 20"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.75"
                        class="h-4 w-4 shrink-0"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12.5 15l-5-5 5-5" />
                    </svg>
                    <span>Kembali ke daftar</span>
                </a>

                <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                    <button
                        type="button"
                        @click="downloadCustomizedPdf()"
                        :disabled="!hasPdfLoaded || isBusy"
                        class="inline-flex min-h-[44px] cursor-pointer items-center justify-center whitespace-nowrap rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:active:bg-gray-700 dark:focus-visible:outline-amber-400"
                    >
                        Unduh PDF
                    </button>

                    <button
                        type="submit"
                        :disabled="!hasPdfLoaded || isSaving || isLoadingPdf"
                        class="inline-flex min-h-[44px] cursor-pointer items-center justify-center whitespace-nowrap rounded-lg bg-amber-500 px-5 py-2 text-sm font-semibold text-gray-950 transition-colors hover:bg-amber-400 active:bg-amber-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                    >
                        <span x-show="!isSaving" x-text="isEditMode ? 'Simpan Perubahan' : 'Simpan Dokumen'"></span>
                        <span x-show="isSaving">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </section>

        {{-- Loading State: PDF Sedang Dimuat --}}
        <section
            x-show="isLoadingPdf"
            x-cloak
            role="status"
            aria-live="polite"
            class="rounded-xl border border-gray-200 bg-white px-6 py-10 text-center text-sm font-medium text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
        >
            Membaca file PDF dan menyiapkan daftar isian...
        </section>

        {{-- Error State: PDF Gagal Dimuat --}}
        <section
            x-show="!isLoadingPdf && pdfLoadError"
            x-cloak
            role="alert"
            class="rounded-xl border border-red-300 bg-red-50 px-6 py-8 text-center dark:border-red-900 dark:bg-red-950/60"
        >
            <h2 class="text-base font-semibold text-red-700 dark:text-red-300">
                File PDF gagal dimuat
            </h2>
            <p class="mx-auto mt-1 max-w-lg text-sm text-gray-700 dark:text-gray-300" x-text="pdfLoadError"></p>
            <button
                type="button"
                @click="retryPdfLoad()"
                class="mt-4 inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
            >
                Coba Muat Ulang
            </button>
        </section>

        {{-- Empty State 1: Belum Ada Template PDF --}}
        <section
            x-show="templates.length === 0 && !isLoadingPdf && !pdfLoadError"
            x-cloak
            class="rounded-xl border-2 border-dashed border-gray-300 bg-white px-6 py-10 text-center dark:border-gray-700 dark:bg-gray-900"
        >
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                Belum Ada Template PDF
            </h2>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-gray-600 dark:text-gray-400">
                Unggah minimal satu file PDF berisian di menu Template PDF agar dapat dipilih di sini.
            </p>
            <a
                x-show="createTemplateUrl"
                :href="createTemplateUrl"
                class="mt-4 inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg bg-amber-500 px-5 py-2.5 text-sm font-semibold text-gray-950 transition-colors hover:bg-amber-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
            >
                Unggah Template PDF
            </a>
        </section>

        {{-- Empty State 2: Template Ada tapi Belum Dipilih --}}
        <section
            x-show="templates.length > 0 && !hasPdfLoaded && !isLoadingPdf && !pdfLoadError"
            x-cloak
            class="rounded-xl border-2 border-dashed border-gray-300 bg-white px-6 py-10 text-center dark:border-gray-700 dark:bg-gray-900"
        >
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                Pilih Template PDF untuk Memulai
            </h2>
            <p class="mx-auto mt-1.5 max-w-lg text-sm text-gray-600 dark:text-gray-400">
                Semua bagian teks dan gambar akan tampil sebagai daftar. Anda bisa mengisinya sendiri atau memilih data otomatis kapan saja.
            </p>
        </section>

        {{-- Workspace Utama Berbasis Tab --}}
        <div x-show="hasPdfLoaded && !isLoadingPdf" x-cloak class="space-y-4">
            {{-- Navigasi Tab --}}
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white p-2 shadow-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Area kerja dokumen">
                    <button
                        type="button"
                        x-ref="tabFields"
                        id="ct-tab-fields"
                        role="tab"
                        aria-controls="ct-panel-fields"
                        :aria-selected="activeTab === 'fields'"
                        :tabindex="activeTab === 'fields' ? 0 : -1"
                        @click="switchTab('fields')"
                        @keydown.arrow-right.prevent="switchTab('preview', true)"
                        @keydown.end.prevent="switchTab('preview', true)"
                        :class="activeTab === 'fields'
                            ? 'border-amber-500 bg-amber-500 text-gray-950 hover:bg-amber-400'
                            : 'border-transparent bg-gray-100 text-gray-800 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                        class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-lg border px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                    >
                        <span>Isian Dokumen</span>
                        <span class="tabular-nums opacity-80" x-text="`(${fields.length})`"></span>
                    </button>

                    <button
                        type="button"
                        x-ref="tabPreview"
                        id="ct-tab-preview"
                        role="tab"
                        aria-controls="ct-panel-preview"
                        :aria-selected="activeTab === 'preview'"
                        :tabindex="activeTab === 'preview' ? 0 : -1"
                        @click="switchTab('preview')"
                        @keydown.arrow-left.prevent="switchTab('fields', true)"
                        @keydown.home.prevent="switchTab('fields', true)"
                        :class="activeTab === 'preview'
                            ? 'border-amber-500 bg-amber-500 text-gray-950 hover:bg-amber-400'
                            : 'border-transparent bg-gray-100 text-gray-800 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                        class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 rounded-lg border px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                    >
                        <span>Pratinjau PDF</span>
                        <span
                            x-show="previewDirty && activeTab !== 'preview'"
                            x-cloak
                            class="inline-flex rounded-md border border-amber-300 bg-amber-50 px-1.5 py-0.5 text-xs font-medium text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200"
                        >
                            Ada perubahan
                        </span>
                    </button>
                </div>

                <button
                    type="button"
                    @click="openPreviewInNewTab()"
                    :disabled="isBusy"
                    class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                >
                    Buka di Tab Baru
                </button>
            </div>

            {{-- Tab 1: Daftar Isian Dokumen (List Vertikal) --}}
            <section
                id="ct-panel-fields"
                role="tabpanel"
                aria-labelledby="ct-tab-fields"
                x-show="activeTab === 'fields'"
                class="min-w-0 rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900"
            >
                {{-- Header Daftar --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-4 py-4 sm:px-6 dark:border-gray-800">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                            Isian Dokumen
                            <span class="ml-1 font-normal tabular-nums text-gray-600 dark:text-gray-400" x-text="`(${fields.length})`"></span>
                        </h2>
                        <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-400">
                            Semua bagian wajib diisi. Isi teks, atur font, atau pasang gambar untuk tiap bagian dokumen.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="showBulkFontPanel = !showBulkFontPanel"
                            :aria-expanded="showBulkFontPanel"
                            aria-controls="ct-bulk-font-panel"
                            :disabled="textFieldCount === 0"
                            class="inline-flex min-h-[44px] shrink-0 cursor-pointer items-center rounded-lg border px-4 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                            :class="showBulkFontPanel
                                ? 'border-amber-500 bg-amber-50 text-amber-900 dark:bg-amber-950 dark:text-amber-200'
                                : 'border-gray-300 bg-white text-gray-900 hover:bg-gray-100 active:bg-gray-200 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:active:bg-gray-700'"
                        >
                            Font Semua Teks
                        </button>

                        <button
                            type="button"
                            @click="resetAllFields()"
                            :disabled="fields.length === 0"
                            class="inline-flex min-h-[44px] shrink-0 cursor-pointer items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:active:bg-gray-700 dark:focus-visible:outline-amber-400"
                        >
                            Reset Isian
                        </button>
                    </div>
                </div>

                {{-- Panel Font Massal (Opsional) --}}
                <div
                    id="ct-bulk-font-panel"
                    x-show="showBulkFontPanel && textFieldCount > 0"
                    x-cloak
                    class="border-b border-gray-200 bg-gray-50/80 px-4 py-4 sm:px-6 dark:border-gray-800 dark:bg-gray-950/60"
                >
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                        <div class="min-w-0 lg:col-span-3">
                            <label for="ct-bulk-font-family" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                Jenis font
                            </label>
                            <select
                                id="ct-bulk-font-family"
                                x-model="bulkFont.fontFamily"
                                class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-950 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:focus-visible:outline-amber-400"
                            >
                                <option value="default">Bawaan PDF</option>
                                <option value="helvetica">Helvetica (Sans)</option>
                                <option value="times">Times Roman (Serif)</option>
                                <option value="courier">Courier (Monospace)</option>
                            </select>
                        </div>

                        <div class="min-w-0 lg:col-span-3">
                            <label for="ct-bulk-font-style" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                Gaya font
                            </label>
                            <select
                                id="ct-bulk-font-style"
                                x-model="bulkFont.fontStyle"
                                class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-950 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:focus-visible:outline-amber-400"
                            >
                                <option value="regular">Reguler</option>
                                <option value="bold">Tebal</option>
                                <option value="italic">Miring</option>
                                <option value="bold_italic">Tebal Miring</option>
                            </select>
                        </div>

                        <div class="min-w-0 lg:col-span-3">
                            <label for="ct-bulk-font-size" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                Ukuran font (pt)
                            </label>
                            <div class="flex items-center gap-2">
                                <select
                                    id="ct-bulk-font-size"
                                    x-model="bulkFont.fontSizePreset"
                                    @change="handleFontSizePresetChange(bulkFont, false)"
                                    class="min-h-[44px] min-w-0 flex-1 cursor-pointer rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-950 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:focus-visible:outline-amber-400"
                                >
                                    <option value="">Bawaan PDF</option>
                                    <option value="0">Otomatis</option>
                                    <template x-for="sz in fontSizePresets" :key="sz">
                                        <option :value="String(sz)" x-text="`${sz} pt`"></option>
                                    </template>
                                    <option value="custom">Angka lain...</option>
                                </select>
                                <input
                                    x-show="bulkFont.fontSizePreset === 'custom'"
                                    x-cloak
                                    type="number"
                                    min="4"
                                    max="144"
                                    step="0.5"
                                    x-model="bulkFont.fontSize"
                                    @change="normalizeCustomFontSize(bulkFont, false)"
                                    aria-label="Ukuran font massal kustom dalam pt"
                                    placeholder="pt"
                                    class="min-h-[44px] w-20 shrink-0 rounded-lg border border-gray-300 bg-white px-2.5 text-sm tabular-nums text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:focus-visible:outline-amber-400"
                                >
                            </div>
                        </div>

                        <div class="sm:col-span-2 lg:col-span-3 lg:flex lg:justify-end">
                            <button
                                type="button"
                                @click="applyBulkFontSettings()"
                                class="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-gray-950 transition-colors hover:bg-amber-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 lg:w-auto motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                            >
                                Terapkan ke Semua
                            </button>
                        </div>
                    </div>
                    <p class="mt-2.5 text-xs text-gray-600 dark:text-gray-400">
                        Hanya berlaku untuk bagian bertipe Teks. Gaya tebal atau miring pada Bawaan PDF akan memakai Helvetica sebagai dasar.
                    </p>
                </div>

                {{-- Filter & Pencarian --}}
                <div class="flex flex-col gap-3 border-b border-gray-200 px-4 py-3 sm:px-6 lg:flex-row lg:items-center lg:justify-between dark:border-gray-800">
                    <div class="flex flex-wrap gap-2" role="group" aria-label="Saring daftar isian">
                        <button
                            type="button"
                            @click="filterType = 'all'"
                            :aria-pressed="filterType === 'all'"
                            :class="filterType === 'all'
                                ? 'border-amber-500 bg-amber-500 text-gray-950 hover:bg-amber-400'
                                : 'border-gray-300 bg-white text-gray-800 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-800'"
                            class="min-h-[44px] cursor-pointer rounded-lg border px-3.5 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                        >
                            Semua <span class="tabular-nums opacity-80" x-text="`(${fields.length})`"></span>
                        </button>
                        <button
                            type="button"
                            @click="filterType = 'auto'"
                            :aria-pressed="filterType === 'auto'"
                            :class="filterType === 'auto'
                                ? 'border-amber-500 bg-amber-500 text-gray-950 hover:bg-amber-400'
                                : 'border-gray-300 bg-white text-gray-800 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-800'"
                            class="min-h-[44px] cursor-pointer rounded-lg border px-3.5 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                        >
                            Otomatis <span class="tabular-nums opacity-80" x-text="`(${autoFieldCount})`"></span>
                        </button>
                        <button
                            type="button"
                            @click="filterType = 'manual'"
                            :aria-pressed="filterType === 'manual'"
                            :class="filterType === 'manual'
                                ? 'border-amber-500 bg-amber-500 text-gray-950 hover:bg-amber-400'
                                : 'border-gray-300 bg-white text-gray-800 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-800'"
                            class="min-h-[44px] cursor-pointer rounded-lg border px-3.5 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                        >
                            Manual <span class="tabular-nums opacity-80" x-text="`(${manualTextFieldCount})`"></span>
                        </button>
                        <button
                            type="button"
                            @click="filterType = 'image'"
                            :aria-pressed="filterType === 'image'"
                            :class="filterType === 'image'
                                ? 'border-amber-500 bg-amber-500 text-gray-950 hover:bg-amber-400'
                                : 'border-gray-300 bg-white text-gray-800 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-800'"
                            class="min-h-[44px] cursor-pointer rounded-lg border px-3.5 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                        >
                            Gambar <span class="tabular-nums opacity-80" x-text="`(${imageFieldCount})`"></span>
                        </button>
                    </div>

                    <div class="w-full lg:w-72">
                        <label for="ct-search-field" class="sr-only">Cari bagian dokumen</label>
                        <div class="relative">
                            <svg
                                aria-hidden="true"
                                viewBox="0 0 20 20"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-500 dark:text-gray-400"
                            >
                                <circle cx="9" cy="9" r="5.5" />
                                <path stroke-linecap="round" d="M13.5 13.5 17 17" />
                            </svg>
                            <input
                                id="ct-search-field"
                                type="search"
                                x-model="searchQuery"
                                placeholder="Cari bagian dokumen..."
                                class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white py-2 pr-3.5 pl-9 text-sm text-gray-950 placeholder:text-gray-500 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:placeholder:text-gray-400 dark:focus-visible:outline-amber-400"
                            >
                        </div>
                    </div>
                </div>

                {{-- Empty State: Hasil Filter / Pencarian Kosong --}}
                <div x-show="filteredFields.length === 0" class="px-4 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                        Bagian dokumen tidak ditemukan
                    </p>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        Ubah kata kunci pencarian atau tampilkan semua bagian.
                    </p>
                    <button
                        type="button"
                        @click="filterType = 'all'; searchQuery = ''"
                        class="mt-4 inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                    >
                        Tampilkan Semua
                    </button>
                </div>

                {{-- List Vertikal Field --}}
                <ul
                    x-show="filteredFields.length > 0"
                    class="divide-y divide-gray-200 dark:divide-gray-800"
                >
                    <template x-for="field in filteredFields" :key="field.name">
                        <li class="px-4 py-4 transition-colors hover:bg-gray-50/70 sm:px-6 dark:hover:bg-gray-800/30 motion-reduce:transition-none">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-start lg:grid-cols-[14rem_minmax(0,1fr)_auto] lg:gap-4">

                                {{-- Kolom 1: Label & Status Singkat --}}
                                <div class="order-1 min-w-0 lg:pt-2">
                                    <label
                                        :for="field.mode === 'text' ? fieldDomId('ct-txt', field) : (field.imageSourceType === 'barcode' ? fieldDomId('ct-bc', field) : fieldDomId('ct-file', field))"
                                        :title="field.name"
                                        class="block truncate text-sm font-medium text-gray-950 dark:text-gray-100"
                                    >
                                        <span x-text="formatFieldLabel(field)"></span>
                                        <span class="ml-0.5 text-red-600 dark:text-red-400" aria-hidden="true">*</span>
                                    </label>

                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                        <span
                                            x-show="field.mode === 'text' && field.valueSource === 'auto'"
                                            class="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 font-medium text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                                        >
                                            Otomatis
                                        </span>

                                        <span
                                            x-show="field.mode === 'text' && field.valueSource !== 'auto' && field.wasManuallyEdited"
                                            class="inline-flex items-center rounded-md border border-amber-300 bg-amber-50 px-2 py-0.5 font-medium text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200"
                                        >
                                            Diedit
                                        </span>

                                        <span
                                            x-show="field.mode === 'text' && field.valueSource !== 'auto' && !field.wasManuallyEdited"
                                            class="text-gray-600 dark:text-gray-400"
                                        >
                                            Manual
                                        </span>

                                        <span
                                            x-show="field.mode === 'image'"
                                            class="text-gray-600 dark:text-gray-400"
                                        >
                                            Gambar
                                        </span>

                                        <span
                                            x-show="templatePageCount > 1"
                                            class="text-gray-600 dark:text-gray-400"
                                            x-text="`Hal. ${field.pageNumber || 1}`"
                                        ></span>
                                    </div>
                                </div>

                                {{-- Kolom 2: Kontrol Isi & Pengaturan Font --}}
                                <div class="order-3 min-w-0 sm:col-span-2 lg:order-2 lg:col-span-1">

                                    {{-- Mode Teks --}}
                                    <div x-show="field.mode === 'text'" class="space-y-2.5">
                                        <div>
                                            <template x-if="!field.isMultiline">
                                                <input
                                                    :id="fieldDomId('ct-txt', field)"
                                                    type="text"
                                                    required
                                                    x-model="field.textValue"
                                                    @input="handleManualTextInput(field)"
                                                    :placeholder="`Ketik ${formatFieldLabel(field).toLowerCase()}`"
                                                    :aria-invalid="Boolean(field.validationError)"
                                                    :class="[
                                                        getFieldInputStyleClass(field),
                                                        field.validationError
                                                            ? 'border-red-500 focus-visible:outline-red-600 dark:border-red-500 dark:focus-visible:outline-red-400'
                                                            : 'border-gray-300 focus-visible:outline-amber-600 dark:border-gray-700 dark:focus-visible:outline-amber-400'
                                                    ]"
                                                    class="min-h-[44px] w-full rounded-lg border bg-white px-3.5 py-2 text-sm text-gray-950 placeholder:text-gray-500 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 motion-reduce:transition-none dark:bg-gray-950 dark:text-gray-100 dark:placeholder:text-gray-400"
                                                >
                                            </template>
                                            <template x-if="field.isMultiline">
                                                <textarea
                                                    :id="fieldDomId('ct-txt', field)"
                                                    rows="2"
                                                    required
                                                    x-model="field.textValue"
                                                    @input="handleManualTextInput(field)"
                                                    :placeholder="`Ketik ${formatFieldLabel(field).toLowerCase()}`"
                                                    :aria-invalid="Boolean(field.validationError)"
                                                    :class="[
                                                        getFieldInputStyleClass(field),
                                                        field.validationError
                                                            ? 'border-red-500 focus-visible:outline-red-600 dark:border-red-500 dark:focus-visible:outline-red-400'
                                                            : 'border-gray-300 focus-visible:outline-amber-600 dark:border-gray-700 dark:focus-visible:outline-amber-400'
                                                    ]"
                                                    class="min-h-[64px] w-full rounded-lg border bg-white px-3.5 py-2 text-sm text-gray-950 placeholder:text-gray-500 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 motion-reduce:transition-none dark:bg-gray-950 dark:text-gray-100 dark:placeholder:text-gray-400"
                                                ></textarea>
                                            </template>

                                            <p
                                                x-show="field.validationError"
                                                x-cloak
                                                role="alert"
                                                class="mt-1.5 text-xs font-medium text-red-700 dark:text-red-300"
                                                x-text="field.validationError"
                                            ></p>
                                        </div>

                                        {{-- Pengaturan Font & Gaya Font Per Baris --}}
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-12 sm:items-end">
                                            <div class="min-w-0 sm:col-span-4">
                                                <label
                                                    :for="fieldDomId('ct-ff', field)"
                                                    class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                                                >
                                                    Jenis font
                                                </label>
                                                <select
                                                    :id="fieldDomId('ct-ff', field)"
                                                    x-model="field.fontFamily"
                                                    @change="markPreviewDirtyOrRender()"
                                                    class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-950 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:focus-visible:outline-amber-400"
                                                >
                                                    <option value="default">Bawaan PDF</option>
                                                    <option value="helvetica">Helvetica</option>
                                                    <option value="times">Times Roman</option>
                                                    <option value="courier">Courier</option>
                                                </select>
                                            </div>

                                            <div class="min-w-0 sm:col-span-4">
                                                <label
                                                    :for="fieldDomId('ct-fs', field)"
                                                    class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                                                >
                                                    Gaya
                                                </label>
                                                <select
                                                    :id="fieldDomId('ct-fs', field)"
                                                    x-model="field.fontStyle"
                                                    @change="markPreviewDirtyOrRender()"
                                                    class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-950 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:focus-visible:outline-amber-400"
                                                >
                                                    <option value="regular">Reguler</option>
                                                    <option value="bold">Tebal</option>
                                                    <option value="italic">Miring</option>
                                                    <option value="bold_italic">Tebal Miring</option>
                                                </select>
                                            </div>

                                            <div class="min-w-0 sm:col-span-4">
                                                <label
                                                    :for="fieldDomId('ct-fz', field)"
                                                    class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                                                >
                                                    Ukuran (pt)
                                                </label>
                                                <div class="flex items-center gap-2">
                                                    <select
                                                        :id="fieldDomId('ct-fz', field)"
                                                        x-model="field.fontSizePreset"
                                                        @change="handleFontSizePresetChange(field, true)"
                                                        class="min-h-[44px] min-w-0 flex-1 cursor-pointer rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-950 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:focus-visible:outline-amber-400"
                                                    >
                                                        <option value="">Bawaan PDF</option>
                                                        <option value="0">Otomatis</option>
                                                        <template x-for="sz in fontSizePresets" :key="sz">
                                                            <option :value="String(sz)" x-text="`${sz} pt`"></option>
                                                        </template>
                                                        <option value="custom">Angka lain...</option>
                                                    </select>

                                                    <input
                                                        x-show="field.fontSizePreset === 'custom'"
                                                        x-cloak
                                                        :id="fieldDomId('ct-fzc', field)"
                                                        type="number"
                                                        min="4"
                                                        max="144"
                                                        step="0.5"
                                                        x-model="field.fontSize"
                                                        @input="markPreviewDirtyOrRender()"
                                                        @change="normalizeCustomFontSize(field, true)"
                                                        :aria-label="`Ukuran font kustom untuk ${formatFieldLabel(field)} dalam pt`"
                                                        placeholder="pt"
                                                        class="min-h-[44px] w-20 shrink-0 rounded-lg border border-gray-300 bg-white px-2.5 text-sm tabular-nums text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:focus-visible:outline-amber-400"
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Mode Gambar --}}
                                    <div x-show="field.mode === 'image'" class="space-y-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            {{-- Pilihan Sumber Gambar --}}
                                            <div
                                                role="group"
                                                :aria-label="`Sumber gambar untuk ${formatFieldLabel(field)}`"
                                                class="inline-flex shrink-0 rounded-lg border border-gray-300 bg-gray-100 p-0.5 dark:border-gray-700 dark:bg-gray-950"
                                            >
                                                <button
                                                    type="button"
                                                    @click="setImageSourceType(field, 'upload')"
                                                    :aria-pressed="(field.imageSourceType || 'upload') === 'upload'"
                                                    :class="(field.imageSourceType || 'upload') === 'upload'
                                                        ? 'bg-white text-gray-950 dark:bg-gray-800 dark:text-white'
                                                        : 'text-gray-700 hover:text-gray-950 dark:text-gray-300 dark:hover:text-white'"
                                                    class="min-h-[44px] cursor-pointer rounded-md px-3 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                                                >
                                                    Unggah
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="setImageSourceType(field, 'barcode')"
                                                    :aria-pressed="field.imageSourceType === 'barcode'"
                                                    :class="field.imageSourceType === 'barcode'
                                                        ? 'bg-white text-gray-950 dark:bg-gray-800 dark:text-white'
                                                        : 'text-gray-700 hover:text-gray-950 dark:text-gray-300 dark:hover:text-white'"
                                                    class="min-h-[44px] cursor-pointer rounded-md px-3 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                                                >
                                                    Barcode
                                                </button>
                                            </div>

                                            {{-- Opsi 1: Unggah File Gambar --}}
                                            <div
                                                x-show="(field.imageSourceType || 'upload') === 'upload'"
                                                class="flex min-w-0 flex-1 flex-wrap items-center gap-2"
                                            >
                                                <input
                                                    :id="fieldDomId('ct-file', field)"
                                                    type="file"
                                                    accept="image/png,image/jpeg,image/webp"
                                                    class="peer sr-only"
                                                    @change="handleFieldImageUpload($event, field)"
                                                >

                                                <template x-if="getActiveUploadPreview(field)">
                                                    <div class="flex min-w-0 items-center gap-2">
                                                        <img
                                                            :src="getActiveUploadPreview(field)"
                                                            :alt="`Pratinjau gambar untuk ${formatFieldLabel(field)}`"
                                                            width="44"
                                                            height="44"
                                                            class="h-11 w-11 shrink-0 rounded-md border border-gray-300 bg-white object-contain dark:border-gray-700"
                                                        >
                                                        <span
                                                            class="max-w-[160px] truncate text-sm text-gray-700 dark:text-gray-300"
                                                            x-text="field.imageFileName || 'Gambar terpilih'"
                                                        ></span>
                                                    </div>
                                                </template>

                                                <label
                                                    :for="fieldDomId('ct-file', field)"
                                                    :class="field.imageError
                                                        ? 'border-red-500 bg-red-50 text-red-700 hover:bg-red-100 dark:border-red-500 dark:bg-red-950 dark:text-red-300'
                                                        : 'border-amber-500/70 bg-amber-50 text-amber-900 hover:bg-amber-100 dark:border-amber-500/60 dark:bg-gray-950 dark:text-amber-300 dark:hover:bg-gray-800'"
                                                    class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border px-3.5 text-sm font-medium transition-colors peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-amber-600 motion-reduce:transition-none dark:peer-focus-visible:outline-amber-400"
                                                    x-text="getActiveUploadPreview(field) ? 'Ganti Gambar' : 'Pilih Gambar'"
                                                ></label>

                                                <button
                                                    type="button"
                                                    x-show="getActiveUploadPreview(field)"
                                                    @click="clearUploadedImage(field)"
                                                    :aria-label="`Hapus gambar untuk ${formatFieldLabel(field)}`"
                                                    class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg px-3 text-sm font-medium text-red-700 transition-colors hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:text-red-300 dark:hover:bg-red-950/60 dark:focus-visible:outline-amber-400"
                                                >
                                                    Hapus
                                                </button>
                                            </div>

                                            {{-- Opsi 2: Pilih Barcode Tersimpan --}}
                                            <div
                                                x-show="field.imageSourceType === 'barcode'"
                                                class="flex min-w-0 flex-1 flex-wrap items-center gap-2"
                                            >
                                                <template x-if="barcodes.length === 0">
                                                    <div class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
                                                        <span>Belum ada barcode tersimpan.</span>
                                                        <a
                                                            x-show="createBarcodeUrl"
                                                            :href="createBarcodeUrl"
                                                            target="_blank"
                                                            rel="noopener"
                                                            class="ml-1 inline-flex min-h-[44px] cursor-pointer items-center font-semibold underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 dark:focus-visible:outline-amber-400"
                                                        >
                                                            Buat Barcode
                                                        </a>
                                                    </div>
                                                </template>

                                                <template x-if="barcodes.length > 0">
                                                    <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                                                        <select
                                                            :id="fieldDomId('ct-bc', field)"
                                                            x-model="field.barcodeId"
                                                            x-effect="syncBarcodeSelect($el, field)"
                                                            @change="selectBarcodeForField(field)"
                                                            :aria-label="`Pilih barcode untuk ${formatFieldLabel(field)}`"
                                                            :aria-invalid="Boolean(field.imageError)"
                                                            :class="field.imageError
                                                                ? 'border-red-500 focus-visible:outline-red-600 dark:border-red-500 dark:focus-visible:outline-red-400'
                                                                : 'border-gray-300 focus-visible:outline-amber-600 dark:border-gray-700 dark:focus-visible:outline-amber-400'"
                                                            class="min-h-[44px] min-w-0 flex-1 cursor-pointer rounded-lg border bg-white px-3 text-sm text-gray-950 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 motion-reduce:transition-none dark:bg-gray-950 dark:text-gray-100"
                                                        >
                                                            <option value="">Pilih barcode tersimpan</option>
                                                            <template x-for="bc in barcodes" :key="bc.id">
                                                                <option
                                                                    :value="String(bc.id)"
                                                                    :selected="String(field.barcodeId || '') === String(bc.id)"
                                                                    x-text="`${bc.name} (${String(bc.symbology || '').toUpperCase()})`"
                                                                ></option>
                                                            </template>
                                                        </select>

                                                        <template x-if="field.barcodePreviewUrl">
                                                            <img
                                                                :src="field.barcodePreviewUrl"
                                                                :alt="`Barcode ${field.barcodeLabel || formatFieldLabel(field)}`"
                                                                width="112"
                                                                height="44"
                                                                class="h-11 w-[112px] shrink-0 rounded-md border border-gray-300 bg-white object-contain p-1 dark:border-gray-700"
                                                            >
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>

                                        <p
                                            x-show="field.imageError"
                                            x-cloak
                                            role="alert"
                                            class="text-xs font-medium text-red-700 dark:text-red-300"
                                            x-text="field.imageError"
                                        ></p>
                                    </div>
                                </div>

                                {{-- Kolom 3: Pengalih Mode (Teks / Gambar) --}}
                                <div
                                    role="group"
                                    :aria-label="`Tipe isian untuk ${formatFieldLabel(field)}`"
                                    class="order-2 inline-flex shrink-0 justify-self-start rounded-lg border border-gray-300 bg-gray-100 p-0.5 sm:justify-self-end lg:order-3 dark:border-gray-700 dark:bg-gray-950"
                                >
                                    <button
                                        type="button"
                                        @click="switchFieldMode(field, 'text')"
                                        :aria-pressed="field.mode === 'text'"
                                        :class="field.mode === 'text'
                                            ? 'bg-amber-500 text-gray-950 hover:bg-amber-400'
                                            : 'text-gray-700 hover:text-gray-950 dark:text-gray-300 dark:hover:text-white'"
                                        class="min-h-[44px] cursor-pointer rounded-md px-3.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                                    >
                                        Teks
                                    </button>
                                    <button
                                        type="button"
                                        @click="switchFieldMode(field, 'image')"
                                        :aria-pressed="field.mode === 'image'"
                                        :class="field.mode === 'image'
                                            ? 'bg-amber-500 text-gray-950 hover:bg-amber-400'
                                            : 'text-gray-700 hover:text-gray-950 dark:text-gray-300 dark:hover:text-white'"
                                        class="min-h-[44px] cursor-pointer rounded-md px-3.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                                    >
                                        Gambar
                                    </button>
                                </div>

                            </div>
                        </li>
                    </template>
                </ul>

                {{-- Catatan Dokumen & Opsi Kunci PDF --}}
                <div class="grid grid-cols-1 gap-4 border-t border-gray-200 px-4 py-4 sm:px-6 md:grid-cols-12 md:items-end dark:border-gray-800">
                    <div class="min-w-0 md:col-span-8">
                        <label for="ct-notes" class="mb-1.5 block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Catatan (Opsional)
                        </label>
                        <textarea
                            id="ct-notes"
                            rows="2"
                            x-model="notes"
                            placeholder="Catatan internal untuk dokumen ini"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 placeholder:text-gray-500 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:placeholder:text-gray-400 dark:focus-visible:outline-amber-400"
                        ></textarea>
                    </div>

                    <div class="md:col-span-4 md:flex md:justify-end">
                        <label for="ct-flatten" class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm font-medium text-gray-900 dark:text-gray-100">
                            <input
                                id="ct-flatten"
                                type="checkbox"
                                x-model="flattenPdf"
                                class="h-4 w-4 cursor-pointer rounded border-gray-300 text-amber-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 dark:border-gray-600 dark:bg-gray-950 dark:focus-visible:outline-amber-400"
                            >
                            <span>Kunci isian PDF hasil unduhan</span>
                        </label>
                    </div>
                </div>
            </section>

            {{-- Tab 2: Pratinjau PDF --}}
            <section
                id="ct-panel-preview"
                role="tabpanel"
                aria-labelledby="ct-tab-preview"
                x-show="activeTab === 'preview'"
                x-cloak
                class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-xs sm:p-6 dark:border-gray-800 dark:bg-gray-900"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 pb-4 dark:border-gray-800">
                    <div>
                        <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                            Pratinjau PDF
                        </h2>
                        <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-400">
                            Cek posisi teks, font, gambar, dan barcode sebelum diunduh.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="renderPreview()"
                            :disabled="isRenderingPreview || isBusy"
                            class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                        >
                            <span x-show="!isRenderingPreview">Muat Ulang</span>
                            <span x-show="isRenderingPreview">Memuat...</span>
                        </button>

                        <button
                            type="button"
                            @click="changeZoom(-0.15)"
                            aria-label="Perkecil pratinjau PDF"
                            class="inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-gray-50 text-base font-semibold text-gray-950 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-white dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                        >
                            -
                        </button>

                        <button
                            type="button"
                            @click="resetZoom()"
                            title="Kembalikan zoom ke 100%"
                            class="inline-flex min-h-[44px] min-w-[60px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-2.5 text-sm font-medium tabular-nums text-gray-900 transition-colors hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                            x-text="`${Math.round((previewScale / 1.25) * 100)}%`"
                        ></button>

                        <button
                            type="button"
                            @click="changeZoom(0.15)"
                            aria-label="Perbesar pratinjau PDF"
                            class="inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-gray-50 text-base font-semibold text-gray-950 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-white dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                        >
                            +
                        </button>
                    </div>
                </div>

                <div
                    x-show="isRenderingPreview"
                    x-cloak
                    role="status"
                    aria-live="polite"
                    class="mt-4 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm font-medium text-gray-700 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300"
                >
                    Memperbarui pratinjau PDF...
                </div>

                <div
                    x-ref="previewStage"
                    class="mt-4 flex max-h-[82vh] min-h-[600px] flex-col items-center gap-5 overflow-auto rounded-xl border border-gray-300 bg-gray-200 p-4 sm:p-6 dark:border-gray-700 dark:bg-gray-950"
                ></div>
            </section>
        </div>
    </form>

    @include('filament.partials.notification-helper')

    <script
        defer
        src="https://cdn.jsdelivr.net/npm/pdf-lib@1.17.1/dist/pdf-lib.min.js"
        onerror="this.onerror=null;this.src='https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js';"
    ></script>
    <script
        defer
        src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js"
        onerror="this.onerror=null;this.src='https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';"
    ></script>

    <script>
        function customTemplateStudio(config) {
            const FONT_SIZE_PRESETS = [6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 18, 20, 22, 24, 28, 32, 36, 48];
            const ALLOWED_FAMILIES = new Set(['default', 'helvetica', 'times', 'courier']);
            const ALLOWED_STYLES = new Set(['regular', 'bold', 'italic', 'bold_italic']);

            const normalizeFontState = (source) => {
                const fontFamily = ALLOWED_FAMILIES.has(source?.fontFamily) ? source.fontFamily : 'default';
                const fontStyle = ALLOWED_STYLES.has(source?.fontStyle) ? source.fontStyle : 'regular';
                const rawSize = source?.fontSize;

                let fontSize = '';
                let fontSizePreset = '';

                if (rawSize !== '' && rawSize !== null && rawSize !== undefined) {
                    const num = Number(rawSize);
                    if (Number.isFinite(num) && num >= 0) {
                        fontSize = String(num);
                        if (num === 0) {
                            fontSizePreset = '0';
                        } else if (FONT_SIZE_PRESETS.includes(num)) {
                            fontSizePreset = String(num);
                        } else {
                            fontSizePreset = 'custom';
                        }
                    }
                }

                return { fontFamily, fontStyle, fontSize, fontSizePreset };
            };

            const initial = config.initialState || {};
            const rawInitialRows = config.initialRows ?? config.initialDataTemplateRows;
            const initialRowsList = Array.isArray(rawInitialRows)
                ? rawInitialRows
                : (Array.isArray(rawInitialRows?.rows) ? rawInitialRows.rows : []);

            return {
                title: initial.title || '',
                titleError: '',
                templateId: initial.template_id ? String(initial.template_id) : '',
                templateError: '',
                dataTemplateId: initial.data_template_id ? String(initial.data_template_id) : '',
                dataTemplateRowId: initial.data_template_row_id ? String(initial.data_template_row_id) : '',
                status: initial.status || 'draft',
                flattenPdf: initial.flatten_pdf !== undefined ? Boolean(initial.flatten_pdf) : true,
                notes: initial.notes || '',

                fontSizePresets: FONT_SIZE_PRESETS,
                showBulkFontPanel: false,
                bulkFont: {
                    fontFamily: 'helvetica',
                    fontStyle: 'regular',
                    fontSize: '',
                    fontSizePreset: '',
                },

                templates: Array.isArray(config.templates) ? config.templates : [],
                dataTemplates: Array.isArray(config.dataTemplates) ? config.dataTemplates : [],
                dataTemplateRows: initialRowsList,
                barcodes: Array.isArray(config.barcodes) ? config.barcodes : [],
                isEditMode: Boolean(config.isEditMode),

                listUrl: config.listUrl,
                createTemplateUrl: config.createTemplateUrl || null,
                createDataTemplateUrl: config.createDataTemplateUrl || null,
                createBarcodeUrl: config.createBarcodeUrl || null,

                pdfBytes: null,
                fields: (Array.isArray(initial.fields) ? initial.fields : []).map((f) => ({
                    ...f,
                    ...normalizeFontState(f),
                    label: f.label || null,
                    valueSource: f.valueSource || 'manual',
                    matchedColumnKey: f.matchedColumnKey || null,
                    barcodeId: f.barcodeId !== null && f.barcodeId !== undefined ? String(f.barcodeId).trim() : '',
                    wasManuallyEdited: false,
                    validationError: '',
                    imageError: '',
                })),
                imageBytesCache: new Map(),

                activeTab: 'fields',
                previewDirty: false,
                hasRenderedPreview: false,
                isRenderingPreview: false,
                renderSequence: 0,
                lastPreviewBlobUrl: null,

                filterType: 'all',
                searchQuery: '',
                previewScale: 1.25,

                hasPdfLoaded: false,
                isLoadingPdf: false,
                pdfLoadError: '',
                isLoadingRows: false,
                rowsLoadError: '',
                isSaving: false,
                debounceTimer: null,

                get isBusy() {
                    return this.isLoadingPdf || this.isLoadingRows || this.isSaving;
                },

                get selectedDataTemplate() {
                    return this.dataTemplates.find((dt) => String(dt.id) === String(this.dataTemplateId)) || null;
                },

                get selectedRow() {
                    return this.dataTemplateRows.find((r) => String(r.id) === String(this.dataTemplateRowId)) || null;
                },

                get templatePageCount() {
                    const tpl = this.findSelectedTemplate();
                    const fromMeta = Number(tpl?.page_count || 0);
                    if (fromMeta > 0) return fromMeta;

                    return this.fields.reduce((max, f) => Math.max(max, Number(f.pageNumber || 1)), 1);
                },

                get textFieldCount() {
                    return this.fields.filter((f) => f.mode === 'text').length;
                },

                get autoFieldCount() {
                    return this.fields.filter((f) => f.mode === 'text' && f.valueSource === 'auto').length;
                },

                get manualTextFieldCount() {
                    return this.fields.filter((f) => f.mode === 'text' && f.valueSource !== 'auto').length;
                },

                get imageFieldCount() {
                    return this.fields.filter((f) => f.mode === 'image').length;
                },

                get filteredFields() {
                    const q = (this.searchQuery || '').trim().toLowerCase();

                    return this.fields.filter((f) => {
                        const rawName = String(f.name || '').toLowerCase();
                        const friendlyLabel = this.formatFieldLabel(f).toLowerCase();
                        const matchName = !q || rawName.includes(q) || friendlyLabel.includes(q);
                        if (!matchName) return false;

                        if (this.filterType === 'auto') {
                            return f.mode === 'text' && f.valueSource === 'auto';
                        }
                        if (this.filterType === 'manual') {
                            return f.mode === 'text' && f.valueSource !== 'auto';
                        }
                        if (this.filterType === 'image') {
                            return f.mode === 'image';
                        }

                        return true;
                    });
                },

                formatFieldLabel(field) {
                    const source = String(field?.label || field?.name || '').trim();
                    if (!source) return 'Tanpa nama';

                    const acronyms = new Set(['WIT', 'WITA', 'WIB', 'PDF', 'QR', 'ID', 'NIK', 'NIP', 'NPWP', 'URL', 'NO', 'HP']);
                    const looksTechnical = /^[a-z0-9_.-]+$/.test(source);

                    if (!looksTechnical) {
                        return source;
                    }

                    return source
                        .replace(/[_.-]+/g, ' ')
                        .trim()
                        .split(/\s+/)
                        .map((word) => {
                            const upper = word.toUpperCase();
                            if (acronyms.has(upper)) return upper;
                            return word.charAt(0).toUpperCase() + word.slice(1).toLowerCase();
                        })
                        .join(' ');
                },

                fieldDomId(prefix, field) {
                    const idx = this.fields.indexOf(field);
                    if (idx >= 0) {
                        return `${prefix}-${idx}`;
                    }
                    return `${prefix}-${String(field?.name || '').replace(/[^a-zA-Z0-9_-]/g, '_')}`;
                },

                getFieldInputStyleClass(field) {
                    const familyClass = {
                        times: 'font-serif',
                        courier: 'font-mono',
                        helvetica: 'font-sans',
                        default: 'font-sans',
                    }[field?.fontFamily || 'default'] || 'font-sans';

                    const styleClass = {
                        bold: 'font-bold',
                        italic: 'italic',
                        bold_italic: 'font-bold italic',
                        regular: 'font-normal',
                    }[field?.fontStyle || 'regular'] || 'font-normal';

                    return `${familyClass} ${styleClass}`;
                },

                parseFieldFontSize(value) {
                    if (value === '' || value === null || value === undefined) return null;
                    const num = Number(value);
                    if (!Number.isFinite(num) || num < 0) return null;
                    if (num === 0) return 0;
                    return Math.min(200, num);
                },

                hasCustomFontSetting(field) {
                    const family = field?.fontFamily || 'default';
                    const style = field?.fontStyle || 'regular';
                    return family !== 'default' || style !== 'regular' || this.parseFieldFontSize(field?.fontSize) !== null;
                },

                resolveStandardFontKey(fontFamily, fontStyle) {
                    const { StandardFonts } = window.PDFLib;
                    const map = {
                        helvetica: {
                            regular: StandardFonts.Helvetica,
                            bold: StandardFonts.HelveticaBold,
                            italic: StandardFonts.HelveticaOblique,
                            bold_italic: StandardFonts.HelveticaBoldOblique,
                        },
                        times: {
                            regular: StandardFonts.TimesRoman,
                            bold: StandardFonts.TimesRomanBold,
                            italic: StandardFonts.TimesRomanItalic,
                            bold_italic: StandardFonts.TimesRomanBoldItalic,
                        },
                        courier: {
                            regular: StandardFonts.Courier,
                            bold: StandardFonts.CourierBold,
                            italic: StandardFonts.CourierOblique,
                            bold_italic: StandardFonts.CourierBoldOblique,
                        },
                    };

                    const familyKey = fontFamily === 'times' || fontFamily === 'courier' ? fontFamily : 'helvetica';
                    const styleKey = ALLOWED_STYLES.has(fontStyle) ? fontStyle : 'regular';
                    return map[familyKey][styleKey];
                },

                handleFontSizePresetChange(target, shouldTriggerPreview) {
                    if (target.fontSizePreset === 'custom') {
                        if (target.fontSize === '' || target.fontSize === '0') {
                            target.fontSize = '12';
                        }
                    } else {
                        target.fontSize = target.fontSizePreset;
                    }

                    if (shouldTriggerPreview) {
                        this.markPreviewDirtyOrRender();
                    }
                },

                normalizeCustomFontSize(target, shouldTriggerPreview) {
                    if (target.fontSize === '' || target.fontSize === null || target.fontSize === undefined) {
                        target.fontSize = '12';
                    } else {
                        const num = Number(target.fontSize);
                        if (!Number.isFinite(num) || num < 4) {
                            target.fontSize = '4';
                        } else if (num > 144) {
                            target.fontSize = '144';
                        } else {
                            target.fontSize = String(num);
                        }
                    }

                    if (shouldTriggerPreview) {
                        this.markPreviewDirtyOrRender();
                    }
                },

                applyBulkFontSettings() {
                    if (this.bulkFont.fontSizePreset === 'custom') {
                        this.normalizeCustomFontSize(this.bulkFont, false);
                    }

                    let appliedCount = 0;
                    const normalized = normalizeFontState(this.bulkFont);

                    this.fields.forEach((field) => {
                        if (field.mode !== 'text') return;
                        field.fontFamily = normalized.fontFamily;
                        field.fontStyle = normalized.fontStyle;
                        field.fontSize = normalized.fontSize;
                        field.fontSizePreset = normalized.fontSizePreset;
                        appliedCount++;
                    });

                    this.setStatus(`Pengaturan font diterapkan ke ${appliedCount} bagian teks.`, 'success');
                    this.markPreviewDirtyOrRender();
                },

                normalizeKey(value) {
                    return String(value || '')
                        .trim()
                        .toLowerCase()
                        .replace(/[^a-z0-9]+/g, '_')
                        .replace(/^_+|_+$/g, '');
                },

                extractRowsFromResponse(response) {
                    if (Array.isArray(response)) {
                        return response;
                    }
                    if (response && Array.isArray(response.rows)) {
                        return response.rows;
                    }
                    return [];
                },

                getEffectiveLookupMap(row) {
                    if (!row) return null;
                    if (row.lookup_map && typeof row.lookup_map === 'object') {
                        return row.lookup_map;
                    }

                    const rawData = row.data;
                    if (!rawData || typeof rawData !== 'object') {
                        return null;
                    }

                    const map = {};
                    const cols = Array.isArray(this.selectedDataTemplate?.columns)
                        ? this.selectedDataTemplate.columns
                        : [];

                    cols.forEach((col) => {
                        const key = String(col?.key || '').trim();
                        if (!key || rawData[key] === undefined || rawData[key] === null) return;
                        const val = String(rawData[key]);
                        if (val.trim() === '') return;

                        const entry = { column_key: key, value: val };
                        const normKey = this.normalizeKey(key);
                        const normLabel = this.normalizeKey(col?.label);
                        if (normKey) map[normKey] = entry;
                        if (normLabel && !map[normLabel]) map[normLabel] = entry;
                    });

                    Object.entries(rawData).forEach(([k, v]) => {
                        if (v === undefined || v === null) return;
                        const val = String(v);
                        if (val.trim() === '') return;
                        const normKey = this.normalizeKey(k);
                        if (normKey && !map[normKey]) {
                            map[normKey] = { column_key: k, value: val };
                        }
                    });

                    return map;
                },

                async init() {
                    this.hydrateBarcodeFields();

                    try {
                        await this.waitForLibraries();
                        window.pdfjsLib.GlobalWorkerOptions.workerSrc =
                            'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';

                        if (this.isEditMode && initial.pdf_url) {
                            await this.loadPdfFromUrl(initial.pdf_url, this.fields.length === 0);
                        }
                    } catch (err) {
                        this.pdfLoadError = err.message;
                        this.setStatus(err.message, 'error');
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
                                reject(new Error('Library PDF gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.'));
                                return;
                            }
                            setTimeout(check, 120);
                        };
                        check();
                    });
                },

                setStatus(msg, type = 'info') {
                    if (!msg) {
                        return;
                    }

                    const titles = {
                        success: 'Berhasil',
                        warning: 'Perhatian',
                        error: 'Terjadi kesalahan',
                        danger: 'Terjadi kesalahan',
                        info: 'Informasi',
                    };

                    window.filamentNotify(type, titles[type] || 'Informasi', msg, this.$wire);
                },

                async switchTab(tab, shouldFocus = false) {
                    this.activeTab = tab;

                    if (shouldFocus) {
                        await this.$nextTick();
                        const target = tab === 'preview' ? this.$refs.tabPreview : this.$refs.tabFields;
                        target?.focus();
                    }

                    if (tab === 'preview' && this.hasPdfLoaded) {
                        await this.$nextTick();
                        if (this.previewDirty || !this.hasRenderedPreview) {
                            await this.renderPreview();
                        }
                    }
                },

                findSelectedTemplate() {
                    return this.templates.find((t) => String(t.id) === String(this.templateId)) || null;
                },

                getActiveUploadPreview(field) {
                    return field.uploadedImageDataUrl || field.uploadedImageUrl || null;
                },

                async handleTemplateChange() {
                    this.templateError = '';
                    this.pdfLoadError = '';
                    const tpl = this.findSelectedTemplate();
                    if (!tpl) {
                        this.pdfBytes = null;
                        this.fields = [];
                        this.hasPdfLoaded = false;
                        this.hasRenderedPreview = false;
                        this.previewDirty = false;
                        this.activeTab = 'fields';
                        if (this.$refs.previewStage) {
                            this.$refs.previewStage.innerHTML = '';
                        }
                        return;
                    }

                    if (!this.title.trim()) {
                        this.title = tpl.name;
                        this.titleError = '';
                    }

                    this.imageBytesCache.clear();
                    await this.loadPdfFromUrl(tpl.pdf_url, true);
                },

                async retryPdfLoad() {
                    if (this.isEditMode && initial.pdf_url && String(this.templateId) === String(initial.template_id)) {
                        await this.loadPdfFromUrl(initial.pdf_url, this.fields.length === 0);
                        return;
                    }
                    await this.handleTemplateChange();
                },

                async loadPdfFromUrl(pdfUrl, shouldScan, preserveMap = null) {
                    if (!pdfUrl) {
                        this.hasPdfLoaded = false;
                        this.pdfLoadError = 'File template PDF tidak tersedia di server.';
                        return;
                    }

                    this.isLoadingPdf = true;
                    this.pdfLoadError = '';
                    this.hasRenderedPreview = false;
                    this.previewDirty = true;

                    try {
                        const res = await fetch(pdfUrl, { credentials: 'same-origin' });
                        if (!res.ok) {
                            throw new Error(`File template tidak bisa diakses (HTTP ${res.status}).`);
                        }

                        const buf = await res.arrayBuffer();
                        this.pdfBytes = new Uint8Array(buf);

                        if (shouldScan) {
                            await this.scanPdfBytes(this.pdfBytes, preserveMap);
                        } else {
                            this.hasPdfLoaded = true;
                            this.setStatus(`Dokumen dimuat (${this.fields.length} bagian isian).`, 'success');
                            if (this.activeTab === 'preview') {
                                await this.renderPreview();
                            }
                        }
                    } catch (err) {
                        this.hasPdfLoaded = false;
                        this.pdfLoadError = err.message || 'Gagal memuat file template PDF.';
                        this.setStatus('Gagal memuat PDF template: ' + err.message, 'error');
                    } finally {
                        this.isLoadingPdf = false;
                    }
                },

                async scanPdfBytes(bytes, preserveMap = null) {
                    const pdfDoc = await window.PDFLib.PDFDocument.load(bytes.slice(), { ignoreEncryption: true });
                    const form = pdfDoc.getForm();
                    const rawFields = form.getFields();
                    const pages = pdfDoc.getPages();

                    const scanned = [];

                    rawFields.forEach((field) => {
                        const name = field.getName();
                        const isText = field instanceof window.PDFLib.PDFTextField;
                        const isButton = field instanceof window.PDFLib.PDFButton;

                        if (!isText && !isButton) return;

                        const widgets = field.acroField.getWidgets();
                        const allWidgets = widgets.map((w) => {
                            const rect = w.getRectangle();
                            const pRef = w.P();
                            let pageIndex = 0;

                            if (pRef) {
                                const idx = pages.findIndex((p) => p.ref === pRef);
                                if (idx >= 0) pageIndex = idx;
                            }

                            return {
                                pageIndex,
                                x: Math.round(rect.x),
                                y: Math.round(rect.y),
                                width: Math.round(rect.width),
                                height: Math.round(rect.height),
                            };
                        });

                        const primary = allWidgets[0] || { pageIndex: 0, x: 0, y: 0, width: 120, height: 30 };

                        let initialText = '';
                        let isMultiline = false;
                        if (isText) {
                            try {
                                initialText = field.getText() || '';
                                isMultiline = field.isMultiline();
                            } catch {
                                initialText = '';
                            }
                        }

                        const prev = preserveMap ? preserveMap.get(name) : null;

                        scanned.push({
                            name,
                            label: prev ? prev.label : null,
                            nativeKind: isButton ? 'PDFButton' : 'PDFTextField',
                            mode: prev ? prev.mode : (isButton ? 'image' : 'text'),
                            matchedColumnKey: prev ? prev.matchedColumnKey : null,
                            valueSource: prev ? prev.valueSource : 'manual',
                            wasManuallyEdited: prev ? Boolean(prev.wasManuallyEdited) : false,
                            isMultiline,
                            defaultText: initialText,
                            textValue: prev ? prev.textValue : initialText,
                            ...normalizeFontState(prev),
                            validationError: '',
                            imageSourceType: prev ? prev.imageSourceType : 'upload',
                            uploadedImagePath: prev ? prev.uploadedImagePath : null,
                            uploadedImageUrl: prev ? prev.uploadedImageUrl : null,
                            uploadedImageDataUrl: prev ? prev.uploadedImageDataUrl : null,
                            imageFileName: prev ? prev.imageFileName : '',
                            imageError: '',
                            barcodeId: prev ? prev.barcodeId : '',
                            barcodePreviewUrl: prev ? prev.barcodePreviewUrl : null,
                            barcodeLabel: prev ? prev.barcodeLabel : '',
                            barcodeContent: prev ? prev.barcodeContent : '',
                            pageNumber: primary.pageIndex + 1,
                            rect: primary,
                            allWidgets,
                        });
                    });

                    this.fields = scanned;

                    if (scanned.length === 0) {
                        this.hasPdfLoaded = false;
                        this.pdfLoadError = 'Tidak ditemukan kolom isian teks atau gambar pada template PDF ini.';
                        this.setStatus(this.pdfLoadError, 'warning');
                        return;
                    }

                    this.hasPdfLoaded = true;

                    const activeLookup = this.getEffectiveLookupMap(this.selectedRow);
                    if (activeLookup) {
                        await this.applyRowLookupMap(activeLookup, false);
                    } else {
                        this.setStatus(
                            `Ditemukan ${scanned.length} bagian isian dalam mode isi manual.`,
                            'success'
                        );
                        if (this.activeTab === 'preview') {
                            await this.renderPreview();
                        } else {
                            this.previewDirty = true;
                        }
                    }
                },

                async handleDataTemplateChange() {
                    this.dataTemplateRowId = '';
                    this.rowsLoadError = '';

                    if (!this.dataTemplateId) {
                        this.dataTemplateRows = [];
                        this.fields.forEach((f) => {
                            if (f.mode === 'text') {
                                f.valueSource = 'manual';
                                f.matchedColumnKey = null;
                                f.wasManuallyEdited = false;
                            }
                        });
                        this.setStatus('Data otomatis dilepas. Semua bagian kembali ke mode manual.', 'info');
                        return;
                    }

                    this.isLoadingRows = true;

                    try {
                        const response = await this.$wire.loadDataTemplateRows(Number(this.dataTemplateId));
                        this.dataTemplateRows = this.extractRowsFromResponse(response);

                        if (this.dataTemplateRows.length === 0) {
                            this.setStatus('Data template ini belum memiliki data tersimpan.', 'warning');
                        } else {
                            this.setStatus(
                                `Termuat ${this.dataTemplateRows.length} data. Pilih salah satu untuk isi otomatis.`,
                                'info'
                            );
                        }
                    } catch (err) {
                        this.dataTemplateRows = [];
                        this.rowsLoadError = 'Gagal memuat daftar data: ' + (err.message || 'kesalahan server.');
                        this.setStatus(this.rowsLoadError, 'error');
                    } finally {
                        this.isLoadingRows = false;
                    }
                },

                async handleRowChange(overwriteManual = false) {
                    const row = this.selectedRow;
                    const lookupMap = this.getEffectiveLookupMap(row);

                    if (!row || !lookupMap) {
                        this.fields.forEach((f) => {
                            if (f.mode === 'text') {
                                f.valueSource = 'manual';
                                f.matchedColumnKey = null;
                            }
                        });
                        this.setStatus('Tidak ada data dipilih. Semua bagian berada di mode manual.', 'info');
                        return;
                    }

                    if (!this.hasPdfLoaded) {
                        this.setStatus('Data dipilih. Pilih Template PDF agar bagian yang cocok terisi otomatis.', 'info');
                        return;
                    }

                    await this.applyRowLookupMap(lookupMap, overwriteManual);
                },

                async applyRowLookupMap(lookupMap, overwriteManual = false) {
                    let autoCount = 0;
                    let manualCount = 0;

                    this.fields.forEach((field) => {
                        if (field.mode !== 'text') return;

                        const hasManualOverride =
                            !overwriteManual &&
                            field.valueSource === 'manual' &&
                            field.wasManuallyEdited &&
                            String(field.textValue || '').trim() !== '';

                        if (hasManualOverride) {
                            manualCount++;
                            return;
                        }

                        const normalizedName = this.normalizeKey(field.name);
                        const match = normalizedName ? (lookupMap[normalizedName] || null) : null;

                        if (match && match.value !== undefined && String(match.value).trim() !== '') {
                            field.textValue = String(match.value);
                            field.matchedColumnKey = match.column_key || null;
                            field.valueSource = 'auto';
                            field.wasManuallyEdited = false;
                            field.validationError = '';
                            autoCount++;
                        } else {
                            if (field.valueSource === 'auto' || overwriteManual) {
                                field.textValue = '';
                            }
                            field.matchedColumnKey = match ? (match.column_key || null) : null;
                            field.valueSource = 'manual';
                            field.wasManuallyEdited = false;
                            manualCount++;
                        }
                    });

                    this.setStatus(
                        `Isi otomatis diterapkan: ${autoCount} bagian terisi otomatis, ${manualCount} bagian tetap manual.`,
                        autoCount > 0 ? 'success' : 'warning'
                    );

                    this.markPreviewDirtyOrRender();
                },

                handleManualTextInput(field) {
                    if (String(field.textValue || '').trim() !== '') {
                        field.validationError = '';
                    }

                    if (field.valueSource === 'auto') {
                        field.valueSource = 'manual';
                        field.wasManuallyEdited = true;
                    } else if (String(field.textValue || '').trim() !== '') {
                        field.wasManuallyEdited = true;
                    }
                    this.markPreviewDirtyOrRender();
                },

                switchFieldMode(field, mode) {
                    if (field.mode === mode) return;
                    field.mode = mode;
                    field.validationError = '';
                    field.imageError = '';
                    if (mode === 'image') {
                        field.valueSource = 'manual';
                    }
                    this.markPreviewDirtyOrRender();
                },

                setImageSourceType(field, sourceType) {
                    field.imageSourceType = sourceType;
                    field.imageError = '';
                    this.markPreviewDirtyOrRender();
                },

                syncBarcodeSelect(el, field) {
                    const targetBarcodeId = String(field?.barcodeId || '');
                    const totalBarcodes = this.barcodes.length;
                    this.$nextTick(() => {
                        if (totalBarcodes >= 0 && el && el.value !== targetBarcodeId) {
                            el.value = targetBarcodeId;
                        }
                    });
                },

                hydrateBarcodeFields() {
                    this.fields.forEach((field) => {
                        const rawId =
                            field.barcodeId !== null && field.barcodeId !== undefined
                                ? String(field.barcodeId).trim()
                                : '';
                        field.barcodeId = rawId;

                        if (rawId === '') {
                            return;
                        }

                        if (
                            field.mode === 'image' &&
                            field.imageSourceType !== 'barcode' &&
                            !this.getActiveUploadPreview(field)
                        ) {
                            field.imageSourceType = 'barcode';
                        }

                        const found = this.barcodes.find((b) => String(b.id) === rawId);
                        if (found) {
                            field.barcodePreviewUrl = found.image_url || field.barcodePreviewUrl || null;
                            field.barcodeLabel = found.name || field.barcodeLabel || '';
                            field.barcodeContent = found.content || field.barcodeContent || '';
                        }
                    });
                },

                selectBarcodeForField(field) {
                    field.imageError = '';
                    const found = this.barcodes.find((b) => String(b.id) === String(field.barcodeId));
                    if (found) {
                        field.barcodePreviewUrl = found.image_url || null;
                        field.barcodeLabel = found.name || '';
                        field.barcodeContent = found.content || '';
                    } else {
                        field.barcodePreviewUrl = null;
                        field.barcodeLabel = '';
                        field.barcodeContent = '';
                    }
                    this.markPreviewDirtyOrRender();
                },

                handleFieldImageUpload(event, field) {
                    const imgFile = event.target.files?.[0];
                    if (!imgFile) return;

                    field.imageError = '';

                    if (!['image/png', 'image/jpeg', 'image/webp'].includes(imgFile.type)) {
                        field.imageError = 'Format belum didukung. Gunakan PNG, JPG, atau WebP.';
                        event.target.value = '';
                        return;
                    }

                    if (imgFile.size > 5 * 1024 * 1024) {
                        field.imageError = 'Ukuran gambar melebihi 5 MB. Pilih file yang lebih kecil.';
                        event.target.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onerror = () => {
                        field.imageError = 'File gambar gagal dibaca.';
                    };
                    reader.onload = () => {
                        const img = new Image();
                        img.onerror = () => {
                            field.imageError = 'File gambar tidak valid atau rusak.';
                            this.setStatus(field.imageError, 'error');
                        };
                        img.onload = () => {
                            const maxEdge = 1600;
                            const ratio = Math.min(1, maxEdge / Math.max(img.naturalWidth || 1, img.naturalHeight || 1));
                            const canvas = document.createElement('canvas');
                            canvas.width = Math.max(1, Math.round((img.naturalWidth || 200) * ratio));
                            canvas.height = Math.max(1, Math.round((img.naturalHeight || 200) * ratio));
                            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);

                            const previousUrl = field.uploadedImageUrl;
                            field.uploadedImageDataUrl = canvas.toDataURL('image/png');
                            field.imageFileName = imgFile.name;
                            field.imageError = '';
                            if (previousUrl) {
                                this.imageBytesCache.delete(previousUrl);
                            }
                            this.markPreviewDirtyOrRender();
                        };
                        img.src = reader.result;
                    };
                    reader.readAsDataURL(imgFile);
                    event.target.value = '';
                },

                clearUploadedImage(field) {
                    if (field.uploadedImageUrl) {
                        this.imageBytesCache.delete(field.uploadedImageUrl);
                    }
                    field.uploadedImageDataUrl = null;
                    field.uploadedImageUrl = null;
                    field.uploadedImagePath = null;
                    field.imageFileName = '';
                    field.imageError = '';
                    this.markPreviewDirtyOrRender();
                },

                resetAllFields() {
                    this.imageBytesCache.clear();
                    this.fields.forEach((f) => {
                        f.textValue = '';
                        f.valueSource = 'manual';
                        f.matchedColumnKey = null;
                        f.wasManuallyEdited = false;
                        f.validationError = '';
                        f.fontFamily = 'default';
                        f.fontStyle = 'regular';
                        f.fontSize = '';
                        f.fontSizePreset = '';
                        f.uploadedImageDataUrl = null;
                        f.uploadedImageUrl = null;
                        f.uploadedImagePath = null;
                        f.imageFileName = '';
                        f.imageError = '';
                        f.barcodeId = '';
                        f.barcodePreviewUrl = null;
                        f.barcodeLabel = '';
                        f.barcodeContent = '';
                    });
                    this.setStatus('Semua isian dan gaya font dikosongkan ke pengaturan awal.', 'info');
                    this.markPreviewDirtyOrRender();
                },

                validateFields() {
                    let firstInvalid = null;
                    let invalidCount = 0;

                    this.fields.forEach((field) => {
                        field.validationError = '';
                        field.imageError = '';

                        if (field.mode === 'text') {
                            if (String(field.textValue || '').trim() === '') {
                                field.validationError = `${this.formatFieldLabel(field)} wajib diisi.`;
                                invalidCount++;
                                if (!firstInvalid) firstInvalid = field;
                            }
                        } else if (field.mode === 'image') {
                            if (field.imageSourceType === 'barcode') {
                                if (!String(field.barcodeId || '').trim()) {
                                    field.imageError = `Pilih barcode untuk ${this.formatFieldLabel(field)}.`;
                                    invalidCount++;
                                    if (!firstInvalid) firstInvalid = field;
                                } else if (!field.barcodePreviewUrl) {
                                    field.imageError = `Gambar barcode untuk ${this.formatFieldLabel(field)} tidak ditemukan di server. Pilih ulang barcode atau cek file gambarnya.`;
                                    invalidCount++;
                                    if (!firstInvalid) firstInvalid = field;
                                }
                            } else if (!this.getActiveUploadPreview(field)) {
                                field.imageError = `Unggah gambar untuk ${this.formatFieldLabel(field)}.`;
                                invalidCount++;
                                if (!firstInvalid) firstInvalid = field;
                            }
                        }
                    });

                    if (firstInvalid) {
                        this.activeTab = 'fields';
                        this.filterType = 'all';
                        this.searchQuery = '';

                        this.$nextTick(() => {
                            const targetId = firstInvalid.mode === 'text'
                                ? this.fieldDomId('ct-txt', firstInvalid)
                                : (firstInvalid.imageSourceType === 'barcode'
                                    ? this.fieldDomId('ct-bc', firstInvalid)
                                    : this.fieldDomId('ct-file', firstInvalid));

                            const el = document.getElementById(targetId);
                            if (el) {
                                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                el.focus({ preventScroll: true });
                            }
                        });

                        this.setStatus(
                            `Masih ada ${invalidCount} isian yang wajib diisi.`,
                            'error'
                        );
                        return false;
                    }

                    return true;
                },

                markPreviewDirtyOrRender() {
                    if (this.activeTab === 'preview') {
                        this.schedulePreviewRender();
                    } else {
                        this.previewDirty = true;
                    }
                },

                schedulePreviewRender() {
                    clearTimeout(this.debounceTimer);
                    this.debounceTimer = setTimeout(() => {
                        this.renderPreview();
                    }, 180);
                },

                async loadImageAsPngBytes(src) {
                    if (this.imageBytesCache.has(src)) {
                        return this.imageBytesCache.get(src);
                    }

                    const pngBytes = await new Promise((resolve, reject) => {
                        const img = new Image();
                        img.crossOrigin = 'anonymous';
                        img.onerror = () => reject(new Error('Gagal memuat gambar untuk disisipkan ke PDF.'));
                        img.onload = () => {
                            const canvas = document.createElement('canvas');
                            canvas.width = img.naturalWidth || 200;
                            canvas.height = img.naturalHeight || 200;
                            canvas.getContext('2d').drawImage(img, 0, 0);
                            canvas.toBlob(async (blob) => {
                                if (!blob) {
                                    reject(new Error('Gagal mengonversi gambar ke PNG.'));
                                    return;
                                }
                                const buf = await blob.arrayBuffer();
                                resolve(new Uint8Array(buf));
                            }, 'image/png');
                        };
                        img.src = src;
                    });

                    this.imageBytesCache.set(src, pngBytes);
                    return pngBytes;
                },

                async buildFilledPdfBytes(flatten) {
                    if (!this.pdfBytes) return null;

                    const { PDFDocument, PDFTextField } = window.PDFLib;
                    const pdfDoc = await PDFDocument.load(this.pdfBytes.slice(), { ignoreEncryption: true });
                    const form = pdfDoc.getForm();
                    const pages = pdfDoc.getPages();
                    const embeddedFonts = new Map();

                    const getEmbeddedFont = async (fontKey) => {
                        if (!embeddedFonts.has(fontKey)) {
                            embeddedFonts.set(fontKey, await pdfDoc.embedFont(fontKey));
                        }
                        return embeddedFonts.get(fontKey);
                    };

                    for (const field of this.fields) {
                        let pdfField = null;
                        try {
                            pdfField = form.getField(field.name);
                        } catch {
                            continue;
                        }

                        if (field.mode === 'text') {
                            if (pdfField instanceof PDFTextField) {
                                const nextText = field.textValue || '';
                                const defaultText = field.defaultText || '';
                                const textChanged = nextText !== defaultText;
                                const hasFontChange = this.hasCustomFontSetting(field);
                                const parsedSize = this.parseFieldFontSize(field.fontSize);

                                if (textChanged || hasFontChange || nextText !== '') {
                                    pdfField.setText(nextText);
                                }

                                if (parsedSize !== null) {
                                    pdfField.setFontSize(parsedSize);
                                }

                                if (hasFontChange || textChanged || nextText !== '') {
                                    const fontKey = this.resolveStandardFontKey(field.fontFamily, field.fontStyle);
                                    const embeddedFont = await getEmbeddedFont(fontKey);
                                    try {
                                        pdfField.updateAppearances(embeddedFont);
                                    } catch (err) {
                                        const msg = String(err?.message || '').toLowerCase();
                                        if (msg.includes('winansi') || msg.includes('cannot encode')) {
                                            throw new Error(
                                                `Karakter pada "${this.formatFieldLabel(field)}" tidak didukung font standar PDF. Hapus emoji atau simbol khusus.`
                                            );
                                        }
                                        throw err;
                                    }
                                }
                            }
                        } else if (field.mode === 'image') {
                            const activeSrc = field.imageSourceType === 'barcode'
                                ? field.barcodePreviewUrl
                                : (field.uploadedImageDataUrl || field.uploadedImageUrl);

                            if (field.imageSourceType === 'barcode' && field.barcodeId && !activeSrc) {
                                throw new Error(
                                    `Gambar barcode untuk "${this.formatFieldLabel(field)}" tidak ditemukan di server.`
                                );
                            }

                            if (activeSrc) {
                                const pngBytes = await this.loadImageAsPngBytes(activeSrc);
                                const embeddedImg = await pdfDoc.embedPng(pngBytes);
                                const dims = embeddedImg.scale(1);

                                (field.allWidgets || [field.rect]).forEach((loc) => {
                                    const targetPage = pages[loc.pageIndex] || pages[0];
                                    if (!targetPage) return;

                                    const scale = Math.min(loc.width / dims.width, loc.height / dims.height);
                                    const drawW = dims.width * scale;
                                    const drawH = dims.height * scale;
                                    const drawX = loc.x + (loc.width - drawW) / 2;
                                    const drawY = loc.y + (loc.height - drawH) / 2;

                                    targetPage.drawImage(embeddedImg, {
                                        x: drawX,
                                        y: drawY,
                                        width: drawW,
                                        height: drawH,
                                    });
                                });

                                try {
                                    form.removeField(pdfField);
                                } catch {
                                    if (pdfField instanceof PDFTextField) {
                                        pdfField.setText('');
                                    }
                                }
                            }
                        }
                    }

                    if (flatten) {
                        try {
                            form.flatten({ updateFieldAppearances: false });
                        } catch {
                            // Abaikan jika seluruh field sudah dihapus atau tidak tersedia
                        }
                    }

                    return await pdfDoc.save({ updateFieldAppearances: false });
                },

                async renderPreview() {
                    if (!this.pdfBytes || !window.pdfjsLib) return;

                    const currentSeq = ++this.renderSequence;
                    this.isRenderingPreview = true;

                    try {
                        const bytes = await this.buildFilledPdfBytes(true);
                        if (!bytes || currentSeq !== this.renderSequence) return;

                        const stage = this.$refs.previewStage;
                        if (!stage) return;

                        const pdfDoc = await window.pdfjsLib.getDocument({ data: new Uint8Array(bytes) }).promise;
                        if (currentSeq !== this.renderSequence) return;

                        const fragment = document.createDocumentFragment();

                        for (let pageNo = 1; pageNo <= pdfDoc.numPages; pageNo++) {
                            const page = await pdfDoc.getPage(pageNo);
                            const viewport = page.getViewport({ scale: this.previewScale });

                            const wrapper = document.createElement('div');
                            wrapper.className = 'max-w-full overflow-x-auto bg-white shadow-xs';

                            const canvas = document.createElement('canvas');
                            canvas.width = Math.ceil(viewport.width);
                            canvas.height = Math.ceil(viewport.height);
                            canvas.className = 'block h-auto max-w-full';

                            await page.render({
                                canvasContext: canvas.getContext('2d'),
                                viewport,
                            }).promise;

                            if (currentSeq !== this.renderSequence) return;

                            wrapper.appendChild(canvas);
                            fragment.appendChild(wrapper);
                        }

                        stage.innerHTML = '';
                        stage.appendChild(fragment);
                        this.previewDirty = false;
                        this.hasRenderedPreview = true;
                    } catch (err) {
                        if (currentSeq === this.renderSequence) {
                            this.setStatus('Gagal merender pratinjau PDF: ' + err.message, 'error');
                        }
                    } finally {
                        if (currentSeq === this.renderSequence) {
                            this.isRenderingPreview = false;
                        }
                    }
                },

                async openPreviewInNewTab() {
                    if (!this.pdfBytes) return;

                    // Buka tab secara sinkron agar tidak terblokir popup blocker browser
                    const previewWin = window.open('', '_blank');
                    if (!previewWin) {
                        this.setStatus('Tab baru diblokir browser. Izinkan pop-up untuk situs ini lalu coba lagi.', 'warning');
                        return;
                    }

                    previewWin.opener = null;
                    previewWin.document.write('<p style="font-family:sans-serif;padding:24px;">Menyiapkan pratinjau PDF...</p>');

                    try {
                        const bytes = await this.buildFilledPdfBytes(Boolean(this.flattenPdf));
                        if (!bytes) {
                            previewWin.close();
                            return;
                        }

                        if (this.lastPreviewBlobUrl) {
                            const staleUrl = this.lastPreviewBlobUrl;
                            setTimeout(() => URL.revokeObjectURL(staleUrl), 15000);
                        }

                        const blob = new Blob([bytes], { type: 'application/pdf' });
                        const blobUrl = URL.createObjectURL(blob);
                        this.lastPreviewBlobUrl = blobUrl;
                        previewWin.location.href = blobUrl;
                    } catch (err) {
                        previewWin.close();
                        this.setStatus('Gagal membuka pratinjau di tab baru: ' + err.message, 'error');
                    }
                },

                changeZoom(delta) {
                    this.previewScale = Math.min(2.5, Math.max(0.65, +(this.previewScale + delta).toFixed(2)));
                    this.renderPreview();
                },

                resetZoom() {
                    this.previewScale = 1.25;
                    this.renderPreview();
                },

                async downloadCustomizedPdf() {
                    if (!this.validateFields()) {
                        return;
                    }

                    try {
                        const bytes = await this.buildFilledPdfBytes(Boolean(this.flattenPdf));
                        if (!bytes) return;

                        const slug = (this.title || 'custom-template').toLowerCase().replace(/[^a-z0-9]+/g, '-');
                        const blob = new Blob([bytes], { type: 'application/pdf' });
                        const url = URL.createObjectURL(blob);
                        const link = document.createElement('a');
                        link.href = url;
                        link.download = `${slug}.pdf`;
                        document.body.appendChild(link);
                        link.click();
                        link.remove();
                        URL.revokeObjectURL(url);
                    } catch (err) {
                        this.setStatus('Gagal membuat file PDF: ' + err.message, 'error');
                    }
                },

                async submitRecord() {
                    if (this.isSaving) return;

                    this.titleError = '';
                    this.templateError = '';

                    if (!this.title.trim()) {
                        this.titleError = 'Nama dokumen wajib diisi.';
                        document.getElementById('ct-title')?.focus();
                        this.setStatus('Nama dokumen wajib diisi.', 'error');
                        return;
                    }

                    if (!this.templateId) {
                        this.templateError = 'Pilih Template PDF terlebih dahulu.';
                        document.getElementById('ct-template')?.focus();
                        this.setStatus('Pilih Template PDF terlebih dahulu.', 'error');
                        return;
                    }

                    if (this.fields.length === 0) {
                        this.setStatus('Tidak ada bagian isian yang dapat disimpan.', 'error');
                        return;
                    }

                    if (!this.validateFields()) {
                        return;
                    }

                    this.isSaving = true;

                    const payloadFields = this.fields.map((f) => {
                        const parsedSize = this.parseFieldFontSize(f.fontSize);

                        return {
                            name: f.name,
                            nativeKind: f.nativeKind,
                            mode: f.mode,
                            matchedColumnKey: f.matchedColumnKey || null,
                            valueSource: f.valueSource || 'manual',
                            isMultiline: Boolean(f.isMultiline),
                            defaultText: f.defaultText || '',
                            textValue: f.textValue || '',
                            fontFamily: ALLOWED_FAMILIES.has(f.fontFamily) ? f.fontFamily : 'default',
                            fontStyle: ALLOWED_STYLES.has(f.fontStyle) ? f.fontStyle : 'regular',
                            fontSize: parsedSize,
                            imageSourceType: f.imageSourceType || 'upload',
                            uploadedImagePath: f.uploadedImagePath || null,
                            uploadedImageDataUrl: f.uploadedImageDataUrl || null,
                            imageFileName: f.imageFileName || '',
                            barcodeId: f.mode === 'image' && f.imageSourceType === 'barcode' ? (f.barcodeId || '') : '',
                            pageNumber: f.pageNumber || 1,
                            rect: f.rect,
                            allWidgets: f.allWidgets,
                        };
                    });

                    try {
                        const result = await this.$wire.saveRecord({
                            title: this.title.trim(),
                            template_id: Number(this.templateId),
                            data_template_id: this.dataTemplateId ? Number(this.dataTemplateId) : null,
                            data_template_row_id: this.dataTemplateRowId ? Number(this.dataTemplateRowId) : null,
                            status: this.status,
                            flatten_pdf: Boolean(this.flattenPdf),
                            notes: this.notes || null,
                            sync_missing_fields: true,
                            fields: payloadFields,
                        });

                        if (result && result.ok === false) {
                            return;
                        }

                        if (result && result.ok === true && Array.isArray(result.fields)) {
                            this.fields = result.fields.map((f) => ({
                                ...f,
                                ...normalizeFontState(f),
                                label: f.label || null,
                                barcodeId: f.barcodeId !== null && f.barcodeId !== undefined ? String(f.barcodeId).trim() : '',
                                wasManuallyEdited: false,
                                validationError: '',
                                imageError: '',
                            }));
                            this.hydrateBarcodeFields();
                            this.status = result.status || this.status;
                            this.imageBytesCache.clear();
                            if (this.activeTab === 'preview') {
                                await this.renderPreview();
                            } else {
                                this.previewDirty = true;
                            }
                        }
                    } catch (err) {
                        this.setStatus('Gagal menghubungi server: ' + (err.message || 'terjadi kesalahan saat menyimpan.'), 'error');
                    } finally {
                        this.isSaving = false;
                    }
                }
            };
        }
    </script>
</x-filament-panels::page>
