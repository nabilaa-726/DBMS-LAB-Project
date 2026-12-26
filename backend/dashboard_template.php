<?php

declare(strict_types=1);

function renderDashboardPage(array $user, array $dashboard): void
{
    if (($user['role'] ?? null) !== ($dashboard['role'] ?? null)) {
        http_response_code(403);
        exit('403 Forbidden');
    }

    $escape = static function (string $value): string {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };

    $navigation = $dashboard['navigation'];
    $isFaculty = $dashboard['layout'] === 'faculty';
    $isStaff = $dashboard['layout'] === 'staff';

    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= $escape($dashboard['title']) ?></title>
        <link rel="stylesheet" href="app.css">
    </head>
    <body>
        <header>
            <h1>Smart Campus Access Control System</h1>
            <p><?= $escape($dashboard['subtitle']) ?></p>
        </header>

        <nav class="navbar">
            <button class="menu-button" type="button" onclick="toggleMenu()">☰</button>
            <div class="menu-links" id="menuLinks">
                <a href="../frontend/index.html">Home</a>
                <a href="<?= $escape($navigation['dashboard']) ?>">Dashboard</a>
                <a href="<?= $escape($navigation['profile']) ?>">My Profile</a>
                <a href="<?= $escape($navigation['history']) ?>">Access History</a>
                <a href="<?= $escape($navigation['notifications']) ?>">Notifications</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>

        <?php if ($isFaculty): ?>
            <main class="container">
                <section class="section">
                    <h2>Welcome, <?= $escape($user['full_name']) ?></h2>
                    <p><?= $escape($dashboard['intro']) ?></p>
                </section>
                <section class="dashboard-grid">
                    <?php foreach ($dashboard['cards'] as $card): ?>
                        <?= renderDashboardCard($card, $escape) ?>
                    <?php endforeach; ?>
                </section>
            </main>
        <?php elseif ($isStaff): ?>
            <main class="staff-container">
                <section class="welcome-section">
                    <h2>Welcome, <?= $escape($user['full_name']) ?></h2>
                    <p><?= $escape($dashboard['intro']) ?></p>
                </section>
                <section class="dashboard-grid">
                    <?php foreach ($dashboard['cards'] as $card): ?>
                        <?= renderDashboardCard($card, $escape) ?>
                    <?php endforeach; ?>
                </section>
            </main>
        <?php else: ?>
            <main class="container <?= $escape($dashboard['body_class']) ?>">
                <h2>Welcome, <?= $escape($user['full_name']) ?>!</h2>
                <p><?= $escape($dashboard['intro']) ?></p>

                <section>
                    <h3><?= $escape($dashboard['overview_title']) ?></h3>
                    <div class="dashboard-cards">
                        <?php foreach ($dashboard['stats'] as $stat): ?>
                            <div class="dashboard-card">
                                <h4><?= $escape($stat['title']) ?></h4>
                                <p><?= $escape((string) $stat['value']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="admin-management">
                    <h3><?= $escape($dashboard['section_title']) ?></h3>
                    <div class="dashboard-cards">
                        <?php foreach ($dashboard['cards'] as $card): ?>
                            <?= renderDashboardCard($card, $escape) ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            </main>
        <?php endif; ?>

        <?php if (!empty($dashboard['footer'])): ?>
            <footer>
                <p>DBMS Lab Project | United International University</p>
            </footer>
        <?php endif; ?>

        <script>
            function toggleMenu() {
                document.getElementById("menuLinks").classList.toggle("show");
            }
        </script>
    </body>
    </html>
    <?php
}

function renderDashboardCard(array $card, Closure $escape): string
{
    $html = '<div class="dashboard-card">';
    $headingTag = in_array($card['heading_tag'] ?? 'h4', ['h3', 'h4'], true)
        ? ($card['heading_tag'] ?? 'h4')
        : 'h4';
    $html .= '<' . $headingTag . '>' . $escape($card['title'])
        . '</' . $headingTag . '>';
    $html .= '<p>' . $escape($card['description']) . '</p>';

    if ($card['href'] !== null) {
        $html .= '<a href="' . $escape($card['href']) . '">'
            . $escape($card['link_text']) . '</a>';
    }

    return $html . '</div>';
}
