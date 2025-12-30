<?php

namespace Workdo\Zatca\Listeners;

use App\Events\CompanySettingMenuEvent;

class CompanySettingMenuListener
{
    /**
     * Handle the event.
     */
    public function handle(CompanySettingMenuEvent $event): void
    {
        $module = 'Zatca';
        $menu = $event->menu;
        
        $menu->add([
            'title' => __('ZATCA Settings'),
            'name' => 'zatca-settings',
            'order' => 850,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'zatca.settings',
            'navigation' => 'zatca-sidenav',
            'module' => $module,
            'permission' => 'zatca manage'
        ]);
    }
}
