const MAX_IMPORT_BYTES = 5 * 1024 * 1024;

const FOCUSABLE_SELECTOR = [
    "a[href]",
    "button:not([disabled])",
    'input:not([disabled]):not([type="hidden"])',
    "select:not([disabled])",
    "textarea:not([disabled])",
    '[tabindex]:not([tabindex="-1"])',
].join(", ");

const toSnakeKey = (value) =>
    String(value || "")
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/[^a-z0-9]+/g, "_")
        .replace(/^_+|_+$/g, "");

const buildSnapshot = (state) =>
    JSON.stringify({
        name: String(state.name || "").trim(),
        slug: String(state.slug || "").trim(),
        category: String(state.category || ""),
        primaryDisplayKey: String(state.primaryDisplayKey || "").trim(),
        sectionTitle: String(state.sectionTitle || "").trim(),
        description: String(state.description || "").trim(),
        isActive: Boolean(state.isActive),
        columns: state.columns.map((c) => ({
            key: String(c.key || "").trim(),
            label: String(c.label || "").trim(),
            type: c.type || "string",
        })),
    });

export default function dataTemplateStudio(config = {}) {
    const initial = config.initialState || {};
    let uidSeq = 1;
    let stagedBackup = null;

    const withUid = (col, isSaved = false) => ({
        _uid: uidSeq++,
        key: col.key || "",
        label: col.label || "",
        type: col.type || "string",
        _keyTouched: isSaved && Boolean(col.key),
        _labelError: "",
        _keyError: "",
    });

    const initialColumns =
        Array.isArray(initial.columns) && initial.columns.length > 0
            ? initial.columns.map((col) => withUid(col, true))
            : [withUid({}, false)];

    const initialStateObj = {
        name: initial.name || "",
        slug: initial.slug || "",
        category: initial.category || "pesawat",
        primaryDisplayKey: initial.primary_display_key || "",
        sectionTitle: initial.section_title || "",
        description: initial.description || "",
        isActive:
            initial.is_active !== undefined ? Boolean(initial.is_active) : true,
        columns: initialColumns,
    };

    return {
        isEditMode: Boolean(config.isEditMode),
        listUrl: config.listUrl,
        categoryOptions: Object.entries(config.categories || {}).map(
            ([value, label]) => ({ value, label }),
        ),
        columnTypeOptions: Object.entries(config.columnTypes || {}).map(
            ([value, label]) => ({ value, label }),
        ),

        activeTab: config.isEditMode ? "rows" : "settings",
        showAdvanced: false,
        showColumnKeys: false,

        name: initialStateObj.name,
        nameError: "",
        slug: initialStateObj.slug,
        category: initialStateObj.category,
        primaryDisplayKey: initialStateObj.primaryDisplayKey,
        sectionTitle: initialStateObj.sectionTitle,
        description: initialStateObj.description,
        isActive: initialStateObj.isActive,

        columns: initialColumns,
        savedColumns: initialColumns
            .map((c) => ({ key: c.key, label: c.label, type: c.type }))
            .filter((c) => c.key),
        savedSnapshot: buildSnapshot(initialStateObj),

        rows: Array.isArray(config.initialRows) ? config.initialRows : [],
        rowSearch: "",

        isSavingDataset: false,
        rowModalOpen: false,
        lastModalTrigger: null,
        viewModalOpen: false,
        viewingRow: null,
        lastViewTrigger: null,
        isSavingRow: false,
        isDeletingRow: false,
        pendingDeleteRowId: null,
        rowFormError: "",
        rowForm: {
            id: null,
            sort_order: 0,
            data: {},
        },

        importModalOpen: false,
        lastImportTrigger: null,
        importDragOver: false,
        isUploadingFile: false,
        importUploadProgress: 0,
        isParsingFile: false,
        isImportingRows: false,
        isDownloadingSample: false,
        hasStagedImport: false,
        replacedFileInModal: false,
        importError: "",
        importNotice: "",
        importFileName: "",
        importSheetNames: [],
        importSelectedSheet: "",
        importHeaders: [],
        importTotalRows: 0,
        importSampleRows: [],
        importMode: "append",
        importUseQueue: false,
        importMap: {},

        destroy() {
            stagedBackup = null;
            document.body.style.overflow = "";
        },

        displayValue(value) {
            if (value === null || value === undefined) return "-";
            const str = String(value).trim();
            return str === "" ? "-" : str;
        },

        get hasUnsavedSettingsChanges() {
            return this.currentSettingsSnapshot() !== this.savedSnapshot;
        },

        get nextSortOrder() {
            return (
                this.rows.reduce(
                    (max, r) => Math.max(max, Number(r.sort_order) || 0),
                    0,
                ) + 1
            );
        },

        get viewingRowNumber() {
            if (!this.viewingRow) return null;
            const idx = this.rows.findIndex((r) => r.id === this.viewingRow.id);
            return idx >= 0 ? idx + 1 : null;
        },

        get importBusy() {
            return Boolean(
                this.isUploadingFile ||
                this.isParsingFile ||
                this.isImportingRows,
            );
        },

        get hasImportFile() {
            return Boolean(this.importFileName);
        },

        get hasLoadedImportFile() {
            return Boolean(
                this.importFileName &&
                this.importHeaders.length > 0 &&
                this.importTotalRows > 0,
            );
        },

        get hasMappedColumn() {
            return this.importTargetColumns.some(
                (col) => String(this.importMap[col.key] ?? "") !== "",
            );
        },

        get importSubmitDisabled() {
            return (
                this.importBusy ||
                !this.hasLoadedImportFile ||
                !this.hasMappedColumn
            );
        },

        get importDropzoneTitle() {
            if (this.isUploadingFile)
                return `Mengunggah file... ${this.importUploadProgress}%`;
            if (this.isParsingFile) return "Membaca file...";
            if (this.importDragOver) return "Lepaskan file di sini";
            return "Pilih file atau seret ke sini";
        },

        get importFileSummary() {
            const parts = [];
            if (this.importSheetNames.length > 1 && this.importSelectedSheet) {
                parts.push(`Sheet: ${this.importSelectedSheet}`);
            }
            if (this.importTotalRows > 0) {
                parts.push(`${this.importTotalRows} baris siap`);
            }
            return parts.join(" | ");
        },

        get activeColumns() {
            const seen = new Set();
            const list = [];

            this.columns.forEach((col) => {
                const rawKey = String(col.key || "").trim();
                const label = String(col.label || "").trim();
                const key = rawKey || toSnakeKey(label);
                if (!key || seen.has(key)) return;
                seen.add(key);
                list.push({
                    key,
                    label: label || key,
                    type: col.type || "string",
                });
            });

            return list;
        },

        get importTargetColumns() {
            return this.isEditMode ? this.savedColumns : this.activeColumns;
        },

        get importTemplateHeaders() {
            const seenNorm = new Set();
            const headers = [];

            this.importTargetColumns.forEach((col) => {
                const label = String(col.label || col.key || "").trim();
                const norm = toSnakeKey(label);
                if (!label || seenNorm.has(norm)) return;
                seenNorm.add(norm);
                headers.push(label);
            });

            return headers;
        },

        get tableColumns() {
            const nonNo = this.savedColumns.filter((c) => c.key !== "no");
            return nonNo.length > 0 ? nonNo : this.savedColumns;
        },

        get visibleTableColumns() {
            return this.tableColumns.slice(0, 4);
        },

        get hiddenTableColumnsCount() {
            return Math.max(
                0,
                this.tableColumns.length - this.visibleTableColumns.length,
            );
        },

        get importPreviewSourceColumns() {
            const nonNo = this.importTargetColumns.filter(
                (c) => c.key !== "no",
            );
            return nonNo.length > 0 ? nonNo : this.importTargetColumns;
        },

        get importPreviewColumns() {
            return this.importPreviewSourceColumns.slice(0, 4);
        },

        get hiddenImportColumnsCount() {
            return Math.max(
                0,
                this.importPreviewSourceColumns.length -
                    this.importPreviewColumns.length,
            );
        },

        get importPreviewRows() {
            if (
                !this.hasLoadedImportFile ||
                this.importSampleRows.length === 0 ||
                !this.hasMappedColumn
            ) {
                return [];
            }

            const cols = this.importTargetColumns;
            const startOrder =
                this.isEditMode && this.importMode === "append"
                    ? this.nextSortOrder
                    : 1;

            return this.importSampleRows.map((rawRow, idx) => {
                const data = {};

                cols.forEach((col) => {
                    const colIdxStr = this.importMap[col.key] ?? "";
                    data[col.key] =
                        colIdxStr !== ""
                            ? String(rawRow[Number(colIdxStr)] ?? "").trim()
                            : "";
                });

                return {
                    sort_order: startOrder + idx,
                    data,
                };
            });
        },

        get importSubmitLabel() {
            const count = this.importTotalRows;
            if (!this.isEditMode) {
                return count === 0 ? "Gunakan Data" : `Gunakan ${count} Data`;
            }
            if (count === 0) return "Import Data";
            if (this.importMode === "replace")
                return `Ganti dengan ${count} Data`;
            return `Import ${count} Data`;
        },

        currentSettingsSnapshot() {
            return buildSnapshot({
                name: this.name,
                slug: this.slug,
                category: this.category,
                primaryDisplayKey: this.primaryDisplayKey,
                sectionTitle: this.sectionTitle,
                description: this.description,
                isActive: this.isActive,
                columns: this.columns,
            });
        },

        get primaryKeyOptions() {
            const seen = new Set();
            const list = [];

            this.columns.forEach((col) => {
                const key = String(col.key || "").trim();
                if (!key || seen.has(key)) return;
                seen.add(key);
                list.push({
                    key,
                    label: col.label ? `${col.label} (${key})` : key,
                });
            });

            const current = String(this.primaryDisplayKey || "").trim();
            if (current && !seen.has(current)) {
                list.unshift({ key: current, label: current });
            }

            return list;
        },

        syncPrimaryKeySelect(el) {
            const target = String(this.primaryDisplayKey || "");
            const count = this.primaryKeyOptions.length;
            this.$nextTick(() => {
                if (count >= 0 && el && el.value !== target) {
                    el.value = target;
                }
            });
        },

        syncSelectValue(el, value) {
            const target = String(value ?? "");
            const count = this.importHeaders.length;
            this.$nextTick(() => {
                if (count >= 0 && el && el.value !== target) {
                    el.value = target;
                }
            });
        },

        syncBodyScroll() {
            document.body.style.overflow =
                this.rowModalOpen || this.importModalOpen || this.viewModalOpen
                    ? "hidden"
                    : "";
        },

        trapModalFocus(event, containerEl) {
            if (!containerEl) return;
            const focusables = Array.from(
                containerEl.querySelectorAll(FOCUSABLE_SELECTOR),
            ).filter((el) => el.getClientRects().length > 0);
            if (focusables.length === 0) return;

            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            const active = document.activeElement;

            if (event.shiftKey) {
                if (active === first || !containerEl.contains(active)) {
                    event.preventDefault();
                    last.focus();
                }
                return;
            }

            if (active === last || !containerEl.contains(active)) {
                event.preventDefault();
                first.focus();
            }
        },

        handleEscapeKey() {
            if (this.importModalOpen) {
                if (!this.importBusy) {
                    this.closeImportModal(false, true);
                }
                return;
            }
            if (this.viewModalOpen) {
                this.closeViewRowModal();
                return;
            }
            if (this.rowModalOpen && !this.isSavingRow) {
                this.closeRowModal();
            }
        },

        get filteredRows() {
            const q = (this.rowSearch || "").trim().toLowerCase();
            if (!q) return this.rows;

            return this.rows.filter((row) =>
                Object.values(row.data || {}).some((v) =>
                    String(v || "")
                        .toLowerCase()
                        .includes(q),
                ),
            );
        },

        async switchTab(tab, shouldFocus = false) {
            this.activeTab = tab;
            this.pendingDeleteRowId = null;

            if (shouldFocus) {
                await this.$nextTick();
                const el =
                    tab === "rows"
                        ? this.$refs.tabRows
                        : this.$refs.tabSettings;
                el?.focus();
            }
        },

        notify(type, title, body = "") {
            if (typeof window.filamentNotify === "function") {
                window.filamentNotify(type, title, body, this.$wire);
            }
        },

        handleColumnLabelInput(col) {
            col._labelError = "";
            if (!col._keyTouched) {
                col.key = toSnakeKey(col.label);
                col._keyError = "";
            }
        },

        handleColumnKeyInput(col) {
            col._keyTouched = true;
            col._keyError = "";
        },

        addColumn() {
            const next = withUid({ key: "", label: "", type: "string" }, false);
            this.columns.push(next);
            this.$nextTick(() => {
                document.getElementById(`dt-col-label-${next._uid}`)?.focus();
            });
        },

        removeColumn(idx) {
            if (this.columns.length <= 1) return;
            this.columns.splice(idx, 1);
        },

        moveColumn(idx, delta) {
            const target = idx + delta;
            if (target < 0 || target >= this.columns.length) return;
            const item = this.columns.splice(idx, 1)[0];
            this.columns.splice(target, 0, item);
        },

        validateDataset() {
            this.nameError = "";
            let firstInvalidId = null;
            let shouldShowKeys = false;

            if (!this.name.trim()) {
                this.nameError = "Nama data wajib diisi.";
                firstInvalidId = "dt-name";
            }

            const usedKeys = new Set();

            this.columns.forEach((col) => {
                col._labelError = "";
                col._keyError = "";

                const label = String(col.label || "").trim();
                if (!label) {
                    col._labelError = "Nama kolom wajib diisi.";
                    if (!firstInvalidId) {
                        firstInvalidId = `dt-col-label-${col._uid}`;
                    }
                    return;
                }

                if (!String(col.key || "").trim()) {
                    col.key = toSnakeKey(label);
                }

                const key = String(col.key || "").trim();
                if (!key) {
                    col._keyError =
                        "Kode kolom belum valid. Gunakan huruf atau angka.";
                    shouldShowKeys = true;
                    if (!firstInvalidId) {
                        firstInvalidId = `dt-col-key-${col._uid}`;
                    }
                } else if (usedKeys.has(key)) {
                    col._keyError = `Kode kolom "${key}" sudah dipakai. Ubah nama atau kodenya.`;
                    shouldShowKeys = true;
                    if (!firstInvalidId) {
                        firstInvalidId = `dt-col-key-${col._uid}`;
                    }
                } else {
                    usedKeys.add(key);
                }
            });

            if (shouldShowKeys) {
                this.showColumnKeys = true;
            }

            if (firstInvalidId) {
                this.activeTab = "settings";
                this.$nextTick(() => {
                    const el = document.getElementById(firstInvalidId);
                    if (el) {
                        el.scrollIntoView({
                            behavior: "smooth",
                            block: "center",
                        });
                        el.focus({ preventScroll: true });
                    }
                });
                return false;
            }

            return true;
        },

        async submitDataset() {
            if (this.isSavingDataset) return;
            if (!this.validateDataset()) return;

            this.isSavingDataset = true;
            try {
                const cleanColumns = this.columns.map((c) => ({
                    key: String(c.key || "").trim(),
                    label: String(c.label || "").trim(),
                    type: c.type || "string",
                }));

                const payload = {
                    name: this.name.trim(),
                    slug: this.slug.trim() || null,
                    category: this.category,
                    primary_display_key:
                        String(this.primaryDisplayKey || "").trim() || null,
                    section_title: this.sectionTitle.trim() || null,
                    description: this.description.trim() || null,
                    is_active: Boolean(this.isActive),
                    columns: cleanColumns,
                };

                if (
                    !this.isEditMode &&
                    this.hasStagedImport &&
                    this.importTotalRows > 0
                ) {
                    payload.import_config = {
                        sheet_name: this.importSelectedSheet || null,
                        mapping: {
                            columns: { ...this.importMap },
                        },
                    };
                }

                const result = await this.$wire.saveDataset(payload);

                if (result && result.ok === true && this.isEditMode) {
                    this.slug = result.slug || this.slug;

                    if (Array.isArray(result.columns)) {
                        this.savedColumns = result.columns;
                        this.columns = result.columns.map((col) =>
                            withUid(col, true),
                        );
                    } else {
                        this.savedColumns = cleanColumns.filter((c) => c.key);
                        this.columns.forEach((c) => {
                            c._keyTouched = true;
                        });
                    }

                    this.savedSnapshot = this.currentSettingsSnapshot();
                }
            } catch (err) {
                this.notify(
                    "danger",
                    "Gagal menghubungi server",
                    err.message || "Terjadi kesalahan saat menyimpan data.",
                );
            } finally {
                this.isSavingDataset = false;
            }
        },

        openViewRowModal(row, triggerEl = null) {
            this.pendingDeleteRowId = null;
            this.lastViewTrigger = triggerEl || document.activeElement;
            this.viewingRow = row;
            this.viewModalOpen = true;
            this.syncBodyScroll();
            this.$nextTick(() => {
                this.$refs.viewCloseBtn?.focus();
            });
        },

        closeViewRowModal() {
            this.viewModalOpen = false;
            this.viewingRow = null;
            this.syncBodyScroll();
            const trigger = this.lastViewTrigger;
            this.lastViewTrigger = null;
            this.$nextTick(() => {
                trigger?.focus?.();
            });
        },

        editFromViewModal() {
            if (!this.viewingRow) return;
            const row = this.viewingRow;
            const trigger = this.lastViewTrigger;
            this.viewModalOpen = false;
            this.viewingRow = null;
            this.lastViewTrigger = null;
            this.openEditRowModal(row, trigger);
        },

        openNewRowModal(triggerEl = null) {
            const emptyData = {};
            this.savedColumns.forEach((col) => {
                emptyData[col.key] = "";
            });

            this.pendingDeleteRowId = null;
            this.rowFormError = "";
            this.lastModalTrigger = triggerEl || document.activeElement;
            this.rowForm = {
                id: null,
                sort_order: this.nextSortOrder,
                data: emptyData,
            };
            this.rowModalOpen = true;
            this.syncBodyScroll();
            this.$nextTick(() => {
                if (this.savedColumns.length > 0) {
                    document
                        .getElementById(`dt-rf-col-${this.savedColumns[0].key}`)
                        ?.focus();
                } else {
                    this.$refs.rowCloseBtn?.focus();
                }
            });
        },

        openEditRowModal(row, triggerEl = null) {
            const mappedData = { ...(row.data || {}) };
            this.savedColumns.forEach((col) => {
                mappedData[col.key] = row.data?.[col.key] ?? "";
            });

            this.pendingDeleteRowId = null;
            this.rowFormError = "";
            this.lastModalTrigger = triggerEl || document.activeElement;
            this.rowForm = {
                id: row.id,
                sort_order: Number(row.sort_order || 0),
                data: mappedData,
            };
            this.rowModalOpen = true;
            this.syncBodyScroll();
            this.$nextTick(() => {
                if (this.savedColumns.length > 0) {
                    document
                        .getElementById(`dt-rf-col-${this.savedColumns[0].key}`)
                        ?.focus();
                } else {
                    this.$refs.rowCloseBtn?.focus();
                }
            });
        },

        closeRowModal() {
            this.rowModalOpen = false;
            this.rowFormError = "";
            this.syncBodyScroll();
            const trigger = this.lastModalTrigger;
            this.lastModalTrigger = null;
            this.$nextTick(() => {
                trigger?.focus?.();
            });
        },

        async submitRow() {
            if (this.isSavingRow) return;

            this.rowFormError = "";
            if (this.savedColumns.length === 0) {
                this.rowFormError =
                    "Simpan minimal satu kolom di tab Pengaturan terlebih dahulu.";
                return;
            }

            const hasAnyValue = this.savedColumns.some(
                (col) =>
                    String(this.rowForm.data?.[col.key] ?? "").trim() !== "",
            );
            if (!hasAnyValue) {
                this.rowFormError = "Isi minimal satu kolom data.";
                document
                    .getElementById(`dt-rf-col-${this.savedColumns[0].key}`)
                    ?.focus();
                return;
            }

            const primaryKey = String(this.primaryDisplayKey || "").trim();
            const labelParts = [];
            if (
                primaryKey &&
                String(this.rowForm.data?.[primaryKey] ?? "").trim()
            ) {
                labelParts.push(String(this.rowForm.data[primaryKey]).trim());
            }
            this.savedColumns.forEach((col) => {
                if (col.key === "no" || col.key === primaryKey) return;
                const val = String(this.rowForm.data?.[col.key] ?? "").trim();
                if (val && labelParts.length < 3) {
                    labelParts.push(val);
                }
            });
            const autoLabel =
                labelParts.length > 0 ? labelParts.join(" | ") : "Data";

            this.isSavingRow = true;
            try {
                const sortOrder = this.rowForm.id
                    ? Number(this.rowForm.sort_order || 0)
                    : this.nextSortOrder;
                const result = await this.$wire.saveRow({
                    id: this.rowForm.id,
                    row_label: autoLabel,
                    lookup_key: "",
                    sort_order: sortOrder,
                    is_active: true,
                    data: this.rowForm.data,
                });

                if (
                    result &&
                    result.ok === true &&
                    Array.isArray(result.rows)
                ) {
                    this.rows = result.rows;
                    this.closeRowModal();
                }
            } catch (err) {
                this.notify(
                    "danger",
                    "Gagal menyimpan data",
                    err.message || "Terjadi kesalahan saat menghubungi server.",
                );
            } finally {
                this.isSavingRow = false;
            }
        },

        async confirmDeleteRow(rowId) {
            if (this.isDeletingRow) return;

            this.isDeletingRow = true;
            try {
                const result = await this.$wire.deleteRow(Number(rowId));
                if (
                    result &&
                    result.ok === true &&
                    Array.isArray(result.rows)
                ) {
                    this.rows = result.rows;
                }
            } catch (err) {
                this.notify(
                    "danger",
                    "Gagal menghapus data",
                    err.message || "Terjadi kesalahan saat menghubungi server.",
                );
            } finally {
                this.isDeletingRow = false;
                this.pendingDeleteRowId = null;
            }
        },

        openImportModal(triggerEl = null) {
            this.pendingDeleteRowId = null;
            this.importError = "";
            this.importNotice = "";
            this.replacedFileInModal = false;

            if (!this.isEditMode && this.hasStagedImport) {
                stagedBackup = {
                    fileName: this.importFileName,
                    sheetNames: [...this.importSheetNames],
                    selectedSheet: this.importSelectedSheet,
                    headers: [...this.importHeaders],
                    totalRows: this.importTotalRows,
                    sampleRows: this.importSampleRows.map((row) => [...row]),
                    map: { ...this.importMap },
                };
            } else {
                stagedBackup = null;
                this.resetImportState(false, false);
            }

            this.lastImportTrigger = triggerEl || document.activeElement;
            this.importModalOpen = true;
            this.syncBodyScroll();
            this.$nextTick(() => {
                if (this.hasImportFile) {
                    this.$refs.importCloseBtn?.focus();
                } else {
                    this.$refs.importFileInput?.focus();
                }
            });
        },

        closeImportModal(keepState = false, notifyServer = true) {
            this.importModalOpen = false;
            this.importDragOver = false;
            this.importError = "";
            this.importNotice = "";

            if (!this.isEditMode && keepState) {
                this.hasStagedImport = true;
            } else if (
                !this.isEditMode &&
                stagedBackup &&
                !this.replacedFileInModal
            ) {
                this.importFileName = stagedBackup.fileName;
                this.importSheetNames = stagedBackup.sheetNames;
                this.importSelectedSheet = stagedBackup.selectedSheet;
                this.importHeaders = stagedBackup.headers;
                this.importTotalRows = stagedBackup.totalRows;
                this.importSampleRows = stagedBackup.sampleRows;
                this.importMap = { ...stagedBackup.map };
                this.hasStagedImport = true;
            } else {
                this.hasStagedImport = false;
                this.resetImportState(false, notifyServer);
            }

            this.replacedFileInModal = false;
            stagedBackup = null;

            this.syncBodyScroll();
            const trigger = this.lastImportTrigger;
            this.lastImportTrigger = null;
            this.$nextTick(() => {
                trigger?.focus?.();
            });
        },

        clearStagedImport() {
            if (this.isEditMode) return;
            this.hasStagedImport = false;
            this.replacedFileInModal = false;
            stagedBackup = null;
            this.resetImportState(false, true);
        },

        resetImportState(focusFileInput = false, notifyServer = true) {
            if (this.isUploadingFile) {
                this.cancelImportUpload();
            } else if (notifyServer && this.$wire?.cancelImport) {
                this.$wire.cancelImport().catch(() => {});
            }

            this.importDragOver = false;
            this.isUploadingFile = false;
            this.importUploadProgress = 0;
            this.importError = "";
            this.importNotice = "";
            this.importFileName = "";
            this.importSheetNames = [];
            this.importSelectedSheet = "";
            this.importHeaders = [];
            this.importTotalRows = 0;
            this.importSampleRows = [];
            this.importMode = "append";
            this.importUseQueue = false;
            this.importMap = {};

            if (this.$refs.importFileInput) {
                this.$refs.importFileInput.value = "";
            }

            if (focusFileInput) {
                this.$nextTick(() => {
                    this.$refs.importFileInput?.focus();
                });
            }
        },

        cancelImportUpload() {
            if (this.$wire?.cancelUpload) {
                this.$wire.cancelUpload("importFile");
            }
            this.isUploadingFile = false;
            this.importUploadProgress = 0;
            if (this.$refs.importFileInput) {
                this.$refs.importFileInput.value = "";
            }
        },

        handleImportDrop(event) {
            const file = event.dataTransfer?.files?.[0];
            if (file) {
                this.processImportFile(file);
            }
        },

        handleImportFile(event) {
            const file = event.target?.files?.[0];
            if (event.target) {
                event.target.value = "";
            }
            if (file) {
                this.processImportFile(file);
            }
        },

        processImportFile(file) {
            this.importError = "";
            this.importNotice = "";

            if (file.size > MAX_IMPORT_BYTES) {
                this.importError = "Ukuran file terlalu besar. Maksimal 5 MB.";
                return;
            }

            const ext = String(file.name || "")
                .split(".")
                .pop()
                .toLowerCase();
            if (ext === "xls") {
                this.importError =
                    "Format .xls lama tidak didukung. Buka file di Excel lalu simpan sebagai .xlsx atau .csv.";
                return;
            }
            if (!["xlsx", "csv"].includes(ext)) {
                this.importError =
                    "Format file tidak didukung. Gunakan file .xlsx atau .csv.";
                return;
            }

            this.isUploadingFile = true;
            this.importUploadProgress = 0;

            this.$wire.upload(
                "importFile",
                file,
                () => {
                    this.isUploadingFile = false;
                    this.importUploadProgress = 100;
                    this.replacedFileInModal = true;
                    this.requestParseImport(null);
                },
                () => {
                    this.isUploadingFile = false;
                    this.importUploadProgress = 0;
                    this.importError =
                        "Gagal mengunggah file ke server. Periksa koneksi lalu coba lagi.";
                },
                (event) => {
                    const progress = Number(event?.detail?.progress ?? 0);
                    this.importUploadProgress = Math.max(
                        0,
                        Math.min(100, Math.round(progress)),
                    );
                },
                () => {
                    this.isUploadingFile = false;
                    this.importUploadProgress = 0;
                },
            );
        },

        async requestParseImport(sheetName = null) {
            this.importError = "";
            this.importNotice = "";
            this.isParsingFile = true;

            try {
                const result = await this.$wire.parseImportFile(sheetName);

                if (result && result.ok === true) {
                    this.importFileName =
                        result.file_name || this.importFileName;
                    this.importSheetNames = Array.isArray(result.sheet_names)
                        ? result.sheet_names
                        : [];
                    this.importSelectedSheet = result.selected_sheet || "";
                    this.importHeaders = Array.isArray(result.headers)
                        ? result.headers
                        : [];
                    this.importTotalRows = Number(result.total_rows || 0);
                    this.importSampleRows = Array.isArray(result.sample_rows)
                        ? result.sample_rows
                        : [];
                    this.autoMapImportColumns(this.importHeaders);
                    return;
                }

                this.importHeaders = [];
                this.importTotalRows = 0;
                this.importSampleRows = [];
                this.importMap = {};

                if (
                    result &&
                    Array.isArray(result.sheet_names) &&
                    result.sheet_names.length > 1
                ) {
                    this.importFileName =
                        result.file_name || this.importFileName;
                    this.importSheetNames = result.sheet_names;
                    this.importSelectedSheet =
                        result.selected_sheet || result.sheet_names[0] || "";
                } else {
                    this.importFileName = "";
                    this.importSheetNames = [];
                    this.importSelectedSheet = "";
                }

                this.importError =
                    result?.message ||
                    "File gagal dibaca. Pastikan format file valid.";
            } catch (err) {
                this.importError =
                    err.message ||
                    "Terjadi kesalahan saat membaca file di server.";
            } finally {
                this.isParsingFile = false;
            }
        },

        switchImportSheet(sheetName) {
            this.requestParseImport(sheetName);
        },

        autoMapImportColumns(headers) {
            const normHeaders = headers.map((h) => toSnakeKey(h));
            const findIndexByAliases = (aliases) => {
                for (const alias of aliases) {
                    const idx = normHeaders.indexOf(alias);
                    if (idx >= 0) return String(idx);
                }
                return "";
            };

            const columnMap = {};
            this.importTargetColumns.forEach((col) => {
                const candidates = [
                    toSnakeKey(col.key),
                    toSnakeKey(col.label),
                ].filter(Boolean);
                columnMap[col.key] = findIndexByAliases(candidates);
            });

            this.importMap = columnMap;
        },

        applyHeadersAsColumns() {
            if (this.isEditMode || this.importHeaders.length === 0) return;

            const usedKeys = new Set();
            const generated = this.importHeaders.map((header, idx) => {
                const label = String(header || "").trim() || `Kolom ${idx + 1}`;
                const baseKey = toSnakeKey(label) || `kolom_${idx + 1}`;
                let key = baseKey;
                let suffix = 2;

                while (usedKeys.has(key)) {
                    key = `${baseKey}_${suffix}`;
                    suffix++;
                }

                usedKeys.add(key);
                return withUid({ key, label, type: "string" }, true);
            });

            this.columns = generated;
            if (
                this.primaryDisplayKey &&
                !usedKeys.has(this.primaryDisplayKey)
            ) {
                this.primaryDisplayKey = "";
            }

            this.autoMapImportColumns(this.importHeaders);
            this.importError = "";
            this.importNotice = `${generated.length} kolom diisi otomatis dari header file.`;
        },

        async downloadSampleFile() {
            if (this.isDownloadingSample) return;

            const headers = this.importTemplateHeaders;
            if (headers.length === 0) {
                this.importError =
                    "Tambahkan minimal satu kolom terlebih dahulu sebelum mengunduh contoh file.";
                return;
            }

            this.isDownloadingSample = true;
            this.importError = "";
            try {
                await this.$wire.downloadSampleXlsx(
                    this.isEditMode ? [] : headers,
                    this.name.trim() || null,
                );
            } catch (err) {
                this.importError =
                    err.message || "Gagal mengunduh file contoh Excel.";
            } finally {
                this.isDownloadingSample = false;
            }
        },

        handleImportPrimaryAction() {
            if (this.isEditMode) {
                return this.submitImport();
            }
            return this.applyImportSelection();
        },

        applyImportSelection() {
            if (this.isEditMode || this.importBusy) return;

            if (!this.hasLoadedImportFile || !this.hasMappedColumn) {
                this.importError =
                    "Belum ada baris yang siap digunakan. Pilih minimal satu kolom yang berisi data.";
                return;
            }

            this.importError = "";
            this.closeImportModal(true, false);
        },

        async submitImport() {
            if (!this.isEditMode || this.importBusy) return;

            if (!this.hasLoadedImportFile || !this.hasMappedColumn) {
                this.importError =
                    "Pilih minimal satu kolom yang dicocokkan sebelum mengimpor data.";
                return;
            }

            this.importError = "";
            this.isImportingRows = true;
            try {
                const result = await this.$wire.commitImport({
                    mode: this.importMode,
                    sheet_name: this.importSelectedSheet || null,
                    use_queue: Boolean(this.importUseQueue),
                    mapping: {
                        columns: { ...this.importMap },
                    },
                });

                if (result && result.ok === true) {
                    if (result.queued === true) {
                        this.closeImportModal(false, false);
                        return;
                    }

                    if (Array.isArray(result.rows)) {
                        this.rows = result.rows;
                    }
                    this.closeImportModal(false, false);
                } else if (result && result.ok === false && result.message) {
                    this.importError = result.message;
                }
            } catch (err) {
                this.importError =
                    err.message || "Gagal menyimpan data impor ke server.";
                this.notify("danger", "Gagal mengimpor data", this.importError);
            } finally {
                this.isImportingRows = false;
            }
        },
    };
}

const registerDataTemplateStudio = () => {
    if (window.Alpine && typeof window.Alpine.data === "function") {
        window.Alpine.data("dataTemplateStudio", dataTemplateStudio);
    }
};

if (typeof window !== "undefined") {
    window.dataTemplateStudio = dataTemplateStudio;

    if (window.Alpine && typeof window.Alpine.data === "function") {
        registerDataTemplateStudio();
    } else {
        document.addEventListener("alpine:init", registerDataTemplateStudio, {
            once: true,
        });
    }
}
