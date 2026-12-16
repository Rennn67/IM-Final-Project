<?php
function dashboard_shell(string $role, string $active, string $title, string $subtitle, array $links): void {
    $name = $role === 'Administrator' ? 'Ana Cruz' : ($role === 'Staff' ? 'Ben Santos' : 'Carla Diaz');
    $initials = $role === 'Administrator' ? 'AC' : ($role === 'Staff' ? 'BS' : 'CD');
    $messageLink = null;
    $notificationLink = null;
    foreach ($links as $link) {
        if ($link[0] === 'Messages / Support') $messageLink = $link;
        if ($link[0] === 'Notifications') $notificationLink = $link;
    }
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?> | StallHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $role === 'Vendor' ? '../assets/css/app.css' : '../assets/css/app.css' ?>">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="#"><span class="brand-mark">S</span><span>StallHub</span></a>
        <div class="sidebar-label"><?= htmlspecialchars(strtoupper($role)) ?> PORTAL</div>
        <?php foreach ($links as $link): ?>
            <?php if (in_array($link[0], ['Notifications', 'Messages / Support'], true)) continue; ?>
            <a class="nav-link <?= $active === $link[0] ? 'active' : '' ?>" href="<?= htmlspecialchars($link[2]) ?>">
                <i data-lucide="<?= htmlspecialchars($link[1]) ?>"></i><?= htmlspecialchars($link[0]) ?>
            </a>
        <?php endforeach; ?>
        <div class="sidebar-footer"><a class="nav-link" href="../auth/login.php"><i data-lucide="log-out"></i>Sign out</a></div>
    </aside>
    <div class="app-main">
        <header class="topbar">
            <button class="mobile-sidebar" aria-label="Open menu"><i data-lucide="menu"></i></button>
            <div class="topbar-search"><i data-lucide="search"></i><input type="search" placeholder="Search anything..." aria-label="Search"></div>
            <div class="topbar-actions">
                <div class="topbar-dropdown-wrap">
                    <button class="icon-button" type="button" aria-label="Messages" aria-haspopup="true" aria-expanded="false" aria-controls="messages-dropdown" data-dropdown-trigger>
                        <i data-lucide="message-square"></i>
                    </button>
                    <div class="topbar-dropdown" id="messages-dropdown" hidden>
                        <strong>Messages</strong>
                        <p>No new messages to display.</p>
                        <?php if ($messageLink): ?><a href="<?= htmlspecialchars($messageLink[2]) ?>">Open messages &amp; support <i data-lucide="arrow-up-right"></i></a><?php endif; ?>
                    </div>
                </div>
                <div class="topbar-dropdown-wrap">
                    <button class="icon-button" type="button" aria-label="Notifications" aria-haspopup="true" aria-expanded="false" aria-controls="notifications-dropdown" data-dropdown-trigger>
                        <i data-lucide="bell"></i>
                    </button>
                    <div class="topbar-dropdown" id="notifications-dropdown" hidden>
                        <strong>Notifications</strong>
                        <p>No new notifications to display.</p>
                        <?php if ($notificationLink): ?><a href="<?= htmlspecialchars($notificationLink[2]) ?>">View all notifications <i data-lucide="arrow-up-right"></i></a><?php endif; ?>
                    </div>
                </div>
                <div class="user-menu"><div class="avatar"><?= htmlspecialchars($initials) ?></div><div><strong><?= htmlspecialchars($name) ?></strong><small><?= htmlspecialchars($role) ?></small></div></div>
            </div>
        </header>
        <main class="dashboard-content">
            <div class="page-heading"><div><h1><?= htmlspecialchars($title) ?></h1><p><?= htmlspecialchars($subtitle) ?></p></div>
                <?php if (isset($GLOBALS['page_action'])): ?><a class="btn btn-primary" href="<?= htmlspecialchars($GLOBALS['page_action'][1]) ?>"><i data-lucide="plus"></i><?= htmlspecialchars($GLOBALS['page_action'][0]) ?></a><?php endif; ?>
            </div>
            <?php dashboard_content(); ?>
        </main>
    </div>
</div>
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>
<?php }
