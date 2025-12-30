<?php

namespace Workdo\Zatca\Listeners;

use App\Events\CompanySettingEvent;

class CompanySettingListener
{
    /**
     * Handle the event.
     */
    public function handle(CompanySettingEvent $event): void
    {
        // ZATCA settings are managed through its own settings page
    }
}
