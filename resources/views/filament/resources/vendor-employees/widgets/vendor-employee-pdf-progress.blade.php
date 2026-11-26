
@php
    $export = $this->getLatestExport();
    $progress = $this->getProgress();
@endphp

<div wire:poll.3s="refreshExportStatus" class="w-full space-y-4">

    @if ($export && in_array($export->status, ['pending', 'processing']))
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">

            <div class="mb-3 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 dark:text-white">
                    Generating Vendor Employee PDF
                </h3>

                <span class="text-sm font-semibold text-primary-600">
                    {{ $progress }}%
                </span>
            </div>

            <div class="h-3 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                <div
                    class="h-3 rounded-full bg-primary-600 transition-all duration-500"
                    style="width: {{ $progress }}%"
                ></div>
            </div>

            <div class="mt-3 flex justify-between text-sm text-gray-600 dark:text-gray-300">
                <span>
                    {{ $export->processed_employees }}
                    / {{ $export->total_employees }} employees processed
                </span>

                <span>
                    {{ $progress >= 99 ? 'Preparing final PDF...' : 'Processing...' }}
                </span>
            </div>
        </div>

    @elseif ($export && $export->status === 'completed')
        <div class="rounded-xl border border-success-300 bg-success-50 p-5 dark:border-success-700 dark:bg-success-950">
            <div class="font-semibold text-success-700 dark:text-success-300">
                PDF Generated Successfully!
            </div>

            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                {{ $export->total_employees }} employees included in the PDF.
                Use the Download PDF button above to download it.
            </p>
        </div>

    @elseif ($export && $export->status === 'failed')
        <div class="rounded-xl border border-danger-300 bg-danger-50 p-5 dark:border-danger-700 dark:bg-danger-950">
            <div class="font-semibold text-danger-700 dark:text-danger-300">
                PDF Generation Failed!
            </div>

            <p class="mt-2 text-sm text-danger-600 dark:text-danger-300">
                {{ $export->error_message ?? 'An unexpected error occurred.' }}
            </p>
        </div>
    @endif

</div>
