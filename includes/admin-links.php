<?php

function admin_navigation_links(): array
{
    return [
        ['Dashboard', 'layout-dashboard', 'dashboard.php'],
        ['Accounts', 'users', 'vendors.php'],
        ['Stalls', 'store', 'stalls.php'],
        ['Stall Types', 'tags', 'stall-types.php'],
        ['Bookings', 'calendar-days', 'bookings.php'],
        ['Payments', 'wallet', 'payments.php'],
        ['Reports', 'chart-no-axes-combined', 'reports.php'],
    ];
}
