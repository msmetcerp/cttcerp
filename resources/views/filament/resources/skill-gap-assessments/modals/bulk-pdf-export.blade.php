<style>
.sga-modal-wrap {
    font-family: inherit;
    color: #1f2937;
    line-height: 1.5;
    padding: 4px 0;
}
.dark .sga-modal-wrap {
    color: #f3f4f6;
}
.sga-desc-box {
    padding: 10px 14px;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 8px;
    color: #166534;
    font-size: 12px;
    margin-bottom: 18px;
    line-height: 1.45;
}
.dark .sga-desc-box {
    background: rgba(22, 101, 52, 0.15);
    border-color: #15803d;
    color: #86efac;
}
.sga-field-group {
    margin-bottom: 16px;
}
.sga-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 5px;
    color: #374151;
}
.dark .sga-label {
    color: #e5e7eb;
}
.sga-select, .sga-input {
    width: 100%;
    box-sizing: border-box;
    padding: 8px 12px;
    font-size: 13px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background-color: #ffffff;
    color: #111827;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
    display: block;
}
.dark .sga-select, .dark .sga-input {
    border-color: #4b5563;
    background-color: #1f2937;
    color: #f9fafb;
}
.sga-select:focus, .sga-input:focus {
    border-color: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
}
.sga-help-text {
    font-size: 11px;
    color: #6b7280;
    margin-top: 4px;
    line-height: 1.4;
}
.dark .sga-help-text {
    color: #9ca3af;
}
.sga-tabs {
    display: flex;
    gap: 8px;
    margin-bottom: 4px;
}
.sga-tab-btn {
    flex: 1;
    padding: 7px 12px;
    font-size: 12px;
    font-weight: 500;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #f9fafb;
    color: #4b5563;
    cursor: pointer;
    transition: all 0.15s ease;
    text-align: center;
}
.dark .sga-tab-btn {
    border-color: #4b5563;
    background: #1f2937;
    color: #d1d5db;
}
.sga-tab-btn.active {
    border-color: #059669;
    background: #ecfdf5;
    color: #065f46;
    font-weight: 600;
}
.dark .sga-tab-btn.active {
    border-color: #10b981;
    background: rgba(16, 185, 129, 0.15);
    color: #6ee7b7;
}
.sga-range-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 10px 12px;
    margin-top: 8px;
    box-sizing: border-box;
}
.dark .sga-range-grid {
    background: rgba(30, 41, 59, 0.5);
    border-color: #334155;
}
.sga-count-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    margin-top: 14px;
    margin-bottom: 18px;
}
.dark .sga-count-card {
    background: #1e293b;
    border-color: #334155;
}
.sga-count-badge {
    font-size: 13px;
    font-weight: 700;
    color: #059669;
}
.dark .sga-count-badge {
    color: #34d399;
}
.sga-btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 9px 18px;
    font-size: 13px;
    font-weight: 600;
    color: #ffffff;
    background: #059669;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    transition: background 0.15s ease;
    text-decoration: none;
}
.sga-btn-primary:hover:not(:disabled) {
    background: #047857;
}
.sga-btn-primary:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.sga-btn-secondary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 500;
    color: #374151;
    background: #f3f4f6;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.15s ease;
    text-decoration: none;
}
.dark .sga-btn-secondary {
    color: #e5e7eb;
    background: #374151;
    border-color: #4b5563;
}
.sga-btn-secondary:hover {
    background: #e5e7eb;
}
.dark .sga-btn-secondary:hover {
    background: #4b5563;
}
.sga-icon-svg {
    width: 16px !important;
    height: 16px !important;
    min-width: 16px !important;
    min-height: 16px !important;
    max-width: 16px !important;
    max-height: 16px !important;
    flex-shrink: 0 !important;
    display: inline-block !important;
    vertical-align: middle !important;
}
.sga-large-icon {
    width: 44px !important;
    height: 44px !important;
    margin: 0 auto;
    display: block;
}
.sga-progress-bar-bg {
    width: 100%;
    height: 10px;
    background: #e2e8f0;
    border-radius: 9999px;
    overflow: hidden;
    margin: 8px 0;
}
.dark .sga-progress-bar-bg {
    background: #334155;
}
.sga-progress-bar-fill {
    height: 100%;
    background: #10b981;
    border-radius: 9999px;
    transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.sga-spinner {
    width: 36px;
    height: 36px;
    border: 3px solid rgba(16, 185, 129, 0.2);
    border-top-color: #10b981;
    border-radius: 50%;
    animation: sga-spin 0.8s linear infinite;
    margin: 0 auto 12px auto;
}
@keyframes sga-spin {
    to { transform: rotate(360deg); }
}
.sga-error-box {
    padding: 10px 14px;
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-radius: 8px;
    color: #b91c1c;
    font-size: 12px;
    margin-top: 10px;
}
.dark .sga-error-box {
    background: rgba(185, 28, 28, 0.15);
    border-color: #991b1b;
    color: #fca5a5;
}
</style>

<div
    class="sga-modal-wrap"
    x-data="{
        previewUrl: '{{ route('skill-gap.bulk-pdf.preview-count') }}',
        initUrl: '{{ route('skill-gap.bulk-pdf.init') }}',
        stepUrl: '{{ route('skill-gap.bulk-pdf.step') }}',
        finalizeUrl: '{{ route('skill-gap.bulk-pdf.finalize') }}',
        cancelUrl: '{{ route('skill-gap.bulk-pdf.cancel') }}',
        csrfToken: '{{ csrf_token() }}',

        statusScope: 'submitted',
        selectedVendorId: '{{ !empty($queueVendorIds) ? $queueVendorIds[0] : '' }}',
        availableVendors: {{ \Illuminate\Support\Js::from($availableVendors ?? []) }},
        fixedRecordIds: {{ \Illuminate\Support\Js::from($fixedRecordIds ?? []) }},

        selectedJobRoleId: '',
        selectedDepartment: '',
        groupBy: 'none',
        availableJobRoles: {{ \Illuminate\Support\Js::from(\App\Models\JobRole::orderBy('name')->get(['id', 'name'])->toArray()) }},
        availableDepartments: {{ \Illuminate\Support\Js::from(\App\Models\VendorEmployee::whereNotNull('department')->where('department', '!=', '')->distinct()->orderBy('department')->pluck('department')->toArray()) }},

        rangeMode: 'all',
        rangeFrom: 1,
        rangeTo: 50,
        chunkSize: 5,

        totalAvailableCount: 0,
        loadingCount: false,
        errorMessage: '',

        isExporting: false,
        isCompleted: false,
        jobId: null,
        totalChunks: 0,
        currentChunkIndex: 0,
        processedCount: 0,
        totalToProcess: 0,
        percent: 0,
        statusText: '',
        downloadUrl: '',
        finalPageCount: 0,
        isZip: false,
        cancelled: false,

        init() {
            this.fetchPreviewCount();
        },

        get previewTotalText() {
            if (this.fixedRecordIds.length > 0) {
                return this.fixedRecordIds.length + ' selected';
            }
            return this.totalAvailableCount + ' records found';
        },

        get exportRecordCount() {
            if (this.fixedRecordIds.length > 0) {
                return this.fixedRecordIds.length;
            }
            if (this.rangeMode === 'custom') {
                const count = Math.max(0, this.rangeTo - this.rangeFrom + 1);
                return Math.min(count, this.totalAvailableCount);
            }
            return this.totalAvailableCount;
        },

        async fetchPreviewCount() {
            if (this.fixedRecordIds.length > 0) {
                this.totalAvailableCount = this.fixedRecordIds.length;
                this.rangeTo = this.totalAvailableCount;
                return;
            }

            this.loadingCount = true;
            this.errorMessage = '';

            try {
                const vendorIds = this.selectedVendorId ? [parseInt(this.selectedVendorId)] : [];
                const res = await fetch(this.previewUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        status_scope: this.statusScope,
                        vendor_ids: vendorIds,
                        job_role_id: this.selectedJobRoleId,
                        department: this.selectedDepartment,
                    }),
                });

                const data = await res.json();
                if (data.success) {
                    this.totalAvailableCount = data.count;
                    if (this.rangeTo > this.totalAvailableCount && this.totalAvailableCount > 0) {
                        this.rangeTo = this.totalAvailableCount;
                    }
                }
            } catch (e) {
                console.error('Failed to preview count', e);
            } finally {
                this.loadingCount = false;
            }
        },

        async startExport() {
            this.errorMessage = '';
            this.isExporting = true;
            this.isCompleted = false;
            this.cancelled = false;
            this.percent = 0;
            this.processedCount = 0;
            this.currentChunkIndex = 0;
            this.statusText = 'Preparing export job...';

            try {
                const vendorIds = this.selectedVendorId ? [parseInt(this.selectedVendorId)] : [];

                const initRes = await fetch(this.initUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        status_scope: this.statusScope,
                        vendor_ids: vendorIds,
                        job_role_id: this.selectedJobRoleId,
                        department: this.selectedDepartment,
                        group_by: this.groupBy,
                        record_ids: this.fixedRecordIds,
                        chunk_size: this.chunkSize,
                        range_mode: this.rangeMode,
                        range_from: this.rangeFrom,
                        range_to: this.rangeTo,
                    }),
                });

                const initData = await initRes.json();

                if (!initRes.ok || !initData.success) {
                    throw new Error(initData.message || 'Failed to initialize export.');
                }

                this.jobId = initData.jobId;
                this.totalChunks = initData.totalChunks;
                this.totalToProcess = initData.totalRecords;
                this.statusText = 'Processing batch 1 of ' + this.totalChunks + '...';

                for (let i = 0; i < this.totalChunks; i++) {
                    if (this.cancelled) {
                        return;
                    }

                    this.currentChunkIndex = i;
                    this.statusText = 'Rendering reports (batch ' + (i + 1) + ' of ' + this.totalChunks + ')...';

                    const stepRes = await fetch(this.stepUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            job_id: this.jobId,
                            chunk_index: i,
                        }),
                    });

                    const stepData = await stepRes.json();

                    if (!stepRes.ok || !stepData.success) {
                        throw new Error(stepData.message || ('Failed on batch ' + (i + 1)));
                    }

                    this.processedCount = stepData.processed;
                    this.percent = Math.min(95, stepData.percent);
                }

                this.statusText = 'Stitching all pages into final combined PDF...';
                this.percent = 98;

                const finRes = await fetch(this.finalizeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ job_id: this.jobId }),
                });

                const finData = await finRes.json();

                if (!finRes.ok || !finData.success) {
                    throw new Error(finData.message || 'Failed to finalize combined PDF.');
                }

                this.percent = 100;
                this.downloadUrl = finData.downloadUrl;
                this.finalPageCount = finData.totalPages;
                this.isZip = finData.isZip || false;
                this.isExporting = false;
                this.isCompleted = true;

                const link = document.createElement('a');
                link.href = this.downloadUrl;
                link.setAttribute('download', finData.filename || 'skill-gap-reports.pdf');
                document.body.appendChild(link);
                link.click();
                link.remove();

            } catch (err) {
                console.error('Export error:', err);
                this.errorMessage = err.message || 'An unexpected error occurred during export.';
                this.isExporting = false;
                this.isCompleted = false;
            }
        },

        async cancelExport() {
            this.cancelled = true;
            this.isExporting = false;

            if (this.jobId) {
                try {
                    await fetch(this.cancelUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ job_id: this.jobId }),
                    });
                } catch (e) {
                }
            }

            this.resetComponent();
        },

        resetComponent() {
            this.isExporting = false;
            this.isCompleted = false;
            this.isZip = false;
            this.jobId = null;
            this.percent = 0;
            this.processedCount = 0;
            this.errorMessage = '';
            this.fetchPreviewCount();
        }
    }"
>
    {{-- CONFIGURATION FORM (Shown when not exporting and not completed) --}}
    <div x-show="!isExporting && !isCompleted">
        <div class="sga-desc-box">
            Export assessments into a single merged PDF with 1 page per assessment. Long datasets are processed safely <strong>step-by-step</strong> so your server will not time out or run out of memory.
        </div>

        @if(empty($fixedRecordIds))
            {{-- Status selector --}}
            <div class="sga-field-group">
                <label class="sga-label">
                    Include Status <span style="color: #ef4444;">*</span>
                </label>
                <select
                    x-model="statusScope"
                    @change="fetchPreviewCount()"
                    class="sga-select"
                >
                    <option value="submitted">Submitted only (Official assessments)</option>
                    <option value="draft">Draft only</option>
                    <option value="all">All (Submitted &amp; Draft)</option>
                </select>
            </div>

            {{-- Vendor selector --}}
            <div class="sga-field-group">
                <label class="sga-label">
                    Vendor
                </label>
                <select
                    x-model="selectedVendorId"
                    @change="fetchPreviewCount()"
                    class="sga-select"
                >
                    <option value="">-- All Vendors --</option>
                    <template x-for="vendor in availableVendors" :key="vendor.id">
                        <option :value="vendor.id" x-text="vendor.name"></option>
                    </template>
                </select>
            </div>

            {{-- Job Role selector --}}
            <div class="sga-field-group">
                <label class="sga-label">
                    Job Role
                </label>
                <select
                    x-model="selectedJobRoleId"
                    @change="fetchPreviewCount()"
                    class="sga-select"
                >
                    <option value="">-- All Job Roles --</option>
                    <template x-for="role in availableJobRoles" :key="role.id">
                        <option :value="role.id" x-text="role.name"></option>
                    </template>
                </select>
            </div>

            {{-- Department selector --}}
            <div class="sga-field-group">
                <label class="sga-label">
                    Department
                </label>
                <select
                    x-model="selectedDepartment"
                    @change="fetchPreviewCount()"
                    class="sga-select"
                >
                    <option value="">-- All Departments --</option>
                    <template x-for="dept in availableDepartments">
                        <option :value="dept" x-text="dept"></option>
                    </template>
                </select>
            </div>

            {{-- Group By selector --}}
            <div class="sga-field-group">
                <label class="sga-label">
                    Separate PDFs / Group By
                </label>
                <select
                    x-model="groupBy"
                    class="sga-select"
                >
                    <option value="none">Merge all into a single PDF (Default)</option>
                    <option value="job_role">Job Role (Generates multiple PDFs, downloaded as ZIP)</option>
                    <option value="department">Department (Generates multiple PDFs, downloaded as ZIP)</option>
                </select>
                <div class="sga-help-text">
                    Select a grouping to generate separate PDFs instead of one combined file.
                </div>
            </div>

            {{-- Range / Scope --}}
            <div class="sga-field-group">
                <label class="sga-label">
                    Record Range
                </label>
                <div class="sga-tabs">
                    <button
                        type="button"
                        @click="rangeMode = 'all'; fetchPreviewCount()"
                        :class="rangeMode === 'all' ? 'sga-tab-btn active' : 'sga-tab-btn'"
                    >
                        All Matching Records
                    </button>
                    <button
                        type="button"
                        @click="rangeMode = 'custom'"
                        :class="rangeMode === 'custom' ? 'sga-tab-btn active' : 'sga-tab-btn'"
                    >
                        Custom Batch Range
                    </button>
                </div>

                {{-- Custom range inputs --}}
                <div x-show="rangeMode === 'custom'" class="sga-range-grid">
                    <div>
                        <label class="sga-label" style="font-size: 11px; margin-bottom: 3px;">From record #</label>
                        <input
                            type="number"
                            min="1"
                            x-model.number="rangeFrom"
                            class="sga-input"
                        >
                    </div>
                    <div>
                        <label class="sga-label" style="font-size: 11px; margin-bottom: 3px;">To record #</label>
                        <input
                            type="number"
                            min="1"
                            x-model.number="rangeTo"
                            class="sga-input"
                        >
                    </div>
                </div>
            </div>
        @else
            <div class="sga-desc-box" style="background: #eff6ff; border-color: #bfdbfe; color: #1e40af;">
                Exporting <strong>{{ count($fixedRecordIds) }}</strong> selected assessments from the table.
            </div>
        @endif

        {{-- Step size / Processing speed --}}
        <div class="sga-field-group">
            <label class="sga-label">
                Processing Speed (Step Size)
            </label>
            <select
                x-model.number="chunkSize"
                class="sga-select"
            >
                <option value="5">5 reports per step (Recommended — smooth progress &amp; fast)</option>
                <option value="1">1 report per step (One by one — minimum server load)</option>
                <option value="10">10 reports per step (Faster on fast servers)</option>
            </select>
            <div class="sga-help-text">
                Each step renders in 1–2 seconds and frees RAM, preventing any 503 gateway timeouts.
            </div>
        </div>

        {{-- Matching Count Preview Badge --}}
        <div class="sga-count-card">
            <span style="font-size: 12px; color: #4b5563;">Matching assessments:</span>
            <div style="display: flex; align-items: center; gap: 6px;">
                <span x-show="loadingCount" style="color: #059669; font-size: 14px;">●</span>
                <span x-show="!loadingCount" class="sga-count-badge" x-text="previewTotalText"></span>
            </div>
        </div>

        {{-- Error message if any --}}
        <div x-show="errorMessage" class="sga-error-box" x-text="errorMessage"></div>

        {{-- Action buttons --}}
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 10px;">
            <button
                type="button"
                @click="startExport()"
                :disabled="loadingCount || totalAvailableCount === 0"
                class="sga-btn-primary"
            >
                <svg class="sga-icon-svg" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="stroke-width: 2.5;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                <span x-text="totalAvailableCount > 0 ? 'Start Step-by-Step Export (' + exportRecordCount + ' reports)' : 'No Records to Export'"></span>
            </button>
        </div>
    </div>

    {{-- PROGRESS SCREEN (Shown during export) --}}
    <div x-show="isExporting" style="padding: 24px 0; text-align: center;">
        <div class="sga-spinner"></div>
        <h3 style="font-size: 16px; font-weight: 700; margin: 0 0 4px 0;">Generating Skill Gap Reports</h3>
        <p style="font-size: 12px; color: #6b7280; margin: 0 0 20px 0;" x-text="statusText"></p>

        {{-- Progress Bar --}}
        <div style="max-width: 440px; margin: 0 auto; text-align: left;">
            <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 600; margin-bottom: 4px;">
                <span style="color: #374151;" x-text="'Step ' + (currentChunkIndex + 1) + ' of ' + totalChunks"></span>
                <span style="color: #059669;" x-text="percent + '%'"></span>
            </div>
            <div class="sga-progress-bar-bg">
                <div class="sga-progress-bar-fill" :style="'width: ' + percent + '%'"></div>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 11px; color: #9ca3af; margin-top: 4px;">
                <span x-text="processedCount + ' of ' + totalToProcess + ' reports created'"></span>
                <span x-text="percent >= 100 ? 'Merging pages...' : 'Processing in small chunks'"></span>
            </div>
        </div>

        <div style="margin-top: 24px;">
            <button
                type="button"
                @click="cancelExport()"
                style="background: none; border: none; font-size: 12px; color: #6b7280; cursor: pointer; text-decoration: underline;"
            >
                Cancel Export
            </button>
        </div>
    </div>

    {{-- COMPLETION SCREEN --}}
    <div x-show="isCompleted" style="padding: 24px 0; text-align: center;">
        <div style="width: 48px; height: 48px; border-radius: 50%; background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px auto;">
            <svg class="sga-icon-svg" style="width: 26px !important; height: 26px !important;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
            </svg>
        </div>

        <h3 style="font-size: 16px; font-weight: 700; margin: 0 0 6px 0;">Export Completed Successfully!</h3>
        <p style="font-size: 12px; color: #6b7280; margin: 0 0 20px 0;">
            Generated <strong x-text="totalToProcess"></strong> assessment reports 
            <span x-show="!isZip">into a single combined PDF (<span x-text="finalPageCount"></span> pages).</span>
            <span x-show="isZip">and grouped them into separate PDFs inside a ZIP archive.</span>
        </p>

        <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
            <a
                :href="downloadUrl"
                target="_blank"
                class="sga-btn-primary"
            >
                <svg class="sga-icon-svg" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="stroke-width: 2.5;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                <span x-text="isZip ? 'Download ZIP Archive' : 'Download Combined PDF'"></span>
            </a>
            <button
                type="button"
                @click="resetComponent()"
                class="sga-btn-secondary"
            >
                Start Another Export
            </button>
        </div>
    </div>
</div>
