<x-filament-panels::page>
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <span class="inline-flex items-center rounded-lg bg-primary-50 px-3 py-1.5 text-sm font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
            Showing:
            <strong class="ms-1">{{ $this->getSelectedVendorLabel() }}</strong>
        </span>
    </div>

    @if ($this->vendorScopeConfirmed)
        <div class="mb-4 flex flex-wrap gap-2">
            <x-filament::button
                :color="$activeTab === 'all' ? 'primary' : 'gray'"
                wire:click="setActiveTab('all')"
            >
                All vendor employees
                <span class="ms-1 inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-white/20 px-1.5 text-xs font-semibold">
                    {{ $this->getAllCount() }}
                </span>
            </x-filament::button>

            <x-filament::button
                :color="$activeTab === 'pending' ? 'primary' : 'gray'"
                wire:click="setActiveTab('pending')"
            >
                Pending for assessment
                <span class="ms-1 inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-white/20 px-1.5 text-xs font-semibold">
                    {{ $this->getPendingCount() }}
                </span>
            </x-filament::button>

            <x-filament::button
                :color="$activeTab === 'draft' ? 'primary' : 'gray'"
                wire:click="setActiveTab('draft')"
            >
                Draft assessments
                <span class="ms-1 inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-white/20 px-1.5 text-xs font-semibold">
                    {{ $this->getDraftCount() }}
                </span>
            </x-filament::button>

            <x-filament::button
                :color="$activeTab === 'assessed' ? 'primary' : 'gray'"
                wire:click="setActiveTab('assessed')"
            >
                Assessed
                <span class="ms-1 inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-white/20 px-1.5 text-xs font-semibold">
                    {{ $this->getAssessedCount() }}
                </span>
            </x-filament::button>
        </div>
    @endif

    {{ $this->table }}
</x-filament-panels::page>
