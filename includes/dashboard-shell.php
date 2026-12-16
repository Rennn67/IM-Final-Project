<?php
require_once __DIR__ . '/auth.php';

function dashboard_shell(string $role, string $active, string $title, string $subtitle, array $links): void {
    // Guard =: Only the matching role may view  this protal.
    $roleKey = in_array($role, ['Admin', 'Administrator'], true) ? 'admin' : strtolower($role);
    $user = require_role($roleKey);
    $name = $user['name'];
    $initials = $user['initials'];
    $messageLink = null;
    $notificationLink = null;
    foreach ($links as $link) {
        if ($link[0] === 'Messages / Support') $messageLink = $link;
        if ($link[0] === 'Notifications') $notificationLink = $link;
    }
    $ownerNotificationData = null;
    $ownerNotificationError = false;
    if ($role === 'Owner') {
        require_once __DIR__ . '/../owner/includes/owner-helpers.php';
        try {
            $ownerId = $GLOBALS['owner_id'] ?? owner_require_profile($user);
            $ownerNotificationData = owner_notification_data(db(), (int) $ownerId);
        } catch (PDOException $e) {
            error_log('Owner topbar notifications load error: ' . $e->getMessage());
            $ownerNotificationError = true;
        }
    }
    $ownerNotificationCount = $ownerNotificationData
        ? $ownerNotificationData['pending_booking_count'] + $ownerNotificationData['pending_payment_count']
        : 0;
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
    <aside class="sidebar<?= $role === 'Vendor' ? ' vendor-sidebar' : '' ?>">
        <a class="brand" href="#"><span class="brand-mark">S</span><span>StallHub</span></a>
        <div class="sidebar-label"><?= htmlspecialchars(strtoupper($role)) ?> PORTAL</div>
        <nav class="sidebar-nav" aria-label="<?= htmlspecialchars($role) ?> navigation">
            <?php foreach ($links as $link): ?>
                <?php if (in_array($link[0], ['Notifications', 'Messages / Support'], true)) continue; ?>
                <a class="nav-link <?= $active === $link[0] ? 'active' : '' ?>" href="<?= htmlspecialchars($link[2]) ?>">
                    <i data-lucide="<?= htmlspecialchars($link[1]) ?>"></i><?= htmlspecialchars($link[0]) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer"><a class="nav-link" href="../auth/logout.php"><i data-lucide="log-out"></i>Sign out</a></div>
    </aside>
    <div class="app-main">
        <header class="topbar<?= $role === 'Vendor' ? ' vendor-topbar' : '' ?>">
            <button class="mobile-sidebar" aria-label="Open menu"><i data-lucide="menu"></i></button>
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
                    <button class="icon-button" type="button" aria-label="<?= $role === 'Owner' && $ownerNotificationCount > 0 ? 'Notifications (' . $ownerNotificationCount . ' pending)' : 'Notifications' ?>" aria-haspopup="true" aria-expanded="false" aria-controls="notifications-dropdown" data-dropdown-trigger<?= $role === 'Owner' ? ' style="position:relative"' : '' ?>>
                        <i data-lucide="bell"></i>
                        <?php if ($role === 'Owner' && $ownerNotificationCount > 0): ?><span class="badge badge-danger" aria-hidden="true" style="position:absolute;top:-5px;right:-5px;padding:2px 5px;font-size:10px;line-height:1"><?= $ownerNotificationCount > 99 ? '99+' : $ownerNotificationCount ?></span><?php endif; ?>
                    </button>
                    <div class="topbar-dropdown" id="notifications-dropdown" hidden>
                        <?php if ($role === 'Owner'): ?>
                            <?php if ($ownerNotificationError): ?>
                                <strong>Notifications</strong><p>Notifications could not be loaded. Please try again later.</p>
                            <?php else: ?>
                                <strong>Notifications</strong>
                                <p><?= $ownerNotificationData['pending_booking_count'] ?> pending booking request(s) · <?= $ownerNotificationData['pending_payment_count'] ?> pending payment(s)</p>
                                <?php if ($ownerNotificationData['pending_bookings']): ?>
                                    <strong>Booking requests</strong>
                                    <?php foreach ($ownerNotificationData['pending_bookings'] as $item): ?>
                                        <a href="booking-view.php?id=<?= (int) $item['booking_id'] ?>">BK-<?= str_pad((string) $item['booking_id'], 4, '0', STR_PAD_LEFT) ?> · <?= htmlspecialchars($item['stall_code']) ?> · <?= htmlspecialchars($item['business_name']) ?></a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <?php if ($ownerNotificationData['pending_payments']): ?>
                                    <strong>Payments</strong>
                                    <?php foreach ($ownerNotificationData['pending_payments'] as $item): ?>
                                        <a href="payments.php?<?= htmlspecialchars(http_build_query(['status' => 'pending', 'q' => $item['stall_code']])) ?>">₱<?= number_format((float) $item['amount'], 2) ?> · <?= htmlspecialchars($item['stall_code']) ?> · <?= htmlspecialchars($item['business_name']) ?></a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <?php if ($ownerNotificationData['recent_events']): ?>
                                    <strong>Recent activity</strong>
                                    <?php foreach ($ownerNotificationData['recent_events'] as $event): ?>
                                        <?php
                                        $eventLabel = $event['event_type'] === 'booking'
                                            ? 'Booking BK-' . str_pad((string) $event['record_id'], 4, '0', STR_PAD_LEFT)
                                            : 'Payment';
                                        $eventStatus = $event['event_status'] === 'failed' ? 'Rejected' : ucfirst($event['event_status']);
                                        $eventHref = $event['event_type'] === 'booking'
                                            ? 'booking-view.php?id=' . (int) $event['record_id']
                                            : 'payments.php?' . http_build_query(['status' => $event['event_status'] === 'failed' ? 'rejected' : $event['event_status'], 'q' => $event['stall_code']]);
                                        ?>
                                        <a href="<?= htmlspecialchars($eventHref) ?>"><?= htmlspecialchars($eventLabel . ' · ' . $eventStatus . ' · ' . $event['stall_code']) ?></a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p>No booking or payment activity yet.</p>
                                <?php endif; ?>
                                <a href="notifications.php">View all notifications <i data-lucide="arrow-up-right"></i></a>
                            <?php endif; ?>
                        <?php else: ?>
                            <strong>Notifications</strong>
                            <p>No new notifications to display.</p>
                            <?php if ($notificationLink): ?><a href="<?= htmlspecialchars($notificationLink[2]) ?>">View all notifications <i data-lucide="arrow-up-right"></i></a><?php endif; ?>
                        <?php endif; ?>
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
