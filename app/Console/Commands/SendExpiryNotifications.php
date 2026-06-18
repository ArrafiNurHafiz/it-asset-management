<?php

namespace App\Console\Commands;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\SoftwareLicense;
use App\Notifications\LicenseExpiryNotification;
use App\Notifications\OverdueAssignmentNotification;
use App\Notifications\WarrantyExpiryNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendExpiryNotifications extends Command
{
    protected $signature = 'assets:send-expiry-notifications';

    protected $description = 'Send expiry notifications for licenses, warranties, and overdue assignments';

    public function handle(): int
    {
        $admins = \Spatie\Permission\Models\Role::whereIn('name', ['super-admin', 'admin'])
            ->first()
            ?->users()
            ->get();

        if ($admins && $admins->isNotEmpty()) {
            $expiringLicenses = SoftwareLicense::whereDate('expiry_date', '<=', now()->addDays(30))
                ->whereDate('expiry_date', '>=', now())
                ->get();

            foreach ($expiringLicenses as $license) {
                $daysLeft = now()->diffInDays($license->expiry_date, false);
                Notification::send($admins, new LicenseExpiryNotification($license, (int) $daysLeft));
            }

            $expiringWarranties = Asset::whereDate('warranty_expiry', '<=', now()->addDays(30))
                ->whereDate('warranty_expiry', '>=', now())
                ->get();

            foreach ($expiringWarranties as $asset) {
                $daysLeft = now()->diffInDays($asset->warranty_expiry, false);
                Notification::send($admins, new WarrantyExpiryNotification($asset, (int) $daysLeft));
            }
        }

        $overdueAssignments = AssetAssignment::with('asset')
            ->whereNull('returned_at')
            ->whereDate('expected_return_at', '<', now())
            ->get();

        foreach ($overdueAssignments as $assignment) {
            $daysOverdue = (int) now()->diffInDays($assignment->expected_return_at);
            if ($assignment->assignedUser) {
                Notification::send($assignment->assignedUser, new OverdueAssignmentNotification($assignment, $daysOverdue));
            }
        }

        $this->info('Expiry notifications sent successfully.');

        return Command::SUCCESS;
    }
}
