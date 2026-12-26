<?php

declare(strict_types=1);

require_once __DIR__ . '/authorization.php';
require_once __DIR__ . '/dashboard_template.php';

$user = requireRole(['Security']);

renderDashboardPage($user, [
    'role' => 'Security',
    'title' => 'Security Officer Dashboard | Smart Campus',
    'subtitle' => 'Security Officer Dashboard',
    'layout' => 'standard',
    'body_class' => 'security-dashboard',
    'intro' => 'Monitor campus gates, access activities and security alerts.',
    'overview_title' => 'Security Overview',
    'stats' => [
        ['title' => 'Active Gates', 'value' => '4'],
        ['title' => "Today's Entries", 'value' => '85'],
        ['title' => 'Pending Alerts', 'value' => '3'],
        ['title' => 'Visitors Today', 'value' => '12'],
    ],
    'section_title' => 'Security Operations',
    'cards' => [
        [
            'title' => 'Gate Monitoring',
            'description' => 'Monitor Campus Gates',
            'link_text' => 'View Gates',
            'href' => '../frontend/gate-management.html',
        ],
        [
            'title' => 'Access Logs',
            'description' => 'Monitor Entry and Exit Records',
            'link_text' => 'View Logs',
            'href' => '../frontend/security-access-logs.html',
        ],
        [
            'title' => 'Security Alerts',
            'description' => 'Review Suspicious Activities',
            'link_text' => 'View Alerts',
            'href' => '../frontend/security-alerts.html',
        ],
        [
            'title' => 'Visitor Verification',
            'description' => 'Review Visitor Access Requests',
            'link_text' => 'Manage Visitors',
            'href' => '../frontend/visitor-management.html',
        ],
        [
            'title' => 'Missed-Exit Requests',
            'description' => 'Review Student Missed-Exit Requests',
            'link_text' => 'View Requests',
            'href' => '../frontend/missed-exit-requests.html',
        ],
        [
            'title' => 'Incident Reports',
            'description' => 'Manage Security Incidents',
            'link_text' => 'View Incidents',
            'href' => '../frontend/incident-reports.html',
        ],
        [
            'title' => 'Emergency Headcount',
            'description' => 'View Estimated Campus Occupancy',
            'link_text' => 'View Headcount',
            'href' => '../frontend/campus-occupancy.html',
        ],
    ],
    'navigation' => [
        'dashboard' => 'security_dashboard.php',
        'profile' => '../frontend/security-profile.html',
        'history' => '../frontend/security-access-logs.html',
        'notifications' => '../frontend/security-notifications.html',
    ],
    'footer' => false,
]);
