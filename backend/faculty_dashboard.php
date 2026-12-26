<?php

declare(strict_types=1);

require_once __DIR__ . '/authorization.php';
require_once __DIR__ . '/dashboard_template.php';

$user = requireRole(['Faculty']);

renderDashboardPage($user, [
    'role' => 'Faculty',
    'title' => 'Faculty Dashboard - Smart Campus Access Control System',
    'subtitle' => 'Faculty Dashboard',
    'layout' => 'faculty',
    'intro' => 'Manage your campus access information.',
    'cards' => [
        [
            'title' => 'My Profile',
            'heading_tag' => 'h3',
            'description' => 'View your faculty information.',
            'link_text' => 'View Profile',
            'href' => '../frontend/faculty-profile.html',
        ],
        [
            'title' => 'Notifications',
            'heading_tag' => 'h3',
            'description' => 'View your campus access notifications.',
            'link_text' => 'View Notifications',
            'href' => '../frontend/faculty-notifications.html',
        ],
        [
            'title' => 'Access History',
            'heading_tag' => 'h3',
            'description' => 'View your previous entry and exit records.',
            'link_text' => 'View History',
            'href' => '../frontend/faculty-access-history.html',
        ],
    ],
    'navigation' => [
        'dashboard' => 'faculty_dashboard.php',
        'profile' => '../frontend/faculty-profile.html',
        'history' => '../frontend/faculty-access-history.html',
        'notifications' => '../frontend/faculty-notifications.html',
    ],
    'footer' => true,
]);
