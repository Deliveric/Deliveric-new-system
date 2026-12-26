<?php

/*
 | The whole menu. Each item is one of:
 |   ['route' => name, 'perm' => permission]   a working screen
 |   ['crud' => resource]                      a working list/form screen
 |   ['soon' => slug, 'batch' => n, 'does' => text]   placeholder, shown to full-access users only
 */
$soon = fn (string $slug, string $title, int $batch, string $does) => compact('slug', 'title', 'batch', 'does') + ['soon' => true];

return [
    'shipments' => ['title' => 'Shipments', 'items' => [
        ['title' => 'All shipments', 'route' => 'shipments.index', 'perm' => 'shipments.view'],
        ['title' => 'Add shipment', 'route' => 'shipments.create', 'perm' => 'shipments.manage'],
        ['title' => 'Excel import', 'route' => 'shipments.import', 'perm' => 'shipments.manage'],
        $soon('add-with-ai', 'Add with AI', 5, 'Read order details from a picture.'),
        $soon('fix-areas', 'Bulk fix areas', 2, 'Correct wrong areas for many shipments, from Excel or suggestions.'),
        $soon('check-shipments', 'Check and scan', 4, 'Scan a list and compare it.'),
        $soon('operating', 'Operating shipments', 2, 'Open shipments by age.'),
        $soon('scheduled', 'Scheduled shipments', 2, 'Postponed shipments by date.'),
        $soon('late', 'Late shipments', 2, 'Shipments past their operating days.'),
        $soon('returns-tracking', 'Returns tracking', 4, 'Call attempts, follow-up officer and final status.'),
        $soon('deleted', 'Deleted shipments', 2, 'Who deleted what, and when.'),
    ]],
    'money' => ['title' => 'Money', 'items' => [
        $soon('balance', 'Balance', 3, 'Cash movements between users and branches, expenses, confirmations.'),
        $soon('shipper-reports', 'Shipper reports', 3, 'Delivered, returned, collected COD and fees per shipper.'),
        $soon('payment-reports', 'Payment reports', 3, 'Supply to shippers and custody.'),
        $soon('collection-reports', 'Collection reports', 3, 'Collection from couriers and commissions.'),
        $soon('payment-sheets', 'Payment sheets', 3, 'Numbered sheets of payment reports.'),
        $soon('cash-profit', 'Cash and profit', 3, 'Revenue, expenses, commissions and board balances.'),
        $soon('payment-types', 'Payment types', 3, 'Payment methods and their limits.'),
    ]],
    'operations' => ['title' => 'Operations', 'items' => [
        $soon('pickup-requests', 'Pickup requests', 4, 'Requests grouped by shipper and area, with courier assignment.'),
        $soon('courier-shipments', 'Courier shipments', 4, 'Work list per courier.'),
        $soon('shipper-shipments', 'Shipper shipments', 4, 'Work list per shipper, including receiving returns.'),
        $soon('branch-shipments', 'Branch shipments', 4, 'Work list per branch.'),
        $soon('pickup-sheets', 'Pickup sheets', 4, 'Numbered pickup sheets.'),
        $soon('return-sheets', 'Return sheets', 4, 'Numbered return sheets.'),
        $soon('travel-sheets', 'Travel sheets', 4, 'Transfers between branches, both directions.'),
        $soon('courier-sheets', 'Courier sheets', 4, 'Daily sheet per courier.'),
        $soon('inventory', 'Warehouse inventory', 4, 'Scan a warehouse and list what does not match.'),
        $soon('shipper-stock', 'Shipper stock', 6, 'Items, quantities and movements per shipper.'),
    ]],
    'reports' => ['title' => 'Reports', 'items' => [
        $soon('dashboard', 'Performance', 5, 'Delivery time, return time and arrival rate by area and branch.'),
        $soon('pickups-monthly', 'Monthly pickups', 5, 'Shipments received per shipper per day.'),
        $soon('ratios', 'Delivery and returns', 5, 'Ratios by governorate and delivery time.'),
        $soon('ages', 'Age reports', 5, 'Old shipments, late collections and late payments.'),
        $soon('courier-work', 'Courier work', 5, 'Daily and total courier results, commissions and statistics.'),
        $soon('shipper-stats', 'Shipper statistics', 5, 'Averages, targets, revenue and stopped shippers.'),
        $soon('branch-performance', 'Branch performance', 5, 'COD, revenue, cost and delivered ratio per branch.'),
    ]],
    'messages' => ['title' => 'Messages', 'items' => [
        $soon('tasks', 'Tasks', 6, 'Create, follow and close tasks.'),
        $soon('complaints', 'Complaints', 6, 'Open and finished complaints.'),
        $soon('chat', 'Chat', 6, 'Messages between staff, couriers and shippers.'),
        $soon('notes', 'Admin notes', 6, 'Notes and forwarded shipments.'),
        $soon('shipper-requests', 'Shipper requests', 6, 'Requests sent by shippers.'),
        $soon('whatsapp-campaigns', 'WhatsApp campaigns', 6, 'Campaigns and templates. Needs a WhatsApp account.'),
        $soon('whatsapp-bots', 'WhatsApp chatbots', 6, 'Keyword replies. Needs a WhatsApp account.'),
    ]],
    'people' => ['title' => 'People', 'items' => [
        ['crud' => 'shippers'], ['crud' => 'couriers'], ['crud' => 'users'], ['crud' => 'roles'],
        $soon('courier-tracking', 'Courier tracking', 6, 'Latest courier locations. Needs the courier app.'),
        $soon('courier-kpis', 'Courier KPIs', 5, 'Ratings, custody and delivered ratio.'),
        $soon('user-logins', 'User logins', 6, 'Sign-in history.'),
    ]],
    'settings' => ['title' => 'Settings', 'items' => [
        ['crud' => 'warehouses'], ['crud' => 'areas'], ['crud' => 'price_lists'], ['crud' => 'commission_lists'],
        $soon('cities', 'Cities', 2, 'Delivery window and operating days.'),
        $soon('address-keywords', 'Address keywords', 2, 'Words that identify an area in an address.'),
        $soon('statuses', 'Status settings', 2, 'Allowed moves, roles and costs per status.'),
        $soon('reasons', 'Reasons', 2, 'Reasons per status.'),
        $soon('integrations', 'Integrations and API', 6, 'Shipper API keys and Shopify.'),
        $soon('company', 'Company settings', 6, 'Name, logo, colors, messages and limits.'),
    ]],
];
