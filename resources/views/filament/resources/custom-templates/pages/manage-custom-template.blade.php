<x-filament-panels::page>
    <form
        wire:ignore
        x-data="customTemplateStudio(@js($this->getWorkspaceConfig()))"
        x-init="init()"
        @submit.prevent="submitRecord()"
        class="space-y-6"
    >
        {{-- Panel Kontrol Atas: Dokumen, Template PDF, Data Template, Baris Jadwal & Aksi --}}
        <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6 dark:border-gray-800 dark:bg-gray-900">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-12 lg:items-end">
                <div class="min-w-0 lg:col-span-4">
                    <label for="ct-title" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                        Judul Custom Template
                    </label>
                    <input
                        id="ct-title"
                        type="text"
                        x-model="title"
                        placeholder="Contoh: Tiket IW-1634 Penumpang"
                        required
                        class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    >
                </div>

                <div class="min-w-0 lg:col-span-3">
                    <label for="ct-template" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                        Template PDF (AcroForm)
                    </label>
                    <select
                        id="ct-template"
                        x-model="templateId"
                        @change="handleTemplateChange()"
                        required
                        class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="">-- Pilih Template PDF --</option>
                        <template x-for="tpl in templates" :key="tpl.id">
                            <option :value="tpl.id" x-text="tpl.name"></option>
                        </template>
                    </select>
                </div>

                <div class="min-w-0 lg:col-span-2">
                    <label for="ct-status" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                        Status
                    </label>
                    <select
                        id="ct-status"
                        x-model="status"
                        class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="draft">Draft</option>
                        <option value="final">Final</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2 md:col-span-2 lg:col-span-3 lg:justify-end">
                    <button
                        type="button"
                        @click="downloadCustomizedPdf()"
                        :disabled="!hasPdfLoaded || isBusy"
                        class="inline-flex min-h-[44px] flex-1 cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-900 hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 disabled:cursor-not-allowed disabled:opacity-50 lg:flex-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700"
                    >
                        Download PDF
                    </button>

                    <button
                        type="submit"
                        :disabled="!hasPdfLoaded || isSaving || isLoadingPdf"
                        class="inline-flex min-h-[44px] flex-1 cursor-pointer items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-700 active:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 disabled:cursor-not-allowed disabled:opacity-50 lg:flex-none"
                    >
                        <span x-show="!isSaving" x-text="isEditMode ? 'Simpan Perubahan' : 'Simpan Custom Template'"></span>
                        <span x-show="isSaving">Menyimpan...</span>
                    </button>
                </div>
            </div>

            {{-- Sumber Auto-Fill Opsional: Data Template & Baris Jadwal --}}
            <div class="mt-4 border-t border-gray-200 pt-4 dark:border-gray-800">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-12 lg:items-end">
                    <div class="min-w-0 lg:col-span-4">
                        <label for="ct-data-template" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Data Template (Opsional)
                        </label>
                        <select
                            id="ct-data-template"
                            x-model="dataTemplateId"
                            @change="handleDataTemplateChange()"
                            class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                            <option value="">-- Isi Manual (Tanpa Data Template) --</option>
                            <template x-for="dt in dataTemplates" :key="dt.id">
                                <option :value="dt.id" x-text="`${dt.name} (${dt.category})`"></option>
                            </template>
                        </select>
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">
                            Kosongkan untuk mengisi semua field AcroForm secara manual.
                        </p>
                    </div>

                    <div class="min-w-0 lg:col-span-5" x-show="dataTemplateId !== ''" x-cloak>
                        <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                            <label for="ct-data-row" class="block text-sm font-semibold text-gray-900 dark:text-gray-100">
                                Pilih Baris Jadwal
                            </label>
                            <span
                                x-show="!isLoadingRows && dataTemplateRows.length > 0"
                                class="text-xs text-gray-600 dark:text-gray-400"
                                x-text="`${filteredDataTemplateRows.length} / ${dataTemplateRows.length} baris`"
                            ></span>
                        </div>

                        <div x-show="isLoadingRows" class="min-h-[44px] rounded-lg border border-gray-300 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            Memuat daftar jadwal...
                        </div>

                        <div x-show="!isLoadingRows && dataTemplateRows.length === 0" class="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200">
                            Data Template ini belum memiliki baris jadwal.
                            <a
                                x-show="selectedDataTemplate?.edit_url"
                                :href="selectedDataTemplate?.edit_url"
                                target="_blank"
                                rel="noopener"
                                class="cursor-pointer font-bold underline"
                            >
                                Tambah baris jadwal
                            </a>
                        </div>

                        <div x-show="!isLoadingRows && dataTemplateRows.length > 0" class="space-y-2">
                            <input
                                x-show="dataTemplateRows.length > 5"
                                id="ct-row-search"
                                type="search"
                                x-model="rowSearch"
                                aria-label="Cari baris jadwal"
                                placeholder="Filter kode atau rute (mis. IW-1634, Timika)..."
                                class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            >
                            <select
                                id="ct-data-row"
                                x-model="dataTemplateRowId"
                                @change="handleRowChange(false)"
                                class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            >
                                <option value="">-- Pilih Baris Jadwal untuk Auto-Fill --</option>
                                <template x-for="row in filteredDataTemplateRows" :key="row.id">
                                    <option :value="row.id" x-text="row.row_label"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 md:col-span-2 lg:col-span-3 lg:justify-end" x-show="dataTemplateId !== '' && dataTemplateRowId !== '' && hasPdfLoaded" x-cloak>
                        <button
                            type="button"
                            @click="handleRowChange(true)"
                            class="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg border border-primary-600 bg-white px-3.5 py-2 text-xs font-semibold text-primary-700 hover:bg-primary-50 active:bg-primary-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 lg:w-auto dark:border-primary-500 dark:bg-gray-900 dark:text-primary-300 dark:hover:bg-primary-950/60"
                        >
                            Terapkan Ulang Data
                        </button>
                    </div>

                    <div class="min-w-0 md:col-span-2 lg:col-span-8" x-show="dataTemplateId === ''" x-cloak>
                        <p class="rounded-lg border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-gray-700 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300">
                            Mode aktif: <strong>Isi Manual</strong>. Seluruh field AcroForm dikosongkan atau mempertahankan nilai bawaan PDF sampai Data Template dan baris jadwal dipilih.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Tautan Utilitas --}}
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 pt-3 text-xs text-gray-700 dark:border-gray-800 dark:text-gray-300">
                <a
                    :href="listUrl"
                    class="inline-flex min-h-[44px] cursor-pointer items-center font-semibold underline hover:text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:hover:text-white"
                >
                    Kembali ke daftar Custom Template
                </a>

                <div class="flex flex-wrap items-center gap-4">
                    <a
                        x-show="dataTemplates.length === 0"
                        :href="createDataTemplateUrl"
                        class="inline-flex min-h-[44px] cursor-pointer items-center font-semibold text-primary-700 underline hover:text-primary-800 dark:text-primary-400"
                    >
                        Buat Data Template
                    </a>

                    <button
                        type="button"
                        x-show="templateId && !isLoadingPdf"
                        @click="rescanSelectedTemplate()"
                        class="inline-flex min-h-[44px] cursor-pointer items-center font-semibold text-primary-700 underline hover:text-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-primary-400"
                    >
                        Scan Ulang AcroForm
                    </button>
                </div>
            </div>

            {{-- Status Banner: Loading / Info / Sukses / Peringatan / Error --}}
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

        {{-- Empty State 1: Belum Ada Template PDF --}}
        <section
            x-show="templates.length === 0"
            x-cloak
            class="rounded-xl border-2 border-dashed border-gray-300 bg-white px-6 py-10 text-center dark:border-gray-700 dark:bg-gray-900"
        >
            <h2 class="text-base font-bold text-gray-950 dark:text-white">
                Belum Ada Template PDF AcroForm
            </h2>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-gray-700 dark:text-gray-300">
                Unggah minimal satu file PDF yang sudah berisi AcroForm di menu Template PDF agar dapat dipilih di sini.
            </p>
            <a
                :href="createTemplateUrl"
                class="mt-4 inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
            >
                Upload Template PDF
            </a>
        </section>

        {{-- Empty State 2: Template Ada tapi Belum Dipilih --}}
        <section
            x-show="templates.length > 0 && !hasPdfLoaded && !isLoadingPdf"
            x-cloak
            class="rounded-xl border-2 border-dashed border-gray-300 bg-white px-6 py-10 text-center dark:border-gray-700 dark:bg-gray-900"
        >
            <h2 class="text-base font-bold text-gray-950 dark:text-white">
                Pilih Template PDF untuk Memuat AcroForm
            </h2>
            <p class="mx-auto mt-1.5 max-w-lg text-sm text-gray-700 dark:text-gray-300">
                Seluruh field Text Field dan Image Field akan tampil dalam mode isi manual. Pilih Data Template dan baris jadwal kapan saja jika ingin mengisi field yang cocok secara otomatis.
            </p>
        </section>

        {{-- Workspace Utama: Kiri (Daftar AcroForm) & Kanan (Pratinjau Real-Time PDF) --}}
        <div x-show="hasPdfLoaded" x-cloak class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Panel Kiri: Form Field AcroForm --}}
            <section class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5 lg:col-span-5 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 pb-4 dark:border-gray-800">
                    <div>
                        <h2 class="text-base font-bold text-gray-950 dark:text-white">
                            Field AcroForm (<span x-text="fields.length"></span>)
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300" x-text="sourceSummaryText"></p>
                    </div>

                    <button
                        type="button"
                        @click="resetAllFields()"
                        class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border border-gray-300 bg-gray-50 px-3.5 py-2 text-xs font-semibold text-gray-900 hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700"
                    >
                        Reset Isian
                    </button>
                </div>

                {{-- Filter & Pencarian Field --}}
                <div class="mt-4 space-y-3">
                    <div class="flex flex-wrap gap-2" role="group" aria-label="Filter tipe dan sumber field">
                        <button
                            type="button"
                            @click="filterType = 'all'"
                            :aria-pressed="filterType === 'all'"
                            :class="filterType === 'all' ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-300 bg-gray-100 text-gray-800 hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                            class="min-h-[44px] cursor-pointer rounded-lg border px-3 py-2 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                        >
                            Semua (<span x-text="fields.length"></span>)
                        </button>
                        <button
                            type="button"
                            @click="filterType = 'auto'"
                            :aria-pressed="filterType === 'auto'"
                            :class="filterType === 'auto' ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-300 bg-gray-100 text-gray-800 hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                            class="min-h-[44px] cursor-pointer rounded-lg border px-3 py-2 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                        >
                            Otomatis (<span x-text="autoFieldCount"></span>)
                        </button>
                        <button
                            type="button"
                            @click="filterType = 'manual'"
                            :aria-pressed="filterType === 'manual'"
                            :class="filterType === 'manual' ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-300 bg-gray-100 text-gray-800 hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                            class="min-h-[44px] cursor-pointer rounded-lg border px-3 py-2 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                        >
                            Manual (<span x-text="manualTextFieldCount"></span>)
                        </button>
                        <button
                            type="button"
                            @click="filterType = 'image'"
                            :aria-pressed="filterType === 'image'"
                            :class="filterType === 'image' ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-300 bg-gray-100 text-gray-800 hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                            class="min-h-[44px] cursor-pointer rounded-lg border px-3 py-2 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                        >
                            Gambar (<span x-text="imageFieldCount"></span>)
                        </button>
                    </div>

                    <div>
                        <label for="ct-search-field" class="sr-only">Cari nama field AcroForm</label>
                        <input
                            id="ct-search-field"
                            type="search"
                            x-model="searchQuery"
                            placeholder="Cari nama field PDF..."
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>
                </div>

                {{-- Daftar Kartu Field (1 kolom HP, 2 kolom tablet, 1 kolom rail desktop) --}}
                <div class="mt-4 grid max-h-[620px] grid-cols-1 gap-3 overflow-y-auto pr-1 md:grid-cols-2 lg:grid-cols-1">
                    <template x-if="filteredFields.length === 0">
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-6 text-center text-xs text-gray-700 md:col-span-2 lg:col-span-1 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300">
                            Tidak ada field AcroForm yang sesuai filter saat ini.
                        </div>
                    </template>

                    <template x-for="(field, fieldIdx) in filteredFields" :key="field.name">
                        <div class="min-w-0 rounded-xl border border-gray-200 bg-gray-50/80 p-3.5 sm:p-4 dark:border-gray-800 dark:bg-gray-950/60">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <p class="break-words font-mono text-xs font-bold text-gray-950 dark:text-white" x-text="field.name"></p>
                                    <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400" x-text="`Hal. ${field.pageNumber} | ${field.rect.width}x${field.rect.height} pt | ${field.nativeKind}`"></p>

                                    <div x-show="field.mode === 'text'" class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        <span
                                            x-show="field.valueSource === 'auto'"
                                            class="inline-flex rounded border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-200"
                                        >
                                            Otomatis
                                        </span>
                                        <span
                                            x-show="field.valueSource !== 'auto' && !field.wasManuallyEdited"
                                            class="inline-flex rounded border border-gray-300 bg-white px-2 py-0.5 text-[11px] font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
                                        >
                                            Manual
                                        </span>
                                        <span
                                            x-show="field.valueSource !== 'auto' && field.wasManuallyEdited"
                                            class="inline-flex rounded border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-900 dark:border-amber-800 dark:bg-amber-950/70 dark:text-amber-200"
                                        >
                                            Manual (Diedit)
                                        </span>
                                        <span
                                            x-show="field.matchedColumnKey && field.valueSource === 'auto'"
                                            class="font-mono text-[11px] text-gray-600 dark:text-gray-400"
                                            x-text="`kolom: ${field.matchedColumnKey}`"
                                        ></span>
                                    </div>
                                </div>

                                <div class="inline-flex shrink-0 gap-1 rounded-lg border border-gray-300 bg-white p-1 dark:border-gray-700 dark:bg-gray-900">
                                    <button
                                        type="button"
                                        @click="switchFieldMode(field, 'text')"
                                        :aria-pressed="field.mode === 'text'"
                                        :class="field.mode === 'text' ? 'bg-primary-600 text-white' : 'text-gray-800 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800'"
                                        class="min-h-[44px] cursor-pointer rounded-md px-3 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                                    >
                                        Teks
                                    </button>
                                    <button
                                        type="button"
                                        @click="switchFieldMode(field, 'image')"
                                        :aria-pressed="field.mode === 'image'"
                                        :class="field.mode === 'image' ? 'bg-primary-600 text-white' : 'text-gray-800 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800'"
                                        class="min-h-[44px] cursor-pointer rounded-md px-3 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                                    >
                                        Gambar
                                    </button>
                                </div>
                            </div>

                            {{-- Input Mode Teks --}}
                            <div x-show="field.mode === 'text'" class="mt-3">
                                <label :for="`ct-txt-${fieldIdx}`" class="sr-only" x-text="`Nilai teks untuk ${field.name}`"></label>
                                <template x-if="!field.isMultiline">
                                    <input
                                        :id="`ct-txt-${fieldIdx}`"
                                        type="text"
                                        x-model="field.textValue"
                                        @input="handleManualTextInput(field)"
                                        :placeholder="`Isi manual untuk ${field.name}...`"
                                        class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    >
                                </template>
                                <template x-if="field.isMultiline">
                                    <textarea
                                        :id="`ct-txt-${fieldIdx}`"
                                        rows="2"
                                        x-model="field.textValue"
                                        @input="handleManualTextInput(field)"
                                        :placeholder="`Isi manual untuk ${field.name}...`"
                                        class="min-h-[64px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    ></textarea>
                                </template>
                            </div>

                            {{-- Input Mode Gambar --}}
                            <div x-show="field.mode === 'image'" class="mt-3 space-y-3 rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
                                <div>
                                    <span class="mb-1.5 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                                        Sumber Gambar
                                    </span>
                                    <div class="grid grid-cols-2 gap-2">
                                        <button
                                            type="button"
                                            @click="setImageSourceType(field, 'upload')"
                                            :aria-pressed="(field.imageSourceType || 'upload') === 'upload'"
                                            :class="(field.imageSourceType || 'upload') === 'upload' ? 'border-primary-600 bg-primary-50 text-primary-900 dark:bg-primary-950/60 dark:text-primary-200' : 'border-gray-300 bg-white text-gray-800 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                                            class="min-h-[44px] cursor-pointer rounded-lg border px-2.5 py-2 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                                        >
                                            Upload Image
                                        </button>
                                        <button
                                            type="button"
                                            @click="setImageSourceType(field, 'barcode')"
                                            :aria-pressed="field.imageSourceType === 'barcode'"
                                            :class="field.imageSourceType === 'barcode' ? 'border-primary-600 bg-primary-50 text-primary-900 dark:bg-primary-950/60 dark:text-primary-200' : 'border-gray-300 bg-white text-gray-800 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                                            class="min-h-[44px] cursor-pointer rounded-lg border px-2.5 py-2 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                                        >
                                            Pilih Barcode
                                        </button>
                                    </div>
                                </div>

                                {{-- Opsi 1: Upload Image Lokal --}}
                                <div x-show="(field.imageSourceType || 'upload') === 'upload'" class="space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label :for="`ct-file-${fieldIdx}`" class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg bg-primary-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-primary-700 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary-600">
                                            <span x-text="getActiveUploadPreview(field) ? 'Ganti Gambar' : 'Pilih File Gambar'"></span>
                                            <input
                                                :id="`ct-file-${fieldIdx}`"
                                                type="file"
                                                accept="image/png,image/jpeg,image/webp"
                                                class="sr-only"
                                                @change="handleFieldImageUpload($event, field)"
                                            >
                                        </label>

                                        <button
                                            type="button"
                                            x-show="getActiveUploadPreview(field)"
                                            @click="clearUploadedImage(field)"
                                            class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-900 hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:text-gray-100 dark:hover:bg-gray-800"
                                        >
                                            Hapus Gambar
                                        </button>
                                    </div>

                                    <div x-show="getActiveUploadPreview(field)" class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 p-2 dark:border-gray-800 dark:bg-gray-950">
                                        <img
                                            :src="getActiveUploadPreview(field)"
                                            :alt="`Pratinjau gambar untuk ${field.name}`"
                                            width="48"
                                            height="48"
                                            class="h-12 w-12 shrink-0 rounded border border-gray-300 bg-white object-contain"
                                        >
                                        <span class="truncate text-xs text-gray-800 dark:text-gray-200" x-text="field.imageFileName || 'Gambar tersimpan'"></span>
                                    </div>
                                </div>

                                {{-- Opsi 2: Pilih dari Master Barcode --}}
                                <div x-show="field.imageSourceType === 'barcode'" class="space-y-2">
                                    <template x-if="barcodes.length === 0">
                                        <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200">
                                            <span>Belum ada data barcode tersedia.</span>
                                            <a
                                                x-show="createBarcodeUrl"
                                                :href="createBarcodeUrl"
                                                target="_blank"
                                                rel="noopener"
                                                class="ml-1 cursor-pointer font-bold underline"
                                            >
                                                Buat Barcode
                                            </a>
                                            <span x-show="!createBarcodeUrl" class="ml-1">
                                                Gunakan opsi Upload Image terlebih dahulu sampai menu Barcode tersedia.
                                            </span>
                                        </div>
                                    </template>

                                    <template x-if="barcodes.length > 0">
                                        <div class="space-y-2">
                                            <label :for="`ct-bc-${fieldIdx}`" class="sr-only" x-text="`Pilih Barcode untuk ${field.name}`"></label>
                                            <select
                                                :id="`ct-bc-${fieldIdx}`"
                                                x-model="field.barcodeId"
                                                @change="selectBarcodeForField(field)"
                                                class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                            >
                                                <option value="">-- Pilih Barcode / QR Code --</option>
                                                <template x-for="bc in barcodes" :key="bc.id">
                                                    <option :value="String(bc.id)" x-text="`${bc.name} (${String(bc.symbology || '').toUpperCase()})`"></option>
                                                </template>
                                            </select>

                                            <div x-show="field.barcodePreviewUrl" class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 p-2 dark:border-gray-800 dark:bg-gray-950">
                                                <img
                                                    :src="field.barcodePreviewUrl"
                                                    :alt="`Barcode ${field.barcodeLabel || field.name}`"
                                                    width="140"
                                                    height="56"
                                                    class="h-14 w-[140px] shrink-0 rounded border border-gray-300 bg-white object-contain p-1"
                                                >
                                                <div class="min-w-0">
                                                    <p class="truncate text-xs font-semibold text-gray-950 dark:text-white" x-text="field.barcodeLabel"></p>
                                                    <p class="truncate text-xs text-gray-600 dark:text-gray-400" x-text="field.barcodeContent"></p>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Catatan Dokumen & Opsi Flatten PDF --}}
                <div class="mt-4 space-y-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <div>
                        <label for="ct-notes" class="mb-1 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                            Catatan Dokumen (Opsional)
                        </label>
                        <textarea
                            id="ct-notes"
                            rows="2"
                            x-model="notes"
                            placeholder="Catatan internal untuk dokumen ini..."
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        ></textarea>
                    </div>

                    <label for="ct-flatten" class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-xs font-medium text-gray-900 dark:text-gray-100">
                        <input
                            id="ct-flatten"
                            type="checkbox"
                            x-model="flattenPdf"
                            class="h-4 w-4 cursor-pointer rounded border-gray-300 text-primary-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                        >
                        <span>Kunci form hasil unduhan (Flatten PDF)</span>
                    </label>
                </div>
            </section>

            {{-- Panel Kanan: Pratinjau Real-Time PDF --}}
            <section class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5 lg:col-span-7 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 pb-4 dark:border-gray-800">
                    <div>
                        <h2 class="text-base font-bold text-gray-950 dark:text-white">
                            Pratinjau Real-Time PDF
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">
                            Menampilkan hasil pengisian teks, data jadwal, upload gambar, dan barcode.
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="changeZoom(-0.15)"
                            aria-label="Perkecil pratinjau PDF"
                            class="inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-gray-50 text-sm font-bold text-gray-950 hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:hover:bg-gray-700"
                        >
                            -
                        </button>
                        <span class="min-w-[48px] text-center text-xs font-semibold text-gray-900 dark:text-gray-100" x-text="`${Math.round((previewScale / 1.25) * 100)}%`"></span>
                        <button
                            type="button"
                            @click="changeZoom(0.15)"
                            aria-label="Perbesar pratinjau PDF"
                            class="inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-gray-50 text-sm font-bold text-gray-950 hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:hover:bg-gray-700"
                        >
                            +
                        </button>
                    </div>
                </div>

                <div
                    x-ref="previewStage"
                    class="mt-4 flex max-h-[760px] min-h-[520px] flex-col items-center gap-5 overflow-auto rounded-xl border border-gray-300 bg-gray-200 p-3 sm:p-5 dark:border-gray-700 dark:bg-gray-950"
                ></div>
            </section>
        </div>
    </form>

    <script
        src="https://cdn.jsdelivr.net/npm/pdf-lib@1.17.1/dist/pdf-lib.min.js"
        onerror="this.onerror=null;this.src='https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js';"
    ></script>
    <script
        src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js"
        onerror="this.onerror=null;this.src='https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';"
    ></script>

    <script>
        function customTemplateStudio(config) {
            const initial = config.initialState || {};

            return {
                title: initial.title || '',
                templateId: initial.template_id ? String(initial.template_id) : '',
                dataTemplateId: initial.data_template_id ? String(initial.data_template_id) : '',
                dataTemplateRowId: initial.data_template_row_id ? String(initial.data_template_row_id) : '',
                status: initial.status || 'draft',
                flattenPdf: initial.flatten_pdf !== undefined ? Boolean(initial.flatten_pdf) : true,
                notes: initial.notes || '',

                templates: config.templates || [],
                dataTemplates: config.dataTemplates || [],
                dataTemplateRows: Array.isArray(config.initialRows) ? config.initialRows : [],
                barcodes: config.barcodes || [],
                isEditMode: Boolean(config.isEditMode),

                listUrl: config.listUrl,
                createTemplateUrl: config.createTemplateUrl,
                createDataTemplateUrl: config.createDataTemplateUrl,
                createBarcodeUrl: config.createBarcodeUrl || null,

                pdfBytes: null,
                fields: (Array.isArray(initial.fields) ? initial.fields : []).map((f) => ({
                    ...f,
                    valueSource: f.valueSource || 'manual',
                    matchedColumnKey: f.matchedColumnKey || null,
                    wasManuallyEdited: false,
                })),
                imageBytesCache: new Map(),

                rowSearch: '',
                filterType: 'all',
                searchQuery: '',
                previewScale: 1.25,

                hasPdfLoaded: false,
                isLoadingPdf: false,
                isLoadingRows: false,
                isSaving: false,
                statusMessage: '',
                statusType: 'info',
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

                get filteredDataTemplateRows() {
                    const q = (this.rowSearch || '').trim().toLowerCase();
                    if (!q) return this.dataTemplateRows;

                    return this.dataTemplateRows.filter((row) => {
                        const label = String(row.row_label || '').toLowerCase();
                        const key = String(row.lookup_key || '').toLowerCase();
                        return label.includes(q) || key.includes(q) || String(row.id) === String(this.dataTemplateRowId);
                    });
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

                get sourceSummaryText() {
                    if (!this.dataTemplateId || !this.dataTemplateRowId) {
                        return 'Mode isi manual (Data Template dan baris jadwal belum dipilih).';
                    }

                    return `Otomatis: ${this.autoFieldCount} | Manual: ${this.manualTextFieldCount} | Gambar: ${this.imageFieldCount}`;
                },

                get filteredFields() {
                    const q = (this.searchQuery || '').trim().toLowerCase();

                    return this.fields.filter((f) => {
                        const matchName = !q || f.name.toLowerCase().includes(q);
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

                normalizeKey(value) {
                    return String(value || '')
                        .trim()
                        .toLowerCase()
                        .replace(/[^a-z0-9]+/g, '_')
                        .replace(/^_+|_+$/g, '');
                },

                async init() {
                    try {
                        await this.waitForLibraries();
                        window.pdfjsLib.GlobalWorkerOptions.workerSrc =
                            'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';

                        if (this.isEditMode && initial.pdf_url) {
                            await this.loadPdfFromUrl(initial.pdf_url, this.fields.length === 0);
                        }
                    } catch (err) {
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
                                reject(new Error('Library PDF gagal dimuat dari CDN. Periksa koneksi internet Anda lalu muat ulang halaman.'));
                                return;
                            }
                            setTimeout(check, 120);
                        };
                        check();
                    });
                },

                setStatus(msg, type = 'info') {
                    this.statusMessage = msg;
                    this.statusType = type;
                },

                findSelectedTemplate() {
                    return this.templates.find((t) => String(t.id) === String(this.templateId)) || null;
                },

                getActiveUploadPreview(field) {
                    return field.uploadedImageDataUrl || field.uploadedImageUrl || null;
                },

                async handleTemplateChange() {
                    const tpl = this.findSelectedTemplate();
                    if (!tpl) {
                        this.pdfBytes = null;
                        this.fields = [];
                        this.hasPdfLoaded = false;
                        if (this.$refs.previewStage) {
                            this.$refs.previewStage.innerHTML = '';
                        }
                        this.setStatus('', 'info');
                        return;
                    }

                    if (!this.title.trim()) {
                        this.title = tpl.name;
                    }

                    this.imageBytesCache.clear();
                    await this.loadPdfFromUrl(tpl.pdf_url, true);
                },

                async rescanSelectedTemplate() {
                    const tpl = this.findSelectedTemplate();
                    if (!tpl) return;

                    const previousByName = new Map(this.fields.map((f) => [f.name, f]));
                    await this.loadPdfFromUrl(tpl.pdf_url, true, previousByName);
                },

                async loadPdfFromUrl(pdfUrl, shouldScan, preserveMap = null) {
                    this.isLoadingPdf = true;
                    this.setStatus('Memuat file Template PDF...', 'info');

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
                            this.setStatus(`Dokumen dimuat (${this.fields.length} field AcroForm).`, 'success');
                            await this.renderPreview();
                        }
                    } catch (err) {
                        this.hasPdfLoaded = false;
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
                            nativeKind: isButton ? 'PDFButton' : 'PDFTextField',
                            mode: prev ? prev.mode : (isButton ? 'image' : 'text'),
                            matchedColumnKey: prev ? prev.matchedColumnKey : null,
                            valueSource: prev ? prev.valueSource : 'manual',
                            wasManuallyEdited: prev ? Boolean(prev.wasManuallyEdited) : false,
                            isMultiline,
                            defaultText: initialText,
                            textValue: prev ? prev.textValue : initialText,
                            imageSourceType: prev ? prev.imageSourceType : 'upload',
                            uploadedImagePath: prev ? prev.uploadedImagePath : null,
                            uploadedImageUrl: prev ? prev.uploadedImageUrl : null,
                            uploadedImageDataUrl: prev ? prev.uploadedImageDataUrl : null,
                            imageFileName: prev ? prev.imageFileName : '',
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
                        this.setStatus('Tidak ditemukan Text Field atau Image Field AcroForm pada template PDF ini.', 'warning');
                        return;
                    }

                    this.hasPdfLoaded = true;

                    // Default isi manual sampai Data Template dan baris jadwal dipilih
                    if (this.selectedRow && this.selectedRow.lookup_map) {
                        this.applyRowLookupMap(this.selectedRow.lookup_map, false);
                    } else {
                        this.setStatus(
                            `Terdeteksi ${scanned.length} field AcroForm dalam mode isi manual. Pilih Data Template jika ingin auto-fill.`,
                            'success'
                        );
                        await this.renderPreview();
                    }
                },

                async handleDataTemplateChange() {
                    this.rowSearch = '';
                    this.dataTemplateRowId = '';

                    if (!this.dataTemplateId) {
                        this.dataTemplateRows = [];
                        this.fields.forEach((f) => {
                            if (f.mode === 'text') {
                                f.valueSource = 'manual';
                                f.matchedColumnKey = null;
                                f.wasManuallyEdited = false;
                            }
                        });
                        this.setStatus('Data Template dilepas. Seluruh field kembali ke mode isi manual.', 'info');
                        return;
                    }

                    this.isLoadingRows = true;
                    this.setStatus('Memuat baris jadwal dari Data Template...', 'info');

                    try {
                        const rows = await this.$wire.loadDataTemplateRows(Number(this.dataTemplateId));
                        this.dataTemplateRows = Array.isArray(rows) ? rows : [];

                        if (this.dataTemplateRows.length === 0) {
                            this.setStatus('Data Template ini belum memiliki baris jadwal aktif.', 'warning');
                        } else {
                            this.setStatus(
                                `Termuat ${this.dataTemplateRows.length} baris jadwal. Pilih satu baris jadwal untuk mengisi otomatis field AcroForm yang cocok.`,
                                'info'
                            );
                        }
                    } catch (err) {
                        this.dataTemplateRows = [];
                        this.setStatus('Gagal memuat baris jadwal: ' + (err.message || 'Kesalahan server.'), 'error');
                    } finally {
                        this.isLoadingRows = false;
                    }
                },

                async handleRowChange(overwriteManual = false) {
                    const row = this.selectedRow;

                    if (!row || !row.lookup_map) {
                        this.fields.forEach((f) => {
                            if (f.mode === 'text') {
                                f.valueSource = 'manual';
                                f.matchedColumnKey = null;
                            }
                        });
                        this.setStatus('Tidak ada baris jadwal dipilih. Field berada dalam mode isi manual.', 'info');
                        return;
                    }

                    if (!this.hasPdfLoaded) {
                        this.setStatus('Baris jadwal dipilih. Pilih Template PDF agar field AcroForm terisi otomatis.', 'info');
                        return;
                    }

                    await this.applyRowLookupMap(row.lookup_map, overwriteManual);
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
                        `Auto-fill diterapkan: ${autoCount} field cocok terisi otomatis, ${manualCount} field tetap manual.`,
                        autoCount > 0 ? 'success' : 'warning'
                    );

                    await this.renderPreview();
                },

                handleManualTextInput(field) {
                    if (field.valueSource === 'auto') {
                        field.valueSource = 'manual';
                        field.wasManuallyEdited = true;
                    } else if (String(field.textValue || '').trim() !== '') {
                        field.wasManuallyEdited = true;
                    }
                    this.schedulePreviewRender();
                },

                switchFieldMode(field, mode) {
                    if (field.mode === mode) return;
                    field.mode = mode;
                    if (mode === 'image') {
                        field.valueSource = 'manual';
                    }
                    this.schedulePreviewRender();
                },

                setImageSourceType(field, sourceType) {
                    field.imageSourceType = sourceType;
                    this.schedulePreviewRender();
                },

                selectBarcodeForField(field) {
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
                    this.schedulePreviewRender();
                },

                handleFieldImageUpload(event, field) {
                    const imgFile = event.target.files?.[0];
                    if (!imgFile) return;

                    const reader = new FileReader();
                    reader.onload = () => {
                        const img = new Image();
                        img.onerror = () => this.setStatus('File gambar tidak valid atau rusak.', 'error');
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
                            if (previousUrl) {
                                this.imageBytesCache.delete(previousUrl);
                            }
                            this.schedulePreviewRender();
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
                    this.schedulePreviewRender();
                },

                resetAllFields() {
                    this.imageBytesCache.clear();
                    this.fields.forEach((f) => {
                        f.textValue = '';
                        f.valueSource = 'manual';
                        f.matchedColumnKey = null;
                        f.wasManuallyEdited = false;
                        f.uploadedImageDataUrl = null;
                        f.uploadedImageUrl = null;
                        f.uploadedImagePath = null;
                        f.imageFileName = '';
                        f.barcodeId = '';
                        f.barcodePreviewUrl = null;
                        f.barcodeLabel = '';
                        f.barcodeContent = '';
                    });
                    this.setStatus('Semua isian field dikosongkan ke mode manual.', 'info');
                    this.schedulePreviewRender();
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

                    const pdfDoc = await window.PDFLib.PDFDocument.load(this.pdfBytes.slice(), { ignoreEncryption: true });
                    const form = pdfDoc.getForm();
                    const pages = pdfDoc.getPages();

                    for (const field of this.fields) {
                        let pdfField = null;
                        try {
                            pdfField = form.getField(field.name);
                        } catch {
                            continue;
                        }

                        if (field.mode === 'text') {
                            if (pdfField instanceof window.PDFLib.PDFTextField) {
                                pdfField.setText(field.textValue || '');
                            }
                        } else if (field.mode === 'image') {
                            const activeSrc = field.imageSourceType === 'barcode'
                                ? field.barcodePreviewUrl
                                : (field.uploadedImageDataUrl || field.uploadedImageUrl);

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
                                    if (pdfField instanceof window.PDFLib.PDFTextField) {
                                        pdfField.setText('');
                                    }
                                }
                            }
                        }
                    }

                    if (flatten) {
                        try {
                            form.flatten();
                        } catch {
                            // Abaikan jika seluruh field sudah dihapus atau tidak tersedia
                        }
                    }

                    return await pdfDoc.save();
                },

                async renderPreview() {
                    try {
                        const bytes = await this.buildFilledPdfBytes(true);
                        if (!bytes || !window.pdfjsLib) return;

                        const stage = this.$refs.previewStage;
                        if (!stage) return;

                        const pdfDoc = await window.pdfjsLib.getDocument({ data: new Uint8Array(bytes) }).promise;
                        stage.innerHTML = '';

                        for (let pageNo = 1; pageNo <= pdfDoc.numPages; pageNo++) {
                            const page = await pdfDoc.getPage(pageNo);
                            const viewport = page.getViewport({ scale: this.previewScale });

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
                    } catch (err) {
                        this.setStatus('Gagal merender pratinjau PDF: ' + err.message, 'error');
                    }
                },

                changeZoom(delta) {
                    this.previewScale = Math.min(2.2, Math.max(0.65, +(this.previewScale + delta).toFixed(2)));
                    this.renderPreview();
                },

                async downloadCustomizedPdf() {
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

                    if (!this.title.trim()) {
                        this.setStatus('Judul Custom Template wajib diisi.', 'error');
                        return;
                    }

                    if (!this.templateId) {
                        this.setStatus('Pilih Template PDF terlebih dahulu.', 'error');
                        return;
                    }

                    if (this.fields.length === 0) {
                        this.setStatus('Tidak ada field AcroForm yang dapat disimpan.', 'error');
                        return;
                    }

                    this.isSaving = true;
                    this.setStatus('Menyimpan Custom Template ke database...', 'info');

                    const payloadFields = this.fields.map((f) => ({
                        name: f.name,
                        nativeKind: f.nativeKind,
                        mode: f.mode,
                        matchedColumnKey: f.matchedColumnKey || null,
                        valueSource: f.valueSource || 'manual',
                        isMultiline: Boolean(f.isMultiline),
                        defaultText: f.defaultText || '',
                        textValue: f.textValue || '',
                        imageSourceType: f.imageSourceType || 'upload',
                        uploadedImagePath: f.uploadedImagePath || null,
                        uploadedImageDataUrl: f.uploadedImageDataUrl || null,
                        imageFileName: f.imageFileName || '',
                        barcodeId: f.barcodeId || '',
                        pageNumber: f.pageNumber || 1,
                        rect: f.rect,
                        allWidgets: f.allWidgets,
                    }));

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
                            this.setStatus(result.message || 'Data gagal disimpan.', 'error');
                            return;
                        }

                        if (result && result.ok === true && Array.isArray(result.fields)) {
                            this.fields = result.fields.map((f) => ({
                                ...f,
                                wasManuallyEdited: false,
                            }));
                            this.status = result.status || this.status;
                            this.imageBytesCache.clear();
                            this.setStatus(result.message || 'Perubahan berhasil disimpan.', 'success');
                            await this.renderPreview();
                        }
                    } catch (err) {
                        this.setStatus('Gagal menghubungi server: ' + (err.message || 'Terjadi kesalahan saat menyimpan.'), 'error');
                    } finally {
                        this.isSaving = false;
                    }
                }
            };
        }
    </script>
</x-filament-panels::page>
