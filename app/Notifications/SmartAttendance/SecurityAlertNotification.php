<?php

namespace App\Notifications\SmartAttendance;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SecurityAlertNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public readonly string $eventType,
        public readonly Student $student,
        public readonly array $context = [],
        public readonly string $severity = 'HIGH',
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
        $reason = $this->context['reason'] ?? $this->context['error_code'] ?? $this->eventType;

        $subject = "[{$this->severity}] Hostel Security Alert ({$this->eventType}): {$studentName}";

        $mail = (new MailMessage)
            ->error()
            ->subject($subject)
            ->greeting("Security Alert for {$notifiable->name},")
            ->line("Event: {$this->eventType} (Severity: {$this->severity})")
            ->line("Student: {$studentName} (Roll No: {$rollNo})")
            ->line("Details: {$reason}");

        if (! empty($this->context['late_by_minutes'])) {
            $mail->line("Late by: {$this->context['late_by_minutes']} minutes.");
        }

        if (! empty($this->context['exception_id'])) {
            $mail->line("Exception ID: #{$this->context['exception_id']}");
        }

        return $mail->line('Please review this incident in the CTTC Hostel ERP portal.');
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
            'severity' => $this->severity,
            'student_id' => $this->student->id,
            'student_name' => $this->student->user?->name ?? $this->student->roll_no,
            'roll_no' => $this->student->roll_no,
            'channel' => $this->channelName,
            'delivery_status' => 'DELIVERED',
            'context' => $this->context,
        ];
    }
}
