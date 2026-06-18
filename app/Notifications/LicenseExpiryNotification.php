<?php

namespace App\Notifications;

use App\Models\SoftwareLicense;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LicenseExpiryNotification extends Notification
{
    use Queueable;

    public function __construct(
        public SoftwareLicense $license,
        public int $daysLeft
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("License Expiring Soon: {$this->license->name}")
            ->line("The software license **{$this->license->name}** is expiring in **{$this->daysLeft} days**.")
            ->line("Expiry Date: {$this->license->expiry_date->format('Y-m-d')}")
            ->action('View License', url("/admin/licenses/{$this->license->id}"))
            ->line('Please take necessary action to renew or replace the license.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'license_id' => $this->license->id,
            'name' => $this->license->name,
            'expiry_date' => $this->license->expiry_date->format('Y-m-d'),
            'days_left' => $this->daysLeft,
        ];
    }
}
