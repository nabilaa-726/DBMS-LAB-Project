<?php

declare(strict_types=1);

require_once __DIR__ . '/session.php';

logoutSession();

header('Location: login_test.php');
exit;
