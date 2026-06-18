<?php

namespace App\Notifications;

use App\Models\Asset;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WarrantyExpiryNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Asset $asset,
        public int $daysLeft
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Warranty Expiring Soon: {$this->asset->name}")
            ->line("The warranty for asset **{$this->asset->name}** ({$this->asset->asset_tag}) is expiring in **{$this->daysLeft} days**.")
            ->line("Warranty Expiry: {$this->asset->warranty_expiry->format('Y-m-d')}")
            ->action('View Asset', url("/admin/assets/{$this->asset->id}"))
            ->line('Please review the asset condition and plan for maintenance or replacement.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'asset_id' => $this->asset->id,
            'asset_tag' => $this->asset->asset_tag,
            'name' => $this->asset->name,
            'warranty_expiry' => $this->asset->warranty_expiry->format('Y-m-d'),
        ];
    }
}
