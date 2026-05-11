<x-filament-panels::page>
    <div class="space-y-10 py-6">
        <!-- Hero Section -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-blue-600 to-blue-700 px-8 py-12 text-white shadow-xl">
            <div class="relative z-10 max-w-2xl">
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
                    {{ __('Analytics & Insights') }}
                </h1>
                <p class="mt-4 text-lg text-blue-100">
                    {{ __('Access comprehensive data visualizations and performance metrics across the organization.') }}
                </p>
                <div class="mt-8 flex flex-wrap gap-4">
                    <div class="flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-sm backdrop-blur-md">
                        <span class="h-2 w-2 rounded-full bg-green-400"></span>
                        <span>4 {{ __('Reports Available') }}</span>
                    </div>
                    <div class="flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-sm backdrop-blur-md">
                        <span class="h-2 w-2 rounded-full bg-blue-300"></span>
                        <span>{{ __('Real-time Data') }}</span>
                    </div>
                </div>
            </div>
            <!-- Decorative elements -->
            <div class="absolute right-0 top-0 -mr-16 -mt-16 h-64 w-64 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute bottom-0 left-0 -ml-16 -mb-16 h-64 w-64 rounded-full bg-blue-400/20 blur-3xl"></div>
        </div>

        <!-- Reports Grid -->
        <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($this->getReportTypes() as $report)
                <div class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-gray-200 bg-white p-8 transition-all duration-300 hover:-translate-y-1 hover:border-blue-300 hover:shadow-xl dark:border-gray-800 dark:bg-gray-900">
                    <div class="relative z-10">
                        <!-- Icon & Status -->
                        <div class="flex items-center justify-between">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition-colors group-hover:bg-blue-600 group-hover:text-white dark:bg-gray-800 dark:text-blue-400">
                                @php
                                    $iconPath = match($report['icon']) {
                                        'chart-bar' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
                                        'users' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                                        'calendar' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                                        'document-text' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                                        default => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                    };
                                @endphp
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconPath }}"></path>
                                </svg>
                            </div>
                            @if($report['route'] === '#')
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                    {{ __('Upcoming') }}
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                    {{ __('Active') }}
                                </span>
                            @endif
                        </div>

                        <!-- Content -->
                        <div class="mt-6">
                            <h3 class="text-xl font-bold text-gray-900 dark:text-white">
                                {{ $report['name'] }}
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-400">
                                {{ $report['description'] }}
                            </p>
                        </div>
                    </div>

                    <!-- Footer Action -->
                    <div class="mt-8">
                        @if($report['route'] !== '#')
                            <a href="{{ route($report['route']) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gray-900 px-4 py-3 text-sm font-semibold text-white transition-all hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:bg-blue-600 dark:hover:bg-blue-700">
                                <span>{{ __('Access Report') }}</span>
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                                </svg>
                            </a>
                        @else
                            <button disabled class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gray-100 px-4 py-3 text-sm font-semibold text-gray-400 dark:bg-gray-800 dark:text-gray-500">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                </svg>
                                <span>{{ __('Module Locked') }}</span>
                            </button>
                        @endif
                    </div>

                    <!-- Background gradient blur -->
                    <div class="absolute -bottom-12 -right-12 h-32 w-32 rounded-full bg-blue-500/5 blur-3xl transition-all group-hover:bg-blue-500/10"></div>
                </div>
            @empty
                <div class="col-span-full flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-gray-200 py-20 dark:border-gray-800">
                    <div class="rounded-full bg-gray-100 p-4 dark:bg-gray-800">
                        <svg class="h-10 w-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-gray-900 dark:text-white">{{ __('No reports found') }}</h3>
                    <p class="mt-1 text-gray-500">{{ __('Check back later for new analytics modules.') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>

