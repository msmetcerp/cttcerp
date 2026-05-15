<x-filament-panels::page>
    <style>
        .custom-header { display: flex; flex-direction: column; gap: 1rem; margin-bottom: 2rem; }
        @media(min-width: 640px) { .custom-header { flex-direction: row; align-items: center; justify-content: space-between; } }
        .custom-header-actions { display: flex; align-items: center; gap: 0.75rem; }
        .custom-stats-grid { display: grid; grid-template-columns: 1fr; gap: 1.5rem; margin-bottom: 2rem; }
        @media(min-width: 768px) { .custom-stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media(min-width: 1024px) { .custom-stats-grid { grid-template-columns: repeat(4, 1fr); } }
        .custom-stat-card { position: relative; overflow: hidden; border-radius: 0.75rem; background-color: white; padding: 1.5rem; box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); border: 1px solid rgba(0,0,0,0.05); }
        .dark .custom-stat-card { background-color: rgb(24, 24, 27); border-color: rgba(255,255,255,0.1); }
        .custom-stat-icon-wrapper { display: flex; height: 3rem; width: 3rem; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 0.5rem; }
        .custom-stat-flex { display: flex; align-items: center; gap: 1rem; }
        .custom-stat-flex-1 { flex: 1; }
        .custom-stat-label { margin: 0; font-size: 0.875rem; font-weight: 500; color: #6b7280; white-space: nowrap; }
        .dark .custom-stat-label { color: #9ca3af; }
        .custom-stat-value { margin: 0; font-size: 1.5rem; font-weight: 700; letter-spacing: -0.025em; color: #030712; }
        .dark .custom-stat-value { color: white; }
        .custom-stat-sub { margin: 0; margin-top: 1rem; font-size: 0.75rem; font-weight: 500; color: #6b7280; }
        .dark .custom-stat-sub { color: #9ca3af; }
        
        /* Table Styles */
        .custom-table { width: 100%; text-align: left; table-layout: auto; border-collapse: collapse; min-width: max-content; }
        .custom-table th { padding: 1rem 1.5rem; text-align: left; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #6b7280; border-bottom: 1px solid #e5e7eb; background-color: #f9fafb; white-space: nowrap; }
        .dark .custom-table th { color: #9ca3af; border-bottom-color: rgba(255,255,255,0.05); background-color: rgba(255,255,255,0.02); }
        .custom-table td { padding: 1rem 1.5rem; font-size: 0.875rem; color: #4b5563; border-bottom: 1px solid #e5e7eb; white-space: nowrap; }
        .dark .custom-table td { color: #d1d5db; border-bottom-color: rgba(255,255,255,0.05); }
        .custom-table tbody tr:hover td { background-color: #f9fafb; transition: background-color 0.2s; }
        .dark .custom-table tbody tr:hover td { background-color: rgba(255,255,255,0.02); }
        .custom-table-wrapper { width: 100%; max-width: 100%; overflow-x: auto; border-top: 1px solid #e5e7eb; }
        .dark .custom-table-wrapper { border-top-color: rgba(255,255,255,0.05); }
    </style>
    <div>
        <!-- Header Actions & Breadcrumbs (Simulated in Page) -->
        <div class="custom-header">
            <div>
                <h2 style="margin: 0; font-size: 1.5rem; font-weight: bold; letter-spacing: -0.025em; color: #030712;" class="dark:text-white">Capacity Analysis Overview</h2>
                <p style="margin: 0; margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280;" class="dark:text-gray-400">Real-time resource utilization across all departments.</p>
            </div>
            <div class="custom-header-actions">
                <x-filament::button
                    color="gray"
                    icon="heroicon-m-arrow-down-tray"
                    tag="button"
                    variant="outline"
                >
                    {{ __('Export CSV') }}
                </x-filament::button>

                <x-filament::button
                    icon="heroicon-m-arrow-left"
                    href="{{ route('filament.admin.pages.report') }}"
                    tag="a"
                >
                    {{ __('Back to Reports') }}
                </x-filament::button>
            </div>
        </div>

        <!-- Stats Grid: Using reliable custom CSS -->
        <div class="custom-stats-grid">
            @php
                $stats = [
                    ['label' => 'Total Capacity', 'value' => '430', 'sub' => 'Across all units', 'icon' => 'heroicon-o-cube', 'color' => 'primary'],
                    ['label' => 'Total Utilized', 'value' => '235', 'sub' => '+12% from last month', 'icon' => 'heroicon-o-chart-pie', 'color' => 'success'],
                    ['label' => 'Overall Rate', 'value' => '55%', 'sub' => 'Stable performance', 'icon' => 'heroicon-o-bolt', 'color' => 'warning'],
                    ['label' => 'Available', 'value' => '195', 'sub' => 'Ready for allocation', 'icon' => 'heroicon-o-clock', 'color' => 'info'],
                ];
            @endphp

            @foreach($stats as $stat)
                <div class="custom-stat-card">
                    <div class="custom-stat-flex">
                        <div class="custom-stat-icon-wrapper" style="background-color: rgba(var(--{{ $stat['color'] }}-500), 0.1); color: rgb(var(--{{ $stat['color'] }}-600));">
                            <x-filament::icon
                                icon="{{ $stat['icon'] }}"
                                style="height: 1.5rem; width: 1.5rem;"
                            />
                        </div>
                        <div class="custom-stat-flex-1">
                            <p class="custom-stat-label">{{ $stat['label'] }}</p>
                            <p class="custom-stat-value">{{ $stat['value'] }}</p>
                        </div>
                    </div>
                    <p class="custom-stat-sub">{{ $stat['sub'] }}</p>
                </div>
            @endforeach
        </div>

        <!-- Main Content Area -->
        <div class="grid grid-cols-1 gap-8">
            <!-- Department Breakdown Table -->
            <x-filament::section icon="heroicon-o-building-office-2">
                <x-slot name="heading">
                    Department Utilization Breakdown
                </x-slot>
                
                <div class="custom-table-wrapper">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Total Capacity</th>
                                <th>Current Util.</th>
                                <th>Available</th>
                                <th>Efficiency</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $rows = [
                                    ['Engineering', 150, 120, 30, 80, 'High Load', 'danger'],
                                    ['Operations', 200, 100, 100, 50, 'Optimal', 'success'],
                                    ['Support', 80, 15, 65, 19, 'Underutilized', 'gray'],
                                ];
                            @endphp

                            @foreach($rows as $row)
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                                            <div style="display: flex; align-items: center; justify-content: center; height: 2rem; width: 2rem; flex-shrink: 0; border-radius: 0.5rem; background-color: rgba(var(--{{ $row[6] }}-500), 0.1); color: rgb(var(--{{ $row[6] }}-600)); font-size: 0.75rem; font-weight: bold;">
                                                <span>{{ substr($row[0], 0, 1) }}</span>
                                            </div>
                                            <span style="font-size: 0.875rem; font-weight: 600;" class="text-gray-950 dark:text-white">{{ $row[0] }}</span>
                                        </div>
                                    </td>
                                    <td>{{ $row[1] }}</td>
                                    <td>{{ $row[2] }}</td>
                                    <td>{{ $row[3] }}</td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.75rem; min-width: 140px;">
                                            <div style="flex: 1; height: 0.375rem; border-radius: 9999px; background-color: rgba(0,0,0,0.05);" class="dark:bg-white/5">
                                                <div style="height: 100%; border-radius: 9999px; background-color: rgb(var(--{{ $row[6] }}-500)); width: {{ $row[4] }}%; transition: all 0.5s;"></div>
                                            </div>
                                            <span style="font-size: 0.75rem; font-weight: bold;" class="text-gray-900 dark:text-white">{{ $row[4] }}%</span>
                                        </div>
                                    </td>
                                    <td>
                                        <x-filament::badge color="{{ $row[6] }}" size="sm" class="font-bold">
                                            {{ $row[5] }}
                                        </x-filament::badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

            <!-- Form Submissions: Enhanced with horizontal scrolling and better typography -->
            @if(isset($form) && $form && isset($submissions) && $submissions->count())
                <x-filament::section icon="heroicon-o-list-bullet" collapsible>
                    <x-slot name="heading">
                        Detailed Logs: {{ $form->title }}
                    </x-slot>
                    
                    <div class="custom-table-wrapper">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    @foreach($form->fields as $field)
                                        <th>
                                            {{ $field['data']['label'] ?? 'Question' }}
                                        </th>
                                    @endforeach
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($submissions as $i => $submission)
                                    <tr>
                                        <td style="font-weight: bold; color: #9ca3af;">{{ $i + 1 }}</td>
                                        @foreach($form->fields as $idx => $field)
                                            @php
                                                $fieldId = $field['data']['id'] ?? 'q_' . $idx;
                                                $value = $submission->content[$fieldId] ?? '—';
                                            @endphp
                                            <td>
                                                @if(is_array($value))
                                                    <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                                                        @foreach($value as $v)
                                                            <span style="display: inline-flex; align-items: center; border-radius: 0.375rem; background-color: #f9fafb; padding: 0.25rem 0.5rem; font-size: 0.75rem; font-weight: 500; color: #4b5563; border: 1px solid rgba(0,0,0,0.05);" class="dark:bg-white/5 dark:text-gray-400">{{ $v }}</span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span style="display: inline-block;">{{ $value }}</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td style="color: #9ca3af;">
                                            {{ $submission->created_at->format('d M, Y') }}
                                            <span style="display: block; font-size: 0.625rem; text-transform: uppercase; font-weight: bold; margin-top: 0.125rem;">{{ $submission->created_at->format('H:i') }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif
        </div>
    </div>
</x-filament-panels::page>
