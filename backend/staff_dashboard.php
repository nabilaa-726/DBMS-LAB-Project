<?php

declare(strict_types=1);

require_once __DIR__ . '/authorization.php';
require_once __DIR__ . '/dashboard_template.php';

$user = requireRole(['Staff']);

renderDashboardPage($user, [
    'role' => 'Staff',
    'title' => 'Staff Dashboard - Smart Campus Access Control System',
    'subtitle' => 'Staff Dashboard',
    'layout' => 'staff',
    'intro' => 'Manage your campus access information and activities.',
    'cards' => [
        [
            'title' => 'My Profile',
            'heading_tag' => 'h3',
            'description' => 'View your personal and professional information.',
            'link_text' => 'View Profile',
            'href' => '../frontend/staff-profile.html',
        ],
        [
            'title' => 'My Access Status',
            'heading_tag' => 'h3',
            'description' => 'Demo Status: OUTSIDE',
            'link_text' => '',
            'href' => null,
        ],
        [
            'title' => 'Access History',
            'heading_tag' => 'h3',
            'description' => 'View your previous campus entry and exit records.',
            'link_text' => 'View History',
            'href' => '../frontend/staff-access-history.html',
        ],
        [
            'title' => 'Notifications',
            'heading_tag' => 'h3',
            'description' => 'View your latest campus access updates and alerts.',
            'link_text' => 'View Notifications',
            'href' => '../frontend/staff-notifications.html',
        ],
    ],
    'navigation' => [
        'dashboard' => 'staff_dashboard.php',
        'profile' => '../frontend/staff-profile.html',
        'history' => '../frontend/staff-access-history.html',
        'notifications' => '../frontend/staff-notifications.html',
    ],
    'footer' => true,
]);
