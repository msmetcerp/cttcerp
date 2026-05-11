<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            Analytics & Insights
        </x-slot>
        <x-slot name="description">
            Access comprehensive data visualizations and performance metrics across the organization.
        </x-slot>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($this->getReportTypes() as $report)
                <x-filament::card>
                    <div class="space-y-4">
                        <div class="flex items-start justify-between">
                            @php
                                $heroicon = match($report['icon']) {
                                    'chart-bar' => 'heroicon-o-chart-bar',
                                    'users' => 'heroicon-o-users',
                                    'calendar' => 'heroicon-o-calendar',
                                    'document-text' => 'heroicon-o-document-text',
                                    default => 'heroicon-o-chart-bar',
                                };
                            @endphp
                            <x-filament::icon :name="$heroicon" class="h-8 w-8 text-primary-600" />
                            
                            @if($report['route'] === '#')
                                <x-filament::badge color="gray">Coming Soon</x-filament::badge>
                            @else
                                <x-filament::badge color="success">Active</x-filament::badge>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                {{ $report['name'] }}
                            </h3>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                {{ $report['description'] }}
                            </p>
                        </div>

                        @if($report['route'] !== '#')
                            <x-filament::button 
                                :url="route($report['route'])" 
                                color="primary" 
                                size="sm"
                                class="w-full"
                            >
                                View Report
                                <x-filament::icon name="heroicon-o-arrow-right" class="h-4 w-4 ml-2" slot="suffix" />
                            </x-filament::button>
                        @else
                            <x-filament::button 
                                disabled 
                                color="gray" 
                                size="sm"
                                class="w-full"
                            >
                                Locked
                            </x-filament::button>
                        @endif
                    </div>
                </x-filament::card>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-panels::page>

