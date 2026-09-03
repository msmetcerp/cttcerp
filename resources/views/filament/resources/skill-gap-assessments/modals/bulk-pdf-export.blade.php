<div
    x-data="skillGapStepWiseExporter({
        previewUrl: '{{ route('skill-gap.bulk-pdf.preview-count') }}',
        initUrl: '{{ route('skill-gap.bulk-pdf.init') }}',
        stepUrl: '{{ route('skill-gap.bulk-pdf.step') }}',
        finalizeUrl: '{{ route('skill-gap.bulk-pdf.finalize') }}',
        cancelUrl: '{{ route('skill-gap.bulk-pdf.cancel') }}',
        csrfToken: '{{ csrf_token() }}',
        defaultStatus: 'submitted',
        defaultVendorIds: {{ json_encode($queueVendorIds ?? []) }},
        availableVendors: {{ json_encode($availableVendors ?? []) }},
        fixedRecordIds: {{ json_encode($fixedRecordIds ?? []) }}
    })"
    x-init="initComponent()"
    class="space-y-6 text-sm"
>
    {{-- CONFIGURATION FORM (Shown when not exporting or completed) --}}
    <div x-show="!isExporting && !isCompleted" class="space-y-5">
        <p class="text-xs text-gray-500 dark:text-gray-400">
            Export assessments into a single merged PDF with 1 page per assessment. Long datasets are processed safely <strong>step-by-step</strong> so your server will not time out or run out of memory.
        </p>

        @if(empty($fixedRecordIds))
            {{-- Status selector --}}
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-200 mb-1">
                    Include Status <span class="text-red-500">*</span>
                </label>
                <select
                    x-model="statusScope"
                    @change="fetchPreviewCount()"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500"
                >
                    <option value="submitted">Submitted only (Official assessments)</option>
                    <option value="draft">Draft only</option>
                    <option value="all">All (Submitted &amp; Draft)</option>
                </select>
            </div>

            {{-- Vendor selector --}}
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-200 mb-1">
                    Vendor
                </label>
                <select
                    x-model="selectedVendorId"
                    @change="fetchPreviewCount()"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500"
                >
                    <option value="">-- All Vendors --</option>
                    <template x-for="vendor in availableVendors" :key="vendor.id">
                        <option :value="vendor.id" x-text="vendor.name"></option>
                    </template>
                </select>
            </div>

            {{-- Range / Scope --}}
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-200 mb-1">
                    Record Range
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="rangeMode = 'all'; fetchPreviewCount()"
                        :class="rangeMode === 'all' ? 'border-primary-600 bg-primary-50 text-primary-700 dark:bg-primary-950 dark:border-primary-500 dark:text-primary-300 font-semibold' : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800'"
                        class="px-3 py-2 text-xs rounded-lg border text-center transition"
                    >
                        All Matching Records
                    </button>
                    <button
                        type="button"
                        @click="rangeMode = 'custom'"
                        :class="rangeMode === 'custom' ? 'border-primary-600 bg-primary-50 text-primary-700 dark:bg-primary-950 dark:border-primary-500 dark:text-primary-300 font-semibold' : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800'"
                        class="px-3 py-2 text-xs rounded-lg border text-center transition"
                    >
                        Custom Batch Range
                    </button>
                </div>

                {{-- Custom range inputs --}}
                <div x-show="rangeMode === 'custom'" x-cloak class="mt-3 grid grid-cols-2 gap-3 bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg border border-gray-200 dark:border-gray-700">
                    <div>
                        <label class="block text-[11px] text-gray-500 dark:text-gray-400 mb-1">From record #</label>
                        <input
                            type="number"
                            min="1"
                            x-model.number="rangeFrom"
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs shadow-sm focus:ring-primary-500"
                        >
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500 dark:text-gray-400 mb-1">To record #</label>
                        <input
                            type="number"
                            min="1"
                            x-model.number="rangeTo"
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs shadow-sm focus:ring-primary-500"
                        >
                    </div>
                </div>
            </div>
        @else
            <div class="p-3 bg-primary-50 dark:bg-primary-950/40 border border-primary-200 dark:border-primary-800 rounded-lg text-primary-800 dark:text-primary-200 text-xs">
                Exporting <strong>{{ count($fixedRecordIds) }}</strong> selected assessments from the table.
            </div>
        @endif

        {{-- Step size / Processing speed --}}
        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-200 mb-1">
                Processing Speed (Step Size)
            </label>
            <select
                x-model.number="chunkSize"
                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500"
            >
                <option value="5">5 reports per step (Recommended — smooth progress &amp; fast)</option>
                <option value="1">1 report per step (One by one — minimum server load)</option>
                <option value="10">10 reports per step (Faster on fast servers)</option>
            </select>
            <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">
                Each step renders in 1–2 seconds and frees RAM, preventing any 503 gateway timeouts.
            </p>
        </div>

        {{-- Matching Count Preview Badge --}}
        <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
            <span class="text-xs text-gray-600 dark:text-gray-300">Matching assessments:</span>
            <div class="flex items-center space-x-2">
                <span x-show="loadingCount" class="animate-spin text-primary-600">●</span>
                <span x-show="!loadingCount" class="font-bold text-sm text-primary-700 dark:text-primary-400" x-text="previewTotalText"></span>
            </div>
        </div>

        {{-- Error message if any --}}
        <div x-show="errorMessage" x-cloak class="p-3 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 rounded-lg text-xs" x-text="errorMessage"></div>

        {{-- Start button --}}
        <div class="pt-2 flex justify-end gap-3">
            <button
                type="button"
                @click="startExport()"
                :disabled="loadingCount || totalAvailableCount === 0"
                class="inline-flex items-center justify-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-semibold rounded-lg shadow-sm transition focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
            >
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                <span x-text="totalAvailableCount > 0 ? 'Start Step-by-Step Export (' + exportRecordCount + ' reports)' : 'No Records to Export'"></span>
            </button>
        </div>
    </div>

    {{-- PROGRESS SCREEN (Shown during export) --}}
    <div x-show="isExporting" x-cloak class="py-6 space-y-6">
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-primary-100 dark:bg-primary-900 text-primary-600 dark:text-primary-300">
                <svg class="w-6 h-6 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
            </div>
            <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">Generating Skill Gap Reports</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400" x-text="statusText"></p>
        </div>

        {{-- Progress Bar --}}
        <div class="space-y-2">
            <div class="flex justify-between text-xs font-semibold">
                <span class="text-gray-700 dark:text-gray-300" x-text="'Step ' + (currentChunkIndex + 1) + ' of ' + totalChunks"></span>
                <span class="text-emerald-600 dark:text-emerald-400" x-text="percent + '%'"></span>
            </div>
            <div class="w-full h-3.5 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden p-0.5">
                <div
                    class="h-full bg-emerald-500 rounded-full transition-all duration-300 ease-out"
                    :style="'width: ' + percent + '%'"
                ></div>
            </div>
            <div class="flex justify-between text-[11px] text-gray-400">
                <span x-text="processedCount + ' of ' + totalToProcess + ' reports created'"></span>
                <span x-text="percent >= 100 ? 'Merging pages...' : 'Processing in small chunks'"></span>
            </div>
        </div>

        {{-- Cancel button --}}
        <div class="pt-4 flex justify-center">
            <button
                type="button"
                @click="cancelExport()"
                class="px-3 py-1.5 text-xs text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 hover:underline"
            >
                Cancel Export
            </button>
        </div>
    </div>

    {{-- COMPLETION SCREEN --}}
    <div x-show="isCompleted" x-cloak class="py-6 space-y-6 text-center">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-emerald-100 dark:bg-emerald-900 text-emerald-600 dark:text-emerald-300">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
        </div>

        <div class="space-y-1">
            <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">Export Completed Successfully!</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Generated <strong x-text="totalToProcess"></strong> assessment reports into a single combined PDF document (<span x-text="finalPageCount"></span> pages).
            </p>
        </div>

        <div class="pt-2 flex flex-col sm:flex-row justify-center gap-3">
            <a
                :href="downloadUrl"
                target="_blank"
                class="inline-flex items-center justify-center px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition"
            >
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                Download Combined PDF
            </a>
            <button
                type="button"
                @click="resetComponent()"
                class="inline-flex items-center justify-center px-4 py-2.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-lg transition"
            >
                Start Another Export
            </button>
        </div>
    </div>
</div>

<script>
function skillGapStepWiseExporter(config) {
    return {
        previewUrl: config.previewUrl,
        initUrl: config.initUrl,
        stepUrl: config.stepUrl,
        finalizeUrl: config.finalizeUrl,
        cancelUrl: config.cancelUrl,
        csrfToken: config.csrfToken,

        statusScope: config.defaultStatus || 'submitted',
        selectedVendorId: (config.defaultVendorIds && config.defaultVendorIds.length > 0) ? String(config.defaultVendorIds[0]) : '',
        availableVendors: config.availableVendors || [],
        fixedRecordIds: config.fixedRecordIds || [],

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
        cancelled: false,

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

        initComponent() {
            this.fetchPreviewCount();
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
                this.statusText = `Processing batch 1 of ${this.totalChunks}...`;

                // Process chunks one by one
                for (let i = 0; i < this.totalChunks; i++) {
                    if (this.cancelled) {
                        return;
                    }

                    this.currentChunkIndex = i;
                    this.statusText = `Rendering reports (batch ${i + 1} of ${this.totalChunks})...`;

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
                        throw new Error(stepData.message || `Failed on batch ${i + 1}.`);
                    }

                    this.processedCount = stepData.processed;
                    this.percent = Math.min(95, stepData.percent);
                }

                // Finalize: stitch PDFs together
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
                this.isExporting = false;
                this.isCompleted = true;

                // Auto-trigger browser download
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
                    // Ignore cancel errors
                }
            }

            this.resetComponent();
        },

        resetComponent() {
            this.isExporting = false;
            this.isCompleted = false;
            this.jobId = null;
            this.percent = 0;
            this.processedCount = 0;
            this.errorMessage = '';
            this.fetchPreviewCount();
        }
    };
}
</script>
