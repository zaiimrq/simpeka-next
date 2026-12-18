<x-filament-panels::page>
    @php
        $workspaceConfig = $this->getWorkspaceConfig();
        $isEditMode = (bool) ($workspaceConfig['isEditMode'] ?? false);
    @endphp

    @assets
        @vite('resources/js/data-template-studio.js')
    @endassets

    <div
        wire:ignore
        x-data="dataTemplateStudio(@js($workspaceConfig))"
        @keydown.escape.window="handleEscapeKey()"
        class="space-y-4 sm:space-y-5"
    >
        @if ($isEditMode)
            <div
                class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-gray-200 bg-white p-2 shadow-xs dark:border-gray-800 dark:bg-gray-900"
            >
                <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Bagian data">
                    <button
                        type="button"
                        x-ref="tabRows"
                        id="dt-tab-rows"
                        role="tab"
                        aria-controls="dt-panel-rows"
                        :aria-selected="activeTab === 'rows'"
                        :tabindex="activeTab === 'rows' ? 0 : -1"
                        @click="switchTab('rows')"
                        @keydown.arrow-right.prevent="switchTab('settings', true)"
                        @keydown.end.prevent="switchTab('settings', true)"
                        :class="activeTab === 'rows'
                            ? 'border-amber-500 bg-amber-500 text-gray-950 hover:bg-amber-400'
                            : 'border-transparent bg-gray-100 text-gray-800 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                        class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-lg border px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                    >
                        <span>Daftar Data</span>
                        <span class="tabular-nums opacity-80" x-text="`(${rows.length})`"></span>
                    </button>

                    <button
                        type="button"
                        x-ref="tabSettings"
                        id="dt-tab-settings"
                        role="tab"
                        aria-controls="dt-panel-settings"
                        :aria-selected="activeTab === 'settings'"
                        :tabindex="activeTab === 'settings' ? 0 : -1"
                        @click="switchTab('settings')"
                        @keydown.arrow-left.prevent="switchTab('rows', true)"
                        @keydown.home.prevent="switchTab('rows', true)"
                        :class="activeTab === 'settings'
                            ? 'border-amber-500 bg-amber-500 text-gray-950 hover:bg-amber-400'
                            : 'border-transparent bg-gray-100 text-gray-800 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                        class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 rounded-lg border px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                    >
                        <span>Pengaturan</span>
                        <span
                            x-show="hasUnsavedSettingsChanges"
                            x-cloak
                            class="inline-flex rounded-md border border-amber-300 bg-amber-50 px-1.5 py-0.5 text-xs font-medium text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200"
                        >
                            Belum disimpan
                        </span>
                    </button>
                </div>

                <a
                    :href="listUrl"
                    class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-lg px-3 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 hover:text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white dark:focus-visible:outline-amber-400"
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
                    <span>Kembali</span>
                </a>
            </div>

            <section
                id="dt-panel-rows"
                role="tabpanel"
                aria-labelledby="dt-tab-rows"
                x-show="activeTab === 'rows'"
                x-cloak
                class="min-w-0 rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900"
            >
                <div class="flex flex-col gap-3 border-b border-gray-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 dark:border-gray-800">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                            Daftar Data
                            <span class="ml-1 font-normal tabular-nums text-gray-600 dark:text-gray-400" x-text="`(${rows.length})`"></span>
                        </h2>
                        <p
                            x-show="hasUnsavedSettingsChanges"
                            x-cloak
                            class="mt-1 text-xs font-medium text-amber-900 dark:text-amber-300"
                        >
                            Ada perubahan kolom belum disimpan. Simpan di tab Pengaturan agar formulir dan contoh impor ikut berubah.
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:flex sm:shrink-0 sm:items-center">
                        <button
                            type="button"
                            @click="openImportModal($event.currentTarget)"
                            class="inline-flex min-h-[44px] cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                        >
                            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" class="h-4 w-4 shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 12.5V3.5m0 0-3.25 3.25M10 3.5l3.25 3.25M3.5 13v2a1.5 1.5 0 0 0 1.5 1.5h10a1.5 1.5 0 0 0 1.5-1.5v-2" />
                            </svg>
                            <span>Import Excel</span>
                        </button>

                        <button
                            type="button"
                            @click="openNewRowModal($event.currentTarget)"
                            class="inline-flex min-h-[44px] cursor-pointer items-center justify-center whitespace-nowrap rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-gray-950 transition-colors hover:bg-amber-400 active:bg-amber-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                        >
                            Tambah Data
                        </button>
                    </div>
                </div>

                <div
                    x-show="rows.length > 0"
                    class="flex flex-col gap-2 border-b border-gray-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6 dark:border-gray-800"
                >
                    <div class="w-full sm:max-w-sm">
                        <label for="dt-row-filter" class="sr-only">Cari data</label>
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
                                id="dt-row-filter"
                                type="search"
                                x-model="rowSearch"
                                @input="pendingDeleteRowId = null"
                                placeholder="Cari data..."
                                class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white py-2 pr-3.5 pl-9 text-sm text-gray-950 placeholder:text-gray-500 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:placeholder:text-gray-400 dark:focus-visible:outline-amber-400"
                            >
                        </div>
                    </div>

                    <p
                        x-show="hiddenTableColumnsCount > 0"
                        x-cloak
                        class="text-xs text-gray-600 dark:text-gray-400"
                        x-text="`Menampilkan ${visibleTableColumns.length} dari ${tableColumns.length} kolom. Klik Lihat untuk detail lengkap.`"
                    ></p>
                </div>

                <div x-show="rows.length === 0" class="px-4 py-10 text-center sm:px-6">
                    <p class="text-sm font-semibold text-gray-950 dark:text-white">
                        Belum ada data tersimpan
                    </p>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-gray-600 dark:text-gray-400">
                        Tambah satu per satu atau unggah sekaligus dari file Excel.
                    </p>
                    <div class="mt-4 flex flex-col justify-center gap-2 sm:flex-row">
                        <button
                            type="button"
                            @click="openImportModal($event.currentTarget)"
                            class="inline-flex min-h-[44px] cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-5 py-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                        >
                            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" class="h-4 w-4 shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 12.5V3.5m0 0-3.25 3.25M10 3.5l3.25 3.25M3.5 13v2a1.5 1.5 0 0 0 1.5 1.5h10a1.5 1.5 0 0 0 1.5-1.5v-2" />
                            </svg>
                            <span>Import Excel</span>
                        </button>

                        <button
                            type="button"
                            @click="openNewRowModal($event.currentTarget)"
                            class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg bg-amber-500 px-5 py-2 text-sm font-semibold text-gray-950 transition-colors hover:bg-amber-400 active:bg-amber-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:focus-visible:outline-amber-400"
                        >
                            Tambah Data
                        </button>
                    </div>
                </div>

                <div x-show="rows.length > 0 && filteredRows.length === 0" class="px-4 py-10 text-center sm:px-6">
                    <p class="text-sm font-semibold text-gray-950 dark:text-white">
                        Data tidak ditemukan
                    </p>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        Coba kata kunci lain atau tampilkan semua data.
                    </p>
                    <button
                        type="button"
                        @click="rowSearch = ''"
                        class="mt-4 inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                    >
                        Reset Pencarian
                    </button>
                </div>

                <ul x-show="filteredRows.length > 0" class="divide-y divide-gray-200 md:hidden dark:divide-gray-800">
                    <template x-for="(row, rowIdx) in filteredRows" :key="`m-${row.id}`">
                        <li class="space-y-3 p-4">
                            <div class="min-w-0">
                                <p class="text-xs font-medium tabular-nums text-gray-600 dark:text-gray-400" x-text="`#${rowIdx + 1}`"></p>
                                <p
                                    class="mt-0.5 truncate text-sm font-semibold text-gray-950 dark:text-white"
                                    :title="visibleTableColumns.length > 0 ? (row.data?.[visibleTableColumns[0].key] ?? '') : ''"
                                    x-text="visibleTableColumns.length > 0 ? displayValue(row.data?.[visibleTableColumns[0].key]) : `Data #${rowIdx + 1}`"
                                ></p>
                            </div>

                            <dl x-show="visibleTableColumns.length > 1" class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                <template x-for="col in visibleTableColumns.slice(1)" :key="`mc-${row.id}-${col.key}`">
                                    <div class="min-w-0">
                                        <dt class="truncate text-gray-600 dark:text-gray-400" x-text="col.label"></dt>
                                        <dd
                                            class="mt-0.5 truncate font-medium text-gray-900 dark:text-gray-100"
                                            :title="row.data?.[col.key] ?? ''"
                                            x-text="displayValue(row.data?.[col.key])"
                                        ></dd>
                                    </div>
                                </template>
                            </dl>

                            <p
                                x-show="hiddenTableColumnsCount > 0"
                                x-cloak
                                class="text-xs text-gray-600 dark:text-gray-400"
                                x-text="`+${hiddenTableColumnsCount} kolom lainnya`"
                            ></p>

                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <template x-if="pendingDeleteRowId !== row.id">
                                    <div class="grid w-full grid-cols-3 gap-2">
                                        <button
                                            type="button"
                                            @click="openViewRowModal(row, $event.currentTarget)"
                                            class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                                        >
                                            Lihat
                                        </button>
                                        <button
                                            type="button"
                                            @click="openEditRowModal(row, $event.currentTarget)"
                                            class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            @click="pendingDeleteRowId = row.id"
                                            class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-red-300 bg-white px-2 text-sm font-medium text-red-700 transition-colors hover:bg-red-50 active:bg-red-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 motion-reduce:transition-none dark:border-red-800 dark:bg-gray-950 dark:text-red-300 dark:hover:bg-red-950/60 dark:focus-visible:outline-red-400"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </template>

                                <template x-if="pendingDeleteRowId === row.id">
                                    <div class="grid w-full grid-cols-2 gap-2">
                                        <button
                                            type="button"
                                            @click="confirmDeleteRow(row.id)"
                                            :disabled="isDeletingRow"
                                            class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg bg-red-600 px-3 text-sm font-semibold text-white transition-colors hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none"
                                        >
                                            <span x-show="!isDeletingRow">Yakin Hapus</span>
                                            <span x-show="isDeletingRow">Menghapus...</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="pendingDeleteRowId = null"
                                            :disabled="isDeletingRow"
                                            class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                                        >
                                            Batal
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </li>
                    </template>
                </ul>

                <div x-show="filteredRows.length > 0" class="hidden overflow-x-auto md:block">
                    <table class="w-full min-w-[46rem] table-fixed divide-y divide-gray-200 text-left text-sm dark:divide-gray-800">
                        <thead class="bg-gray-50 text-xs font-medium text-gray-700 dark:bg-gray-950 dark:text-gray-300">
                            <tr>
                                <th class="w-16 px-4 py-3 sm:pr-3 sm:pl-6">#</th>
                                <template x-for="col in visibleTableColumns" :key="`th-${col.key}`">
                                    <th class="px-4 py-3" :title="col.label">
                                        <span class="block truncate" x-text="col.label"></span>
                                    </th>
                                </template>
                                <th class="w-[16.5rem] px-4 py-3 text-right sm:pr-6 sm:pl-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-800 dark:bg-gray-900">
                            <template x-for="(row, rowIdx) in filteredRows" :key="`d-${row.id}`">
                                <tr class="transition-colors hover:bg-gray-50/80 dark:hover:bg-gray-800/40 motion-reduce:transition-none">
                                    <td class="px-4 py-3 tabular-nums text-gray-600 sm:pr-3 sm:pl-6 dark:text-gray-400" x-text="rowIdx + 1"></td>
                                    <template x-for="(col, colIdx) in visibleTableColumns" :key="`td-${row.id}-${col.key}`">
                                        <td class="px-4 py-3" :title="row.data?.[col.key] ?? ''">
                                            <span
                                                :class="colIdx === 0 ? 'font-medium text-gray-950 dark:text-white' : 'text-gray-700 dark:text-gray-300'"
                                                class="block truncate"
                                                x-text="displayValue(row.data?.[col.key])"
                                            ></span>
                                        </td>
                                    </template>
                                    <td class="px-4 py-3 text-right sm:pr-6 sm:pl-3">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <template x-if="pendingDeleteRowId !== row.id">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        @click="openViewRowModal(row, $event.currentTarget)"
                                                        class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                                                    >
                                                        Lihat
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="openEditRowModal(row, $event.currentTarget)"
                                                        class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="pendingDeleteRowId = row.id"
                                                        class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border border-red-300 bg-white px-3 text-sm font-medium text-red-700 transition-colors hover:bg-red-50 active:bg-red-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 motion-reduce:transition-none dark:border-red-800 dark:bg-gray-950 dark:text-red-300 dark:hover:bg-red-950/60 dark:focus-visible:outline-red-400"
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
                                                        class="inline-flex min-h-[44px] cursor-pointer items-center whitespace-nowrap rounded-lg bg-red-600 px-3.5 text-sm font-semibold text-white transition-colors hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none"
                                                    >
                                                        <span x-show="!isDeletingRow">Yakin</span>
                                                        <span x-show="isDeletingRow">...</span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="pendingDeleteRowId = null"
                                                        :disabled="isDeletingRow"
                                                        class="inline-flex min-h-[44px] cursor-pointer items-center rounded-lg border border-gray-300 bg-white px-3.5 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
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
        @endif

        <form
            id="dt-panel-settings"
            :role="isEditMode ? 'tabpanel' : null"
            :aria-labelledby="isEditMode ? 'dt-tab-settings' : null"
            x-show="!isEditMode || activeTab === 'settings'"
            novalidate
            @submit.prevent="submitDataset()"
            class="space-y-4 sm:space-y-5"
        >
            @if (! $isEditMode)
                <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs sm:p-5 dark:border-gray-800 dark:bg-gray-900">
                    <div
                        x-show="!hasStagedImport"
                        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                                Import dari Excel atau CSV
                            </h2>
                            <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-400">
                                Opsional. Unggah file untuk mengisi kolom dan data awal sekaligus saat menyimpan.
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-2 sm:flex sm:shrink-0 sm:items-center">
                            <button
                                type="button"
                                @click="downloadSampleFile()"
                                :disabled="isDownloadingSample || importTemplateHeaders.length === 0"
                                class="inline-flex min-h-[44px] cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                            >
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" class="h-4 w-4 shrink-0">
                                    <path stroke-linecap="square" d="M10 3v9m0 0-3.25-3.25M10 12l3.25-3.25M3.5 14v2.5h13V14" />
                                </svg>
                                <span x-text="isDownloadingSample ? 'Menyiapkan...' : 'Unduh Contoh Excel'"></span>
                            </button>

                            <button
                                type="button"
                                @click="openImportModal($event.currentTarget)"
                                class="inline-flex min-h-[44px] cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-amber-500 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-950 transition-colors hover:bg-amber-100 active:bg-amber-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-amber-400 dark:bg-amber-950/60 dark:text-amber-100 dark:hover:bg-amber-900/70 dark:focus-visible:outline-amber-400"
                            >
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" class="h-4 w-4 shrink-0">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 12.5V3.5m0 0-3.25 3.25M10 3.5l3.25 3.25M3.5 13v2a1.5 1.5 0 0 0 1.5 1.5h10a1.5 1.5 0 0 0 1.5-1.5v-2" />
                                </svg>
                                <span>Import File</span>
                            </button>
                        </div>
                    </div>

                    <div
                        x-show="hasStagedImport"
                        x-cloak
                        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-amber-900 dark:text-amber-300">
                                File siap diimpor saat data disimpan
                            </p>
                            <p class="mt-0.5 truncate text-sm font-semibold text-gray-950 dark:text-white" x-text="importFileName"></p>
                            <p class="mt-0.5 text-xs tabular-nums text-gray-600 dark:text-gray-400" x-text="importFileSummary"></p>
                        </div>

                        <div class="grid grid-cols-2 gap-2 sm:flex sm:shrink-0 sm:items-center">
                            <button
                                type="button"
                                @click="openImportModal($event.currentTarget)"
                                class="inline-flex min-h-[44px] cursor-pointer items-center justify-center whitespace-nowrap rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:hover:bg-gray-800 dark:focus-visible:outline-amber-400"
                            >
                                Atur Ulang
                            </button>

                            <button
                                type="button"
                                @click="clearStagedImport()"
                                class="inline-flex min-h-[44px] cursor-pointer items-center justify-center whitespace-nowrap rounded-lg border border-red-300 bg-white px-3.5 py-2 text-sm font-medium text-red-700 transition-colors hover:bg-red-50 active:bg-red-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 motion-reduce:transition-none dark:border-red-800 dark:bg-gray-950 dark:text-red-300 dark:hover:bg-red-950/60 dark:focus-visible:outline-red-400"
                            >
                                Hapus File
                            </button>
                        </div>
                    </div>
                </section>
            @endif

            <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs sm:p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="border-b border-gray-200 pb-3.5 dark:border-gray-800">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                        Info Data
                    </h2>
                    <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-400">
                        Dipakai untuk mengisi dokumen secara otomatis.
                    </p>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label for="dt-name" class="mb-1.5 block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Nama Data
                            <span class="ml-0.5 text-red-600 dark:text-red-400" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="dt-name"
                            type="text"
                            x-model="name"
                            @input="if (name.trim() !== '') nameError = ''"
                            placeholder="Misal: Jadwal Pesawat Wamena"
                            :aria-invalid="Boolean(nameError)"
                            :class="nameError
                                ? 'border-red-500 focus-visible:outline-red-600 dark:border-red-500 dark:focus-visible:outline-red-400'
                                : 'border-gray-300 focus-visible:outline-amber-600 dark:border-gray-700 dark:focus-visible:outline-amber-400'"
                            class="min-h-[44px] w-full rounded-lg border bg-white px-3.5 py-2 text-sm text-gray-950 placeholder:text-gray-500 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 motion-reduce:transition-none dark:bg-gray-950 dark:text-gray-100 dark:placeholder:text-gray-400"
                        >
                        <p
                            x-show="nameError"
                            x-cloak
                            role="alert"
                            class="mt-1.5 text-xs font-medium text-red-700 dark:text-red-300"
                            x-text="nameError"
                        ></p>
                    </div>

                    <div class="min-w-0">
                        <label for="dt-category" class="mb-1.5 block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Kategori
                        </label>
                        <select
                            id="dt-category"
                            x-model="category"
                            class="min-h-[44px] w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-950 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:focus-visible:outline-amber-400"
                        >
                            <template x-for="opt in categoryOptions" :key="opt.value">
                                <option :value="opt.value" x-text="opt.label"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <label for="dt-active" class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm font-medium text-gray-900 dark:text-gray-100">
                        <input
                            id="dt-active"
                            type="checkbox"
                            x-model="isActive"
                            class="h-4 w-4 cursor-pointer rounded border-gray-300 text-amber-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 dark:border-gray-600 dark:bg-gray-950 dark:focus-visible:outline-amber-400"
                        >
                        <span>Tampilkan di pilihan dokumen</span>
                    </label>

                    <button
                        type="button"
                        @click="showAdvanced = !showAdvanced"
                        :aria-expanded="showAdvanced"
                        aria-controls="dt-advanced-fields"
                        class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-lg px-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 hover:text-gray-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white dark:focus-visible:outline-amber-400"
                    >
                        <span>Pengaturan lanjutan</span>
                        <svg
                            aria-hidden="true"
                            viewBox="0 0 20 20"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.75"
                            :class="showAdvanced ? 'rotate-180' : ''"
                            class="h-4 w-4 shrink-0 transition-transform motion-reduce:transition-none"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 7.5 10 12.5 15 7.5" />
                        </svg>
                    </button>
                </div>

                <div
                    id="dt-advanced-fields"
                    x-show="showAdvanced"
                    x-cloak
                    class="mt-4 grid grid-cols-1 gap-4 border-t border-gray-200 pt-4 sm:grid-cols-2 dark:border-gray-800"
                >
                    <div class="min-w-0">
                        <label for="dt-slug" class="mb-1.5 block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Alamat Singkat (Opsional)
                        </label>
                        <input
                            id="dt-slug"
                            type="text"
                            x-model="slug"
                            placeholder="Otomatis dari nama"
                            class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 font-mono text-sm text-gray-950 placeholder:text-gray-500 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100 dark:placeholder:text-gray-400 dark:focus-visible:outline-amber-400"
                        >
                    </div>

                    <div class="min-w-0">
                        <label for="dt-primary-key" class="mb-1.5 block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Kolom Utama (Opsional)
                        </label>
                        <select
                            id="dt-primary-key"
