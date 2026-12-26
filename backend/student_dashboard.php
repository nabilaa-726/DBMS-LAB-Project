<?php

declare(strict_types=1);

require_once __DIR__ . '/authorization.php';
require_once __DIR__ . '/dashboard_template.php';

$user = requireRole(['Student']);

renderDashboardPage($user, [
    'role' => 'Student',
    'title' => 'Student Dashboard | Smart Campus',
    'subtitle' => 'Student Dashboard',
    'layout' => 'standard',
    'body_class' => 'student-dashboard',
    'intro' => 'View your campus access information and requests.',
    'overview_title' => 'My Access Overview',
    'stats' => [
        ['title' => 'My Access Status', 'value' => 'OUTSIDE'],
        ['title' => 'My RFID Card', 'value' => 'ACTIVE'],
        ['title' => "Today's Entries", 'value' => '2'],
        ['title' => 'Pending Requests', 'value' => '1'],
    ],
    'section_title' => 'Student Services',
    'cards' => [
        [
            'title' => 'My Profile',
            'description' => 'View Personal Information',
            'link_text' => 'View Profile',
            'href' => '../frontend/student-profile.html',
        ],
        [
            'title' => 'Access History',
            'description' => 'View Entry and Exit Records',
            'link_text' => 'View History',
            'href' => '../frontend/student-access-history.html',
        ],
        [
            'title' => 'Missed Exit Request',
            'description' => 'Request Exit Correction',
            'link_text' => 'Submit Request',
            'href' => '../frontend/student-missed-exit-request.html',
        ],
        [
            'title' => 'Visitor Request',
            'description' => 'Request a Visitor Pass',
            'link_text' => 'Request Visitor',
            'href' => '../frontend/student-visitor-request.html',
        ],
        [
            'title' => 'Notifications',
            'description' => 'View Important Updates',
            'link_text' => 'View Notifications',
            'href' => '../frontend/student-notifications.html',
        ],
    ],
    'navigation' => [
        'dashboard' => 'student_dashboard.php',
        'profile' => '../frontend/student-profile.html',
        'history' => '../frontend/student-access-history.html',
        'notifications' => '../frontend/student-notifications.html',
    ],
    'footer' => false,
]);
