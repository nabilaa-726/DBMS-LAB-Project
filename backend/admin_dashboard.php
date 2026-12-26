<?php

declare(strict_types=1);

require_once __DIR__ . '/authorization.php';
require_once __DIR__ . '/dashboard_template.php';

$user = requireRole(['Admin']);

renderDashboardPage($user, [
    'role' => 'Admin',
    'title' => 'Admin Dashboard | Smart Campus',
    'subtitle' => 'Admin Dashboard',
    'layout' => 'standard',
    'body_class' => 'admin-dashboard',
    'intro' => 'Manage campus access and security activities from here.',
    'overview_title' => 'Dashboard Overview',
    'stats' => [
        ['title' => 'Total Users', 'value' => '120'],
        ['title' => "Today's Entries", 'value' => '85'],
        ['title' => 'Active Visitors', 'value' => '12'],
        ['title' => 'Current Occupancy', 'value' => '65'],
    ],
    'section_title' => 'System Management',
    'cards' => [
        [
            'title' => 'User Management',
            'description' => 'Manage Students and Staff',
            'link_text' => 'Manage Users',
            'href' => '../frontend/user-management.html',
        ],
        [
            'title' => 'RFID Card Management',
            'description' => 'Manage Campus Access Cards',
            'link_text' => 'Manage Cards',
            'href' => '../frontend/card-management.html',
        ],
        [
            'title' => 'Gate Management',
            'description' => 'Monitor and Manage Gates',
            'link_text' => 'Manage Gates',
            'href' => '../frontend/gate-management.html',
        ],
        [
            'title' => 'Visitor Management',
            'description' => 'Manage Visitor Requests',
            'link_text' => 'View Visitors',
            'href' => '../frontend/visitor-management.html',
        ],
        [
            'title' => 'Security Alerts',
            'description' => 'Monitor Suspicious Activities',
            'link_text' => 'View Alerts',
            'href' => '../frontend/security-alerts.html',
        ],
        [
            'title' => 'Missed Exit Requests',
            'description' => 'Review Student Exit Requests',
            'link_text' => 'Review Requests',
            'href' => '../frontend/missed-exit-requests.html',
        ],
        [
            'title' => 'Access Logs',
            'description' => 'View Entry and Exit Records',
            'link_text' => 'View Logs',
            'href' => '../frontend/admin-access-logs.html',
        ],
        [
            'title' => 'Reports & Analytics',
            'description' => 'View Campus Activity Reports',
            'link_text' => 'View Reports',
            'href' => '../frontend/reports.html',
        ],
    ],
    'navigation' => [
        'dashboard' => 'admin_dashboard.php',
        'profile' => '../frontend/admin-profile.html',
        'history' => '../frontend/admin-access-logs.html',
        'notifications' => '../frontend/admin-notifications.html',
    ],
    'footer' => false,
]);
