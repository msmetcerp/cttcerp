<x-filament-panels::page>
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

    {{ $this->table }}
</x-filament-panels::page>
