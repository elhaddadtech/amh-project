<?php

namespace App\Console\Commands;

use App\Support\LicenseExpiryNotifier;
use Illuminate\Console\Command;

class SendLicenseExpiryNotificationsCommand extends Command
{
    protected $signature = 'license:notify-expiry';

    protected $description = 'Notifie admin et ADV quand la licence expire dans 15 jours ou moins';

    public function handle(): int
    {
        $sent = LicenseExpiryNotifier::notifyAdmins(false);

        $this->info("Notifications licence envoyées : {$sent}");

        return self::SUCCESS;
    }
}
