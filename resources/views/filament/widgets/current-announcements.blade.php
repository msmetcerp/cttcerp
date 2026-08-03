<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            {{ $heading }}
        </x-slot>

        <x-slot name="afterHeader">
            <x-filament::button
                tag="a"
                :href="$boardUrl"
                target="_blank"
                size="sm"
                color="gray"
                icon="heroicon-o-arrow-top-right-on-square"
            >
                Open live board
            </x-filament::button>
        </x-slot>

        @if (count($entries) === 0)
            <p class="text-sm text-gray-500 dark:text-gray-400">
                No classes running right now
                @if ($centreId)
                    for this centre
                @else
                    across centres enabled for announcements
                @endif.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10 text-left text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            @unless ($centreId)
                                <th class="py-2 pr-3 font-medium">Centre</th>
                            @endunless
                            <th class="py-2 pr-3 font-medium">Room</th>
                            <th class="py-2 pr-3 font-medium">Status</th>
                            <th class="py-2 pr-3 font-medium">Subject / Course</th>
                            <th class="py-2 pr-3 font-medium">Faculty</th>
                            <th class="py-2 pr-3 font-medium">Time</th>
                            <th class="py-2 font-medium">Batch / Trainees/Job Number</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($entries as $entry)
                            <tr>
                                @unless ($centreId)
                                    <td class="py-2.5 pr-3 font-medium text-gray-950 dark:text-white">
                                        {{ $entry['centre']->name }}
                                    </td>
                                @endunless
                                <td class="py-2.5 pr-3 text-gray-700 dark:text-gray-200">
                                    {{ $entry['room']->name }}
                                </td>
                                <td class="py-2.5 pr-3">
                                    @if ($entry['status'] === 'live')
                                        <span class="inline-flex items-center rounded-md bg-danger-50 px-2 py-0.5 text-xs font-semibold text-danger-700 ring-1 ring-inset ring-danger-600/20 dark:bg-danger-400/10 dark:text-danger-400 dark:ring-danger-400/30">
                                            Live
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-md bg-warning-50 px-2 py-0.5 text-xs font-semibold text-warning-700 ring-1 ring-inset ring-warning-600/20 dark:bg-warning-400/10 dark:text-warning-400 dark:ring-warning-400/30">
                                            Occupied
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 pr-3 text-gray-950 dark:text-white">
                                    {{ $entry['subject'] }}
                                </td>
                                <td class="py-2.5 pr-3 text-gray-700 dark:text-gray-200">
                                    {{ $entry['faculty'] }}
                                </td>
                                <td class="py-2.5 pr-3 text-gray-700 dark:text-gray-200 whitespace-nowrap">
                                    {{ $entry['time_range'] }}
                                </td>
                                <td class="py-2.5 text-gray-700 dark:text-gray-200">
                                    @if ($entry['trainees'] !== null)
                                        Trainees/Job Number: {{ $entry['trainees'] }}
                                        @if (! empty($entry['job_number']))
                                            / {{ $entry['job_number'] }}
                                        @endif
                                        @if ($entry['batch'])
                                            <span class="text-gray-400">({{ $entry['batch'] }})</span>
                                        @endif
                                    @else
                                        {{ $entry['batch'] ?? '—' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
