<x-filament-panels::page>
    <div class="space-y-8 py-4">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <nav class="flex text-sm font-medium text-gray-500 dark:text-gray-400" aria-label="Breadcrumb">
                    <ol class="flex items-center space-x-2">
                        <li><a href="{{ route('filament.admin.pages.report') }}" class="hover:text-blue-600">{{ __('Reports') }}</a></li>
                        <li><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg></li>
                        <li class="text-gray-900 dark:text-white">{{ __('Capacity Planning') }}</li>
                    </ol>
                </nav>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ __('CTTC Capacity Planning') }}</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('Real-time resource allocation and department utilization metrics.') }}</p>
            </div>
            <div class="flex items-center gap-3">
                <button class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 transition-all">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    {{ __('Export CSV') }}
                </button>
                <a href="{{ route('filament.admin.pages.report') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-md hover:bg-blue-700 transition-all">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    {{ __('Back') }}
                </a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @php
                $stats = [
                    ['label' => 'Total Capacity', 'value' => '430', 'sub' => 'Across all units', 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10', 'color' => 'blue'],
                    ['label' => 'Total Utilized', 'value' => '235', 'sub' => '+12% from last month', 'icon' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6', 'color' => 'green'],
                    ['label' => 'Overall Rate', 'value' => '55%', 'sub' => 'Stable performance', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', 'color' => 'orange'],
                    ['label' => 'Available', 'value' => '195', 'sub' => 'Ready for allocation', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'color' => 'purple'],
                ];
            @endphp

            @foreach($stats as $stat)
                <div class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-{{ $stat['color'] }}-50 text-{{ $stat['color'] }}-600 dark:bg-{{ $stat['color'] }}-900/20 dark:text-{{ $stat['color'] }}-400">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $stat['icon'] }}"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</p>
                            <h3 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stat['value'] }}</h3>
                        </div>
                    </div>
                    <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">{{ $stat['sub'] }}</p>
                </div>
            @endforeach
        </div>

        <!-- Main Report Table -->
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-800">
                            @foreach($this->getReportHeaders() as $key => $header)
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    {{ $header }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @php
                            $rows = [
                                ['Engineering', 150, 120, 30, 80, 'High', 'orange'],
                                ['Operations', 200, 100, 100, 50, 'Optimal', 'green'],
                                ['Support', 80, 15, 65, 19, 'Under', 'blue'],
                            ];
                        @endphp

                        @foreach($rows as $row)
                            <tr class="group hover:bg-gray-50/80 dark:hover:bg-gray-800/80 transition-colors">
                                <td class="px-6 py-5">
                                    <div class="flex items-center gap-3">
                                        <div class="h-2 w-2 rounded-full bg-{{ $row[6] }}-500"></div>
                                        <span class="font-semibold text-gray-900 dark:text-white">{{ $row[0] }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-gray-600 dark:text-gray-400">{{ $row[1] }}</td>
                                <td class="px-6 py-5 text-gray-600 dark:text-gray-400">{{ $row[2] }}</td>
                                <td class="px-6 py-5 text-gray-600 dark:text-gray-400">{{ $row[3] }}</td>
                                <td class="px-6 py-5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-24 h-2 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                            <div class="h-full bg-{{ $row[6] }}-500 rounded-full" style="width: {{ $row[4] }}%"></div>
                                        </div>
                                        <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $row[4] }}%</span>
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <span class="inline-flex items-center rounded-full bg-{{ $row[6] }}-50 dark:bg-{{ $row[6] }}-900/20 px-2.5 py-0.5 text-xs font-semibold text-{{ $row[6] }}-700 dark:text-{{ $row[6] }}-400 ring-1 ring-inset ring-{{ $row[6] }}-600/20">
                                        {{ $row[5] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="bg-gray-50/50 dark:bg-gray-800/50 px-6 py-4 border-t border-gray-200 dark:border-gray-800">
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    {{ __('Note: Capacity data is updated every 6 hours. Last sync: Just now.') }}
                </p>
            </div>
        </div>
    </div>
</x-filament-panels::page>

