<?php

namespace App\Support;

use App\Models\Centre;
use App\Models\Form;
use App\Models\FormCustomOption;
use App\Models\FormSubmission;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CurrentAnnouncementBoard
{
    /**
     * Build live announcement board data for centres enabled on the board.
     *
     * @param  int|array<int>|null  $centreIds  One id, many ids, or null for all enabled centres
     * @return array{centers: Collection<int, Centre>, dataByCentre: array<int, array{centre: Centre, rooms: array<int, array{room: mixed, running_schedules: mixed, submissions: array}>>, now: Carbon}
     */
    public static function build(int|array|null $centreIds = null, bool $announcementEnabledOnly = true): array
    {
        $query = Centre::query()->with('rooms');

        if ($announcementEnabledOnly) {
            $query->where('show_on_announcement', true);
        }

        $ids = self::normalizeCentreIds($centreIds);

        if ($ids !== null) {
            $query->whereIn('id', $ids);
        }

        $centers = $query->orderBy('name')->get();

        // Keep selected order when a subset was chosen
        if ($ids !== null && $ids !== []) {
            $centers = $centers->sortBy(fn (Centre $centre) => array_search($centre->id, $ids, true))->values();
        }

        $now = Carbon::now();
        $today = $now->format('l');
        $currentTime = $now->format('H:i:s');
        $todayDate = $now->toDateString();

        $capacityForm = Form::where('slug', 'cttc-capacity-planning')->first();
        $formSubmissions = collect();

        if ($capacityForm) {
            $formSubmissions = FormSubmission::where('form_id', $capacityForm->id)
                ->whereDate('created_at', $todayDate)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        $submissionsByRoom = [];
        foreach ($formSubmissions as $submission) {
            $roomName = $submission->content['q_0'] ?? null;
            $startTime = $submission->content['q_3'] ?? null;
            $endTime = $submission->content['q_4'] ?? null;

            if (! $roomName || ! $startTime || ! $endTime) {
                continue;
            }

            try {
                $start = Carbon::parse($todayDate.' '.$startTime);
                $end = Carbon::parse($todayDate.' '.$endTime);

                if ($now->between($start, $end)) {
                    $submissionsByRoom[$roomName][] = $submission;
                }
            } catch (\Exception) {
                // Skip if parsing fails
            }
        }

        $dataByCentre = [];
        $firstCentreId = $centers->first()?->id;
        $usedCustomRoomNames = [];

        foreach ($centers as $centre) {
            $roomsData = [];
            $knownRoomNames = [];

            foreach ($centre->rooms as $room) {
                $knownRoomNames[strtolower($room->name)] = true;
                $roomSubmissions = $submissionsByRoom[$room->name] ?? [];

                $runningSchedules = Schedule::with(['timeSlot', 'subject', 'faculty'])
                    ->where('room_id', $room->id)
                    ->where('day_of_week', $today)
                    ->whereHas('timeSlot', function ($query) use ($currentTime) {
                        $query->where('start_time', '<=', $currentTime)
                            ->where('end_time', '>=', $currentTime);
                    })
                    ->get();

                $roomsData[] = [
                    'room' => $room,
                    'running_schedules' => $runningSchedules,
                    'submissions' => $roomSubmissions,
                ];
            }

            // User-added rooms from form_custom_options (not inserted into rooms table).
            $customRooms = FormCustomOption::query()
                ->where('source_table', 'rooms')
                ->where(function ($query) use ($centre, $firstCentreId) {
                    $query->where('centre_id', $centre->id);

                    // Unassigned custom rooms appear on the first selected centre only.
                    if ($firstCentreId && $centre->id === $firstCentreId) {
                        $query->orWhereNull('centre_id');
                    }
                })
                ->orderBy('label')
                ->get();

            foreach ($customRooms as $customRoom) {
                $nameKey = strtolower($customRoom->value);
                if (isset($knownRoomNames[$nameKey]) || isset($usedCustomRoomNames[$nameKey])) {
                    continue;
                }

                $knownRoomNames[$nameKey] = true;
                $usedCustomRoomNames[$nameKey] = true;

                $roomsData[] = [
                    'room' => (object) [
                        'id' => 'custom-'.$customRoom->id,
                        'name' => $customRoom->label ?: $customRoom->value,
                    ],
                    'running_schedules' => collect(),
                    'submissions' => $submissionsByRoom[$customRoom->value]
                        ?? $submissionsByRoom[$customRoom->label]
                        ?? [],
                ];
            }

            $dataByCentre[$centre->id] = [
                'centre' => $centre,
                'rooms' => $roomsData,
            ];
        }

        return [
            'centers' => $centers,
            'dataByCentre' => $dataByCentre,
            'now' => $now,
        ];
    }

    /**
     * Flatten to currently occupied / live rooms only (for admin summary).
     *
     * @param  int|array<int>|null  $centreIds
     * @return array<int, array{centre: Centre, room: mixed, status: string, subject: string, faculty: string, time_range: string, trainees: string|null, batch: string|null}>
     */
    public static function currentEntries(int|array|null $centreIds = null, bool $announcementEnabledOnly = true): array
    {
        $board = self::build($centreIds, $announcementEnabledOnly);
        $entries = [];

        foreach ($board['dataByCentre'] as $centreData) {
            $centre = $centreData['centre'];

            foreach ($centreData['rooms'] as $item) {
                if (! empty($item['submissions'])) {
                    foreach ($item['submissions'] as $sub) {
                        $entries[] = [
                            'centre' => $centre,
                            'room' => $item['room'],
                            'status' => 'live',
                            'subject' => strtoupper($sub->content['q_5'] ?? 'Course not specified'),
                            'faculty' => $sub->content['q_1'] ?? 'N/A',
                            'time_range' => trim(($sub->content['q_3'] ?? '').' - '.($sub->content['q_4'] ?? '')),
                            'trainees' => (string) ($sub->content['q_6'] ?? '0'),
                            'job_number' => filled($sub->content['q_7'] ?? null) ? (string) $sub->content['q_7'] : null,
                            'batch' => $sub->content['q_2'] ?? null,
                        ];
                    }

                    continue;
                }

                foreach ($item['running_schedules'] as $sched) {
                    $entries[] = [
                        'centre' => $centre,
                        'room' => $item['room'],
                        'status' => 'occupied',
                        'subject' => $sched->subject?->name ?? 'N/A',
                        'faculty' => $sched->faculty?->name ?? 'N/A',
                        'time_range' => Carbon::parse($sched->timeSlot->start_time)->format('H:i')
                            .' - '.Carbon::parse($sched->timeSlot->end_time)->format('H:i'),
                        'trainees' => null,
                        'batch' => $sched->batch,
                    ];
                }
            }
        }

        return $entries;
    }

    /**
     * @param  int|array<int>|null  $centreIds
     * @return array<int>|null  null means no id filter
     */
    public static function normalizeCentreIds(int|array|null $centreIds): ?array
    {
        if ($centreIds === null) {
            return null;
        }

        if (is_int($centreIds)) {
            return $centreIds > 0 ? [$centreIds] : null;
        }

        $ids = array_values(array_unique(array_filter(
            array_map('intval', $centreIds),
            fn (int $id) => $id > 0
        )));

        return $ids === [] ? null : $ids;
    }

    /**
     * Parse centre ids from request query (`centres=1,2` or `centres[]=1`, or legacy `centre_id`).
     *
     * @return array<int>|null
     */
    public static function centreIdsFromRequest(\Illuminate\Http\Request $request): ?array
    {
        if ($request->filled('centres')) {
            $raw = $request->query('centres');

            if (is_array($raw)) {
                return self::normalizeCentreIds($raw);
            }

            return self::normalizeCentreIds(
                preg_split('/[,\s]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY) ?: []
            );
        }

        if ($request->filled('centre_id')) {
            return self::normalizeCentreIds((int) $request->query('centre_id'));
        }

        return null;
    }
}
