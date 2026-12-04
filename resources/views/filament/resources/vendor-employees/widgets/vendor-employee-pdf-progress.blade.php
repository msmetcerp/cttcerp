@php
    $export = $this->getLatestExport();
    $progress = $this->getProgress();
    $downloadUrl = $this->getDownloadUrl();
    $scopeLabel = $export?->vendor?->name ?? 'All Vendors';
    $isProcessing = $export && in_array($export->status, ['pending', 'processing']);
@endphp

<div wire:poll.3s="refreshExportStatus" style="width: 100%;">
    <p style="font-size: 0.875rem; color: #6b7280; margin-bottom: 1rem; line-height: 1.5;">
        Optionally choose a vendor below to generate a PDF for only that vendor's employees. Leave it as "All vendors" to generate a single PDF containing employees from all vendors.
    </p>

    {{-- Vendor Select Dropdown --}}
    <div style="margin-bottom: 1.25rem;">
        <label for="export_vendor_id" style="display: block; font-size: 0.875rem; font-weight: 500; color: #111827; margin-bottom: 0.375rem;">
            Vendor (optional)
        </label>
        <select
            id="export_vendor_id"
            wire:model="selectedVendorId"
            @disabled($isProcessing)
            style="width: 100%; border-radius: 0.5rem; border: 1px solid #d1d5db; padding: 0.55rem 0.75rem; font-size: 0.875rem; color: #111827; background-color: #ffffff; outline: none;"
        >
            <option value="">All vendors</option>
            @foreach ($this->vendors as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </select>
        <p style="font-size: 0.75rem; color: #6b7280; margin-top: 0.375rem;">
            When selected, only this vendor's employees are included in the PDF.
        </p>
    </div>

    {{-- Progress Bar Section (Green) --}}
    @if ($isProcessing)
        <div style="border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1rem; background-color: #f9fafb; margin-bottom: 1.25rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                <span style="font-size: 0.875rem; font-weight: 600; color: #111827;">
                    Generating Employee PDF ({{ $scopeLabel }})...
                </span>
                <span style="font-size: 0.875rem; font-weight: 700; color: #16a34a;">
                    {{ $progress }}%
                </span>
            </div>

            <div style="width: 100%; height: 12px; background-color: #e5e7eb; border-radius: 9999px; overflow: hidden;">
                <div style="width: {{ $progress }}%; height: 12px; background-color: #16a34a; border-radius: 9999px; transition: width 0.4s ease;"></div>
            </div>

            <div style="display: flex; justify-content: space-between; font-size: 0.75rem; color: #4b5563; margin-top: 0.5rem;">
                <span>{{ $export->processed_employees }} / {{ $export->total_employees }} employees processed</span>
                <span>{{ $progress >= 99 ? 'Preparing final PDF...' : 'Processing...' }}</span>
            </div>
        </div>
    @endif

    {{-- Completed Card with Download PDF Button --}}
    @if ($export && $export->status === 'completed' && $downloadUrl)
        <div style="border: 1px solid #86efac; border-radius: 0.75rem; padding: 1rem; background-color: #f0fdf4; margin-bottom: 1.25rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                <div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #15803d;">
                        PDF Generated Successfully ({{ $scopeLabel }})!
                    </div>
                    <div style="font-size: 0.8rem; color: #374151; margin-top: 0.25rem;">
                        {{ $export->total_employees }} employees included in the PDF.
                    </div>
                </div>

                <a
                    href="{{ $downloadUrl }}"
                    style="display: inline-flex; align-items: center; gap: 0.45rem; background-color: #16a34a; color: #ffffff; font-size: 0.875rem; font-weight: 600; padding: 0.5rem 1rem; border-radius: 0.5rem; text-decoration: none;"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    <span>Download PDF</span>
                </a>
            </div>
        </div>
    @elseif ($export && $export->status === 'completed' && ! $downloadUrl)
        <div style="border: 1px solid #fcd34d; border-radius: 0.75rem; padding: 1rem; background-color: #fffbeb; margin-bottom: 1.25rem;">
            <div style="font-size: 0.9rem; font-weight: 600; color: #b45309;">
                PDF File Not Accessible on Server ({{ $scopeLabel }})
            </div>
            <div style="font-size: 0.8rem; color: #92400e; margin-top: 0.25rem;">
                The export finished, but the generated PDF could not be read from storage ({{ $export->file_path ?: 'missing path' }}). Ensure the web server and queue worker share writable access to <code>storage/app/private</code>, then click <strong>Generate PDF</strong> again.
            </div>
        </div>
    @endif

    {{-- Failed Card --}}
    @if ($export && $export->status === 'failed')
        <div style="border: 1px solid #fca5a5; border-radius: 0.75rem; padding: 1rem; background-color: #fef2f2; margin-bottom: 1.25rem;">
            <div style="font-size: 0.9rem; font-weight: 600; color: #b91c1c;">
                PDF Generation Failed!
            </div>
            <div style="font-size: 0.8rem; color: #dc2626; margin-top: 0.25rem;">
                {{ $export->error_message ?? 'An unexpected error occurred.' }}
            </div>
        </div>
    @endif

    {{-- Action Buttons Row (Generate PDF + Cancel) --}}
    <div style="display: flex; align-items: center; gap: 0.75rem; margin-top: 0.5rem;">
        <button
            type="button"
            wire:click="triggerExport"
            @disabled($isProcessing)
            style="display: inline-flex; align-items: center; gap: 0.45rem; background-color: {{ $isProcessing ? '#9ca3af' : '#f59e0b' }}; color: #ffffff; font-size: 0.875rem; font-weight: 600; padding: 0.55rem 1.1rem; border-radius: 0.5rem; border: none; cursor: {{ $isProcessing ? 'not-allowed' : 'pointer' }};"
        >
            {{ $isProcessing ? 'Generating PDF...' : 'Generate PDF' }}
        </button>

        <button
            type="button"
            x-on:click="close()"
            style="display: inline-flex; align-items: center; background-color: #ffffff; color: #374151; font-size: 0.875rem; font-weight: 600; padding: 0.55rem 1.1rem; border-radius: 0.5rem; border: 1px solid #d1d5db; cursor: pointer;"
        >
            Cancel
        </button>
    </div>
</div>