<?php

/*
|--------------------------------------------------------------------------
| Sidebar navigation (all roles) — owned by the skeleton, do not edit per feature.
|--------------------------------------------------------------------------
| Every item is pre-declared here and points at its stub route (docs/SKELETON.md §8).
| Items whose route does not exist yet render as disabled ("soon"), so the menu is
| complete from day one and becomes live as routes appear.
|
| Item keys:  label, icon (see components/ui/icon.blade.php), route, match (optional pattern)
*/

return [

    'admin' => [
        ['label' => 'Overview', 'items' => [
            ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'admin.dashboard'],
            ['label' => 'Machine status', 'icon' => 'activity', 'route' => 'admin.status.index'],
            ['label' => 'Machines', 'icon' => 'machine', 'route' => 'admin.machines.index'],
        ]],
        ['label' => 'Network', 'items' => [
            ['label' => 'Approvals', 'icon' => 'inbox', 'route' => 'admin.approvals.index'],
            ['label' => 'Companies', 'icon' => 'building', 'route' => 'admin.companies.index'],
            ['label' => 'Payments', 'icon' => 'card', 'route' => 'admin.payments.index'],
            ['label' => 'Faults', 'icon' => 'alert', 'route' => 'admin.faults.index'],
        ]],
        ['label' => 'Insight', 'items' => [
            ['label' => 'Sales', 'icon' => 'receipt', 'route' => 'admin.sales.index'],
            ['label' => 'Analytics', 'icon' => 'chart', 'route' => 'admin.analytics.index'],
            ['label' => 'Product catalog', 'icon' => 'package', 'route' => 'admin.catalog.index'],
            ['label' => 'Audit log', 'icon' => 'scroll', 'route' => 'admin.audit.index'],
            ['label' => 'Settings & export', 'icon' => 'sliders', 'route' => 'admin.settings.edit'],
        ]],
    ],

    'distributor' => [
        ['label' => 'Overview', 'items' => [
            ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'company.dashboard'],
            ['label' => 'Machine status', 'icon' => 'activity', 'route' => 'company.status.index'],
            ['label' => 'My machines', 'icon' => 'machine', 'route' => 'company.machines.index'],
            ['label' => 'Restock', 'icon' => 'truck', 'route' => 'company.restock.index'],
            ['label' => 'Faults', 'icon' => 'alert', 'route' => 'company.faults.index'],
        ]],
        ['label' => 'Business', 'items' => [
            ['label' => 'Products', 'icon' => 'package', 'route' => 'company.products.index'],
            ['label' => 'Operators', 'icon' => 'users', 'route' => 'company.operators.index'],
            ['label' => 'Sales', 'icon' => 'receipt', 'route' => 'company.sales.index'],
            ['label' => 'Analytics', 'icon' => 'chart', 'route' => 'company.analytics.index'],
            ['label' => 'Restock history', 'icon' => 'history', 'route' => 'company.replenishments.index'],
        ]],
        ['label' => 'Account', 'items' => [
            ['label' => 'Renewals', 'icon' => 'calendar', 'route' => 'company.renewals.index'],
            ['label' => 'Payments', 'icon' => 'card', 'route' => 'company.payments.index'],
            ['label' => 'Activity log', 'icon' => 'scroll', 'route' => 'company.audit.index'],
            ['label' => 'Settings & export', 'icon' => 'sliders', 'route' => 'company.settings.edit'],
        ]],
    ],

    'operator' => [
        ['label' => 'Field work', 'items' => [
            ['label' => 'Today', 'icon' => 'dashboard', 'route' => 'operator.dashboard'],
            ['label' => 'My tasks', 'icon' => 'clipboard', 'route' => 'operator.tasks.index'],
            ['label' => 'Faults', 'icon' => 'alert', 'route' => 'operator.faults.index'],
            ['label' => 'Stock entry', 'icon' => 'package', 'route' => 'operator.stock.index'],
            ['label' => 'History', 'icon' => 'history', 'route' => 'operator.history.index'],
        ]],
    ],

    'user' => [
        ['label' => 'Explore', 'items' => [
            ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'account.dashboard'],
            ['label' => 'Find a machine', 'icon' => 'map', 'route' => 'home'],
            ['label' => 'My applications', 'icon' => 'inbox', 'route' => 'account.applications.index'],
            ['label' => 'My fault reports', 'icon' => 'alert', 'route' => 'account.faults.index'],
        ]],
    ],

    // Shown for every role at the bottom ("Account" block).
    'common' => [
        ['label' => 'Notifications', 'icon' => 'bell', 'route' => 'notifications.index'],
        ['label' => 'My profile', 'icon' => 'user', 'route' => 'profile.edit'],
    ],
];
