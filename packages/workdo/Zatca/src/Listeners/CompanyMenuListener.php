<?php

namespace Workdo\Zatca\Listeners;

use App\Events\CompanyMenuEvent;

class CompanyMenuListener
{
    /**
     * Handle the event.
     */
    public function handle(CompanyMenuEvent $event): void
    {
        $module = 'Zatca';
        $menu = $event->menu;
        $menu->add([
            'title' => __('ZATCA'),
            'icon' => 'ti ti-file-certificate',
            'name' => 'zatca',
            'parent' => null,
            'order' => 850,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => '',
            'module' => $module,
            'permission' => 'zatca manage'
        ]);
        $menu->add([
            'title' => __('Dashboard'),
            'icon' => '',
            'name' => 'zatca-dashboard',
            'parent' => 'zatca',
            'order' => 10,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'zatca.dashboard',
            'module' => $module,
            'permission' => 'zatca manage'
        ]);
        $menu->add([
            'title' => __('Invoices'),
            'icon' => '',
            'name' => 'zatca-invoices',
            'parent' => 'zatca',
            'order' => 20,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'zatca.invoices',
            'module' => $module,
            'permission' => 'zatca manage'
        ]);
        $menu->add([
            'title' => __('Settings'),
            'icon' => '',
            'name' => 'zatca-settings',
            'parent' => 'zatca',
            'order' => 30,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'zatca.settings',
            'module' => $module,
            'permission' => 'zatca manage'
        ]);
    }
}
