<?php

namespace App\Notifications\SmartAttendance;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StudentMovementNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public readonly string $eventType,
        public readonly Student $student,
        public readonly array $context = [],
        public readonly string $channelName = 'DATABASE',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (config('smart_attendance.notifications.mail_enabled', true) && ! empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $studentName = $this->student->user?->name ?? $this->student->roll_no;
        $rollNo = $this->student->roll_no;
        $occurredAt = $this->context['occurred_at'] ?? now()->toDateTimeString();
        $buildingName = $this->context['hostel_building_name'] ?? 'Hostel';

        $subject = match ($this->eventType) {
            'OUT' => "Hostel Exit Alert: {$studentName} ({$rollNo})",
            'IN' => "Hostel Entry Alert: {$studentName} ({$rollNo})",
            'WARDEN_APPROVAL' => "Gate Pass / Warden Approval Update: {$studentName} ({$rollNo})",
            default => "Hostel Movement Update: {$studentName} ({$rollNo})",
        };

        $line = match ($this->eventType) {
            'OUT' => "{$studentName} (Roll No: {$rollNo}) exited {$buildingName} at {$occurredAt}.",
            'IN' => "{$studentName} (Roll No: {$rollNo}) returned to {$buildingName} at {$occurredAt}.",
            'WARDEN_APPROVAL' => "A warden approval update ({$this->context['decision']}) was recorded for {$studentName} ({$rollNo}).",
            default => "A movement event ({$this->eventType}) was recorded for {$studentName}.",
        };

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting("Hello {$notifiable->name},")
            ->line($line);

        if (isset($this->context['duration_outside_minutes']) && $this->eventType === 'IN') {
            $mail->line("Duration outside hostel: {$this->context['duration_outside_minutes']} minutes.");
        }

        if (! empty($this->context['is_late'])) {
            $lateBy = $this->context['late_by_minutes'] ?? 0;
            $mail->line("Note: Return was marked LATE by {$lateBy} minutes.");
        }

        return $mail->line('CTTC Smart Hostel Attendance System');
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->toArray($notifiable);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event_type' => $this->eventType,
            'student_id' => $this->student->id,
            'student_name' => $this->student->user?->name ?? $this->student->roll_no,
            'roll_no' => $this->student->roll_no,
            'channel' => $this->channelName,
            'delivery_status' => 'DELIVERED',
            'context' => $this->context,
        ];
    }
}
