<?php

namespace App\Notifications;

use App\Models\AssetAssignment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OverdueAssignmentNotification extends Notification
{
    use Queueable;

    public function __construct(
        public AssetAssignment $assignment,
        public int $daysOverdue
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Overdue Asset Return: {$this->assignment->asset->name}")
            ->line("The asset **{$this->assignment->asset->name}** ({$this->assignment->asset->asset_tag}) assigned to you is overdue for return.")
            ->line("Expected Return Date: {$this->assignment->expected_return_at->format('Y-m-d')}")
            ->line("Days Overdue: **{$this->daysOverdue}**")
            ->action('View Assignment', url("/user/assignments/{$this->assignment->id}"))
            ->line('Please return the asset as soon as possible.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'assignment_id' => $this->assignment->id,
            'asset_name' => $this->assignment->asset->name,
            'asset_tag' => $this->assignment->asset->asset_tag,
            'expected_return_date' => $this->assignment->expected_return_at->format('Y-m-d'),
        ];
    }
}
