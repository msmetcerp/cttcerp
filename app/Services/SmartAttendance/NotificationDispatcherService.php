<?php

namespace App\Services\SmartAttendance;

use App\Models\HostelBuilding;
use App\Models\ParentStudent;
use App\Models\Student;
use App\Models\User;
use App\Notifications\SmartAttendance\SecurityAlertNotification;
use App\Notifications\SmartAttendance\StudentMovementNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Throwable;

class NotificationDispatcherService
{
    public const EVENT_OUT = 'OUT';

    public const EVENT_IN = 'IN';

    public const EVENT_UNAUTHORIZED_ATTEMPT = 'UNAUTHORIZED_ATTEMPT';

    public const EVENT_LATE_RETURN = 'LATE_RETURN';

    public const EVENT_MISSING_IN = 'MISSING_IN';

    public const EVENT_MISSING_OUT = 'MISSING_OUT';

    public const EVENT_WARDEN_APPROVAL = 'WARDEN_APPROVAL';

    public const EVENT_SUSPICIOUS_ACTIVITY = 'SUSPICIOUS_ACTIVITY';

    /**
     * Dispatch multi-channel notifications (database + mail) for any of the 8 smart attendance events.
     *
     * @param  array<string, mixed>  $context
     * @return array{
     *     event_type: string,
     *     dispatched_count: int,
     *     deliveries: array<int, array<string, mixed>>
     * }
     */
    public function dispatch(string $eventType, Student $student, array $context = [], ?HostelBuilding $building = null): array
    {
        $student->loadMissing(['user', 'activeAllocation.bed.room.floor.building']);
        $building ??= $student->activeAllocation?->bed?->room?->floor?->building;

        if ($building !== null && empty($context['hostel_building_name'])) {
            $context['hostel_building_name'] = $building->name;
        }

        $recipients = $this->resolveRecipients($eventType, $student, $building);
        $deliveries = [];

        foreach ($recipients as $recipient) {
            $notification = $this->buildNotification($eventType, $student, $context);

            $status = 'DELIVERED';
            $error = null;
            $channelsUsed = $notification->via($recipient);

            try {
                $recipient->notify($notification);
                $this->syncDatabaseTrackingColumns($notification->id, $channelsUsed, 'DELIVERED');
            } catch (Throwable $e) {
                $status = 'FAILED';
                $error = $e->getMessage();
                $this->syncDatabaseTrackingColumns($notification->id, $channelsUsed, 'FAILED');
            }

            $deliveries[] = [
                'user_id' => (int) $recipient->id,
                'notification_id' => $notification->id ?? null,
                'channels' => $channelsUsed,
                'channel' => 'DATABASE',
                'delivery_status' => $status,
                'error' => $error,
            ];
        }

        return [
            'event_type' => $eventType,
            'dispatched_count' => count($deliveries),
            'deliveries' => $deliveries,
        ];
    }

    /**
     * Convenience wrapper for IN / OUT / WARDEN_APPROVAL movement events.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function dispatchMovement(string $eventType, Student $student, array $context = [], ?HostelBuilding $building = null): array
    {
        return $this->dispatch($eventType, $student, $context, $building);
    }

    /**
     * Convenience wrapper for security & exception alerts.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function dispatchSecurityAlert(string $eventType, Student $student, array $context = [], ?HostelBuilding $building = null): array
    {
        return $this->dispatch($eventType, $student, $context, $building);
    }

    /**
     * Resolve deduplicated User recipients per the Section 13.2 event matrix.
     * Only verified parents (`parent_students.is_verified = true`) are notified.
     *
     * @return Collection<int, User>
     */
    public function resolveRecipients(string $eventType, Student $student, ?HostelBuilding $building = null): Collection
    {
        $recipients = collect();

        $verifiedParents = ParentStudent::query()
            ->where('student_id', $student->id)
            ->where('is_verified', true)
            ->with('parentUser')
            ->get()
            ->pluck('parentUser')
            ->filter();

        $buildingWarden = $building?->warden_id ? User::find($building->warden_id) : null;

        switch ($eventType) {
            case self::EVENT_OUT:
            case self::EVENT_IN:
                if ($student->user) {
                    $recipients->push($student->user);
                }
                $recipients = $recipients->merge($verifiedParents);
                break;

            case self::EVENT_LATE_RETURN:
                if ($student->user) {
                    $recipients->push($student->user);
                }
                $recipients = $recipients->merge($verifiedParents);
                if ($buildingWarden) {
                    $recipients->push($buildingWarden);
                } else {
                    $recipients = $recipients->merge($this->usersByRole('hostel_warden'));
                }
                break;

            case self::EVENT_MISSING_IN:
                $recipients = $recipients->merge($verifiedParents);
                if ($buildingWarden) {
                    $recipients->push($buildingWarden);
                } else {
                    $recipients = $recipients->merge($this->usersByRole('hostel_warden'));
                }
                $recipients = $recipients->merge($this->usersByRole('assistant_warden'));
                break;

            case self::EVENT_MISSING_OUT:
                if ($student->user) {
                    $recipients->push($student->user);
                }
                if ($buildingWarden) {
                    $recipients->push($buildingWarden);
                } else {
                    $recipients = $recipients->merge($this->usersByRole('hostel_warden'));
                }
                $recipients = $recipients->merge($this->usersByRole('attendance_admin'));
                break;

            case self::EVENT_UNAUTHORIZED_ATTEMPT:
                if ($student->user) {
                    $recipients->push($student->user);
                }
                if ($buildingWarden) {
                    $recipients->push($buildingWarden);
                } else {
                    $recipients = $recipients->merge($this->usersByRole('hostel_warden'));
                }
                $recipients = $recipients->merge($this->usersByRole('security_guard'));
                break;

            case self::EVENT_WARDEN_APPROVAL:
                if ($student->user) {
                    $recipients->push($student->user);
                }
                $recipients = $recipients->merge($verifiedParents);
                $recipients = $recipients->merge($this->usersByRole('security_guard'));
                break;

            case self::EVENT_SUSPICIOUS_ACTIVITY:
                if ($buildingWarden) {
                    $recipients->push($buildingWarden);
                } else {
                    $recipients = $recipients->merge($this->usersByRole('hostel_warden'));
                }
                $recipients = $recipients->merge($this->usersByRole('attendance_admin'));
                $recipients = $recipients->merge($this->usersByRole('super_admin'));
                break;
        }

        return $recipients->filter(fn (mixed $u): bool => $u instanceof User)->unique('id')->values();
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function buildNotification(string $eventType, Student $student, array $context): Notification
    {
        if (in_array($eventType, [self::EVENT_OUT, self::EVENT_IN, self::EVENT_WARDEN_APPROVAL], true)) {
            return new StudentMovementNotification($eventType, $student, $context, 'DATABASE');
        }

        $severity = match ($eventType) {
            self::EVENT_LATE_RETURN, self::EVENT_MISSING_IN, self::EVENT_SUSPICIOUS_ACTIVITY => 'CRITICAL',
            default => 'HIGH',
        };

        return new SecurityAlertNotification($eventType, $student, $context, $severity, 'DATABASE');
    }

    /**
     * @param  array<int, string>  $channelsUsed
     */
    private function syncDatabaseTrackingColumns(?string $notificationId, array $channelsUsed, string $status): void
    {
        if ($notificationId === null || ! Schema::hasTable('notifications')) {
            return;
        }

        $primaryChannel = in_array('mail', $channelsUsed, true) ? 'SMTP_EMAIL' : 'DATABASE';
        $updates = [
            'delivery_status' => $status,
            'provider_message_id' => strtolower($primaryChannel) . '-' . $notificationId,
        ];

        if (Schema::hasColumn('notifications', 'channel')) {
            $updates['channel'] = 'DATABASE';
        }

        DB::table('notifications')
            ->where('id', $notificationId)
            ->update($updates);
    }

    /**
     * Safely query users by Spatie role without crashing if the role is not yet seeded.
     *
     * @return Collection<int, User>
     */
    private function usersByRole(string $roleName): Collection
    {
        if (! Schema::hasTable('roles') || ! Role::query()->where('name', $roleName)->exists()) {
            return collect();
        }

        return User::role($roleName)->get();
    }
}
