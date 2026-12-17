<x-filament-panels::page>
    <div
        wire:ignore
        x-data="dataTemplateStudio(@js($this->getWorkspaceConfig()))"
        @keydown.escape.window="if (rowModalOpen) closeRowModal()"
        class="space-y-6"
    >
        {{-- Bagian 1: Metadata Dataset & Definisi Kolom Dinamis --}}
        <form @submit.prevent="submitDataset()" class="space-y-6">
            <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="border-b border-gray-200 pb-4 dark:border-gray-800">
                    <h2 class="text-base font-bold text-gray-950 dark:text-white">
                        Informasi Dataset
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">
                        Definisikan identitas dataset jadwal untuk dipakai pada auto-fill Custom Template.
                    </p>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="min-w-0">
                        <label for="dt-name" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Nama Data Template
                        </label>
                        <input
                            id="dt-name"
                            type="text"
                            x-model="name"
                            placeholder="Contoh: Jadwal Penerbangan Langsung dari Wamena"
                            required
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div class="min-w-0">
                        <label for="dt-slug" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Slug (Opsional)
                        </label>
                        <input
                            id="dt-slug"
                            type="text"
                            x-model="slug"
                            placeholder="Otomatis dari nama jika dikosongkan"
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 font-mono text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div class="min-w-0">
                        <label for="dt-category" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Kategori Moda
                        </label>
                        <select
                            id="dt-category"
                            x-model="category"
                            class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                            <template x-for="opt in categoryOptions" :key="opt.value">
                                <option :value="opt.value" x-text="opt.label"></option>
                            </template>
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label for="dt-primary-key" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Key Utama (Opsional)
                        </label>
                        <input
                            id="dt-primary-key"
                            type="text"
                            x-model="primaryDisplayKey"
                            placeholder="Contoh: nomor_penerbangan"
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 font-mono text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div class="min-w-0 md:col-span-2">
                        <label for="dt-section-title" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Judul Bagian / Sub-Tabel (Opsional)
                        </label>
                        <input
                            id="dt-section-title"
                            type="text"
                            x-model="sectionTitle"
                            placeholder="Contoh: BAGIAN 1 - LANGSUNG DARI WAMENA"
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div class="min-w-0 md:col-span-2">
                        <label for="dt-description" class="mb-1.5 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Deskripsi (Opsional)
                        </label>
                        <textarea
                            id="dt-description"
                            rows="2"
                            x-model="description"
                            placeholder="Catatan sumber data atau periode jadwal."
                            class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        ></textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label for="dt-active" class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm font-medium text-gray-900 dark:text-gray-100">
                            <input
                                id="dt-active"
                                type="checkbox"
                                x-model="isActive"
                                class="h-4 w-4 cursor-pointer rounded border-gray-300 text-primary-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                            >
                            <span>Aktif (tampil di pilihan Custom Template)</span>
                        </label>
                    </div>
                </div>
            </section>

            {{-- Definisi Kolom Dinamis --}}
            <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 pb-4 dark:border-gray-800">
                    <div>
                        <h2 class="text-base font-bold text-gray-950 dark:text-white">
                            Definisi Kolom Dinamis (<span x-text="columns.length"></span>)
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">
                            Pencocokan ke AcroForm memakai key maupun label setelah dinormalisasi ke snake_case.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="addColumn()"
                        class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-primary-600 bg-white px-4 py-2 text-xs font-semibold text-primary-700 hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-primary-500 dark:bg-gray-900 dark:text-primary-300 dark:hover:bg-primary-950/60"
                    >
                        Tambah Kolom
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    <template x-for="(col, idx) in columns" :key="col._uid">
                        <div class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 md:grid-cols-12 md:items-end dark:border-gray-800 dark:bg-gray-950">
                            <div class="min-w-0 md:col-span-4">
                                <label :for="`dt-col-key-${idx}`" class="mb-1 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                                    Key Kolom (snake_case)
                                </label>
                                <input
                                    :id="`dt-col-key-${idx}`"
                                    type="text"
                                    x-model="col.key"
                                    placeholder="nomor_penerbangan"
                                    required
                                    class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 font-mono text-xs text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                            </div>

                            <div class="min-w-0 md:col-span-4">
                                <label :for="`dt-col-label-${idx}`" class="mb-1 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                                    Label Tampilan
                                </label>
                                <input
                                    :id="`dt-col-label-${idx}`"
                                    type="text"
                                    x-model="col.label"
                                    placeholder="Nomor Penerbangan"
                                    required
                                    class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                            </div>

                            <div class="min-w-0 md:col-span-2">
                                <label :for="`dt-col-type-${idx}`" class="mb-1 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                                    Tipe
                                </label>
                                <select
                                    :id="`dt-col-type-${idx}`"
                                    x-model="col.type"
                                    class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                                    <template x-for="typeOpt in columnTypeOptions" :key="typeOpt.value">
                                        <option :value="typeOpt.value" x-text="typeOpt.label"></option>
                                    </template>
                                </select>
                            </div>

                            <div class="flex items-center gap-1.5 md:col-span-2 md:justify-end">
                                <button
                                    type="button"
                                    @click="moveColumn(idx, -1)"
                                    :disabled="idx === 0"
                                    :aria-label="`Naikkan kolom ${col.label || idx + 1}`"
                                    class="inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white text-xs font-bold text-gray-900 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                                    ^
                                </button>
                                <button
                                    type="button"
                                    @click="moveColumn(idx, 1)"
                                    :disabled="idx === columns.length - 1"
                                    :aria-label="`Turunkan kolom ${col.label || idx + 1}`"
                                    class="inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white text-xs font-bold text-gray-900 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                                    v
                                </button>
                                <button
                                    type="button"
                                    @click="removeColumn(idx)"
                                    :disabled="columns.length <= 1"
                                    class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-red-300 bg-white px-2.5 text-xs font-semibold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-red-800 dark:bg-gray-900 dark:text-red-300 dark:hover:bg-red-950/60"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <a
                        :href="listUrl"
                        class="inline-flex min-h-[44px] cursor-pointer items-center text-xs font-semibold text-gray-700 underline hover:text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-gray-300 dark:hover:text-white"
                    >
                        Kembali ke daftar Data Template
                    </a>

                    <button
                        type="submit"
                        :disabled="isSavingDataset"
                        class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg bg-primary-600 px-5 py-2 text-sm font-semibold text-white hover:bg-primary-700 active:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span x-show="!isSavingDataset" x-text="isEditMode ? 'Simpan Perubahan Dataset' : 'Simpan Data Template'"></span>
                        <span x-show="isSavingDataset">Menyimpan...</span>
                    </button>
                </div>
            </section>
        </form>

        {{-- Bagian 2: Kelola Baris Jadwal (Muncul pada mode Edit) --}}
        <section
            x-show="isEditMode"
            x-cloak
            class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6 dark:border-gray-800 dark:bg-gray-900"
        >
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 pb-4 dark:border-gray-800">
                <div>
                    <h2 class="text-base font-bold text-gray-950 dark:text-white">
                        Baris Jadwal (<span x-text="rows.length"></span>)
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">
                        Input form baris otomatis mengikuti definisi kolom yang sudah tersimpan.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openNewRowModal()"
                    class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                >
                    Tambah Baris Jadwal
                </button>
            </div>

            <div class="mt-4">
                <label for="dt-row-filter" class="sr-only">Cari baris jadwal</label>
                <input
                    id="dt-row-filter"
                    type="search"
                    x-model="rowSearch"
                    placeholder="Cari label jadwal, kode, atau nilai kolom..."
                    class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
            </div>

            <div x-show="filteredRows.length === 0" x-cloak class="mt-4 rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-300">
                Belum ada baris jadwal yang sesuai. Klik Tambah Baris Jadwal untuk menambahkan data.
            </div>

            <div x-show="filteredRows.length > 0" x-cloak class="mt-4 overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
                <table class="w-full min-w-[640px] divide-y divide-gray-200 text-left text-xs dark:divide-gray-800">
                    <thead class="bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100">
                        <tr>
                            <th class="px-3 py-3 font-semibold">#</th>
                            <th class="px-3 py-3 font-semibold">Kode</th>
                            <th class="px-3 py-3 font-semibold">Label Dropdown</th>
                            <template x-for="col in previewColumns" :key="col.key">
                                <th class="px-3 py-3 font-semibold" x-text="col.label"></th>
                            </template>
                            <th class="px-3 py-3 font-semibold">Status</th>
                            <th class="px-3 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-800 dark:bg-gray-900">
                        <template x-for="row in filteredRows" :key="row.id">
                            <tr>
                                <td class="px-3 py-2.5 text-gray-700 dark:text-gray-300" x-text="row.sort_order"></td>
                                <td class="px-3 py-2.5 font-mono font-semibold text-gray-950 dark:text-white" x-text="row.lookup_key || '-'"></td>
                                <td class="px-3 py-2.5 text-gray-950 dark:text-white" x-text="row.row_label"></td>
                                <template x-for="col in previewColumns" :key="`${row.id}-${col.key}`">
                                    <td class="px-3 py-2.5 text-gray-700 dark:text-gray-300" x-text="row.data?.[col.key] || '-'"></td>
                                </template>
                                <td class="px-3 py-2.5">
                                    <span
                                        :class="row.is_active ? 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-200' : 'border-gray-300 bg-gray-100 text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                                        class="inline-flex rounded border px-2 py-0.5 font-semibold"
                                        x-text="row.is_active ? 'Aktif' : 'Nonaktif'"
                                    ></span>
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <template x-if="pendingDeleteRowId !== row.id">
                                            <div class="inline-flex gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="openEditRowModal(row)"
                                                    class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border border-gray-300 bg-white px-3 text-xs font-semibold text-gray-900 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700"
                                                >
                                                    Edit
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="pendingDeleteRowId = row.id"
                                                    class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border border-red-300 bg-white px-3 text-xs font-semibold text-red-700 hover:bg-red-50 dark:border-red-800 dark:bg-gray-900 dark:text-red-300 dark:hover:bg-red-950/60"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </template>

                                        <template x-if="pendingDeleteRowId === row.id">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="confirmDeleteRow(row.id)"
                                                    :disabled="isDeletingRow"
                                                    class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg bg-red-600 px-3 text-xs font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50"
                                                >
                                                    Yakin Hapus
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="pendingDeleteRowId = null"
                                                    class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border border-gray-300 bg-white px-3 text-xs font-semibold text-gray-900 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                                                >
                                                    Batal
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Modal Tambah / Edit Baris Jadwal --}}
        <div
            x-show="rowModalOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="dt-row-modal-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/60 p-4"
            @click.self="closeRowModal()"
        >
            <form
                @submit.prevent="submitRow()"
                class="max-h-[90dvh] w-full max-w-2xl overflow-y-auto rounded-xl border border-gray-200 bg-white p-5 shadow-xl sm:p-6 dark:border-gray-800 dark:bg-gray-900"
            >
                <div class="flex items-center justify-between gap-2 border-b border-gray-200 pb-3 dark:border-gray-800">
                    <h3 id="dt-row-modal-title" class="text-base font-bold text-gray-950 dark:text-white" x-text="rowForm.id ? 'Edit Baris Jadwal' : 'Tambah Baris Jadwal'"></h3>
                    <button
                        type="button"
                        @click="closeRowModal()"
                        aria-label="Tutup dialog"
                        class="inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 text-sm font-bold text-gray-900 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-100 dark:hover:bg-gray-800"
                    >
                        X
                    </button>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="dt-rf-label" class="mb-1 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                            Label Dropdown
                        </label>
                        <input
                            id="dt-rf-label"
                            type="text"
                            x-model="rowForm.row_label"
                            placeholder="Contoh: IW-1634 | Wings Air | Wamena - Jayapura (07:30)"
                            required
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div>
                        <label for="dt-rf-key" class="mb-1 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                            Kode Pencarian Cepat (Opsional)
                        </label>
                        <input
                            id="dt-rf-key"
                            type="text"
                            x-model="rowForm.lookup_key"
                            placeholder="Contoh: IW-1634"
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 font-mono text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div>
                        <label for="dt-rf-order" class="mb-1 block text-xs font-semibold text-gray-900 dark:text-gray-100">
                            Urutan
                        </label>
                        <input
                            id="dt-rf-order"
                            type="number"
                            min="0"
                            x-model.number="rowForm.sort_order"
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                    </div>

                    <div class="md:col-span-2">
                        <label for="dt-rf-active" class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-xs font-medium text-gray-900 dark:text-gray-100">
                            <input
                                id="dt-rf-active"
                                type="checkbox"
                                x-model="rowForm.is_active"
                                class="h-4 w-4 cursor-pointer rounded border-gray-300 text-primary-600"
                            >
                            <span>Baris aktif</span>
                        </label>
                    </div>

                    <div class="border-t border-gray-200 pt-3 md:col-span-2 dark:border-gray-800">
                        <h4 class="text-xs font-bold text-gray-950 dark:text-white">
                            Isi Data Kolom
                        </h4>
                    </div>

                    <template x-for="col in savedColumns" :key="`rf-${col.key}`">
                        <div>
                            <label :for="`dt-rf-col-${col.key}`" class="mb-1 block text-xs font-semibold text-gray-900 dark:text-gray-100" x-text="col.label"></label>
                            <input
                                :id="`dt-rf-col-${col.key}`"
                                :type="col.type === 'integer' ? 'number' : 'text'"
                                x-model="rowForm.data[col.key]"
                                :placeholder="col.type === 'time' ? 'Contoh: 07:30' : (col.type === 'date' ? 'Contoh: 2026-12-17' : '')"
                                class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            >
                        </div>
                    </template>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <button
                        type="button"
                        @click="closeRowModal()"
                        class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border border-gray-300 bg-white px-4 text-xs font-semibold text-gray-900 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="isSavingRow"
                        class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg bg-primary-600 px-4 text-xs font-semibold text-white hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span x-show="!isSavingRow" x-text="rowForm.id ? 'Simpan Baris' : 'Tambahkan Baris'"></span>
                        <span x-show="isSavingRow">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @include('filament.partials.notification-helper')

    <script>
        function dataTemplateStudio(config) {
            const initial = config.initialState || {};
            let uidSeq = 1;
            const withUid = (col) => ({
                _uid: uidSeq++,
                key: col.key || '',
                label: col.label || '',
                type: col.type || 'string',
            });

            const initialColumns = Array.isArray(initial.columns) && initial.columns.length > 0
                ? initial.columns.map(withUid)
                : [withUid({})];

            return {
                isEditMode: Boolean(config.isEditMode),
                listUrl: config.listUrl,
                categoryOptions: Object.entries(config.categories || {}).map(([value, label]) => ({ value, label })),
                columnTypeOptions: Object.entries(config.columnTypes || {}).map(([value, label]) => ({ value, label })),

                name: initial.name || '',
                slug: initial.slug || '',
                category: initial.category || 'pesawat',
                primaryDisplayKey: initial.primary_display_key || '',
                sectionTitle: initial.section_title || '',
                description: initial.description || '',
                isActive: initial.is_active !== undefined ? Boolean(initial.is_active) : true,

                columns: initialColumns,
                savedColumns: initialColumns.map((c) => ({ key: c.key, label: c.label, type: c.type })).filter((c) => c.key),
                rows: Array.isArray(config.initialRows) ? config.initialRows : [],
                rowSearch: '',

                isSavingDataset: false,
                rowModalOpen: false,
                isSavingRow: false,
                isDeletingRow: false,
                pendingDeleteRowId: null,
                rowForm: {
                    id: null,
                    row_label: '',
                    lookup_key: '',
                    sort_order: 0,
                    is_active: true,
                    data: {},
                },

                get previewColumns() {
                    return this.savedColumns.filter((c) => c.key !== 'no').slice(0, 3);
                },

                get filteredRows() {
                    const q = (this.rowSearch || '').trim().toLowerCase();
                    if (!q) {
                        return this.rows;
                    }

                    return this.rows.filter((row) => {
                        if (String(row.row_label || '').toLowerCase().includes(q)) {
                            return true;
                        }
                        if (String(row.lookup_key || '').toLowerCase().includes(q)) {
                            return true;
                        }
                        return Object.values(row.data || {}).some((v) => String(v || '').toLowerCase().includes(q));
                    });
                },

                notify(type, title, body = '') {
                    window.filamentNotify(type, title, body, this.$wire);
                },

                addColumn() {
                    this.columns.push(withUid({ key: '', label: '', type: 'string' }));
                },

                removeColumn(idx) {
                    if (this.columns.length <= 1) {
                        return;
                    }
                    this.columns.splice(idx, 1);
                },

                moveColumn(idx, delta) {
                    const target = idx + delta;
                    if (target < 0 || target >= this.columns.length) {
                        return;
                    }
                    const item = this.columns.splice(idx, 1)[0];
                    this.columns.splice(target, 0, item);
                },

                async submitDataset() {
                    if (this.isSavingDataset) {
                        return;
                    }

                    this.isSavingDataset = true;
                    try {
                        const result = await this.$wire.saveDataset({
                            name: this.name.trim(),
                            slug: this.slug.trim() || null,
                            category: this.category,
                            primary_display_key: this.primaryDisplayKey.trim() || null,
                            section_title: this.sectionTitle.trim() || null,
                            description: this.description.trim() || null,
                            is_active: Boolean(this.isActive),
                            columns: this.columns.map((c) => ({
                                key: String(c.key || '').trim(),
                                label: String(c.label || '').trim(),
                                type: c.type || 'string',
                            })),
                        });

                        if (result && result.ok === true && this.isEditMode) {
                            this.slug = result.slug || this.slug;
                            if (Array.isArray(result.columns)) {
                                this.savedColumns = result.columns;
                            }
                        }
                    } catch (err) {
                        this.notify('danger', 'Gagal menghubungi server', err.message || 'Terjadi kesalahan saat menyimpan dataset.');
                    } finally {
                        this.isSavingDataset = false;
                    }
                },

                openNewRowModal() {
                    const emptyData = {};
                    this.savedColumns.forEach((col) => {
                        emptyData[col.key] = '';
                    });

                    this.rowForm = {
                        id: null,
                        row_label: '',
                        lookup_key: '',
                        sort_order: this.rows.length + 1,
                        is_active: true,
                        data: emptyData,
                    };
                    this.rowModalOpen = true;
                },

                openEditRowModal(row) {
                    const mappedData = {};
                    this.savedColumns.forEach((col) => {
                        mappedData[col.key] = row.data?.[col.key] ?? '';
                    });

                    this.rowForm = {
                        id: row.id,
                        row_label: row.row_label || '',
                        lookup_key: row.lookup_key || '',
                        sort_order: Number(row.sort_order || 0),
                        is_active: Boolean(row.is_active),
                        data: mappedData,
                    };
                    this.rowModalOpen = true;
                },

                closeRowModal() {
                    this.rowModalOpen = false;
                },

                async submitRow() {
                    if (this.isSavingRow) {
                        return;
                    }

                    this.isSavingRow = true;
                    try {
                        const result = await this.$wire.saveRow({
                            id: this.rowForm.id,
                            row_label: this.rowForm.row_label,
                            lookup_key: this.rowForm.lookup_key,
                            sort_order: Number(this.rowForm.sort_order || 0),
                            is_active: Boolean(this.rowForm.is_active),
                            data: this.rowForm.data,
                        });

                        if (result && result.ok === true && Array.isArray(result.rows)) {
                            this.rows = result.rows;
                            this.rowModalOpen = false;
                        }
                    } catch (err) {
                        this.notify('danger', 'Gagal menyimpan baris', err.message || 'Terjadi kesalahan saat menghubungi server.');
                    } finally {
                        this.isSavingRow = false;
                    }
                },

                async confirmDeleteRow(rowId) {
                    if (this.isDeletingRow) {
                        return;
                    }

                    this.isDeletingRow = true;
                    try {
                        const result = await this.$wire.deleteRow(Number(rowId));
                        if (result && result.ok === true && Array.isArray(result.rows)) {
                            this.rows = result.rows;
                        }
                    } catch (err) {
                        this.notify('danger', 'Gagal menghapus baris', err.message || 'Terjadi kesalahan saat menghubungi server.');
                    } finally {
                        this.isDeletingRow = false;
                        this.pendingDeleteRowId = null;
                    }
                },
            };
        }
    </script>
</x-filament-panels::page>
