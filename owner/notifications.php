<?php
require_once '../includes/dashboard-shell.php';
require_once __DIR__ . '/includes/owner-helpers.php';

$user = require_role('owner');
$ownerId = owner_require_profile($user);
$notifications = [];
$loadError = '';
try {
    $notifications = owner_notification_data(db(), $ownerId, 0);
} catch (PDOException $e) {
    error_log('Owner notifications load error: ' . $e->getMessage());
    $loadError = 'Notifications could not be loaded. Please try again later.';
}

function dashboard_content(): void
{
    global $notifications, $loadError;
    ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php else: ?>
        <section class="stats-grid">
            <article class="stat-card"><div class="stat-card-head"><span>Pending booking requests</span><div class="stat-icon-box"><i data-lucide="calendar-clock"></i></div></div><h2><?= $notifications['pending_booking_count'] ?></h2></article>
            <article class="stat-card"><div class="stat-card-head"><span>Pending payments</span><div class="stat-icon-box"><i data-lucide="wallet"></i></div></div><h2><?= $notifications['pending_payment_count'] ?></h2></article>
        </section>
        <section class="data-card">
            <div class="panel-header"><h3>Booking requests needing review</h3></div>
            <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Stall</th><th>Vendor</th><th>Dates</th><th>Submitted</th></tr></thead><tbody>
            <?php if (!$notifications['pending_bookings']): ?><tr><td colspan="5">No pending booking requests.</td></tr>
            <?php else: foreach ($notifications['pending_bookings'] as $item): ?>
                <tr>
                    <td><a href="booking-view.php?id=<?= (int) $item['booking_id'] ?>">BK-<?= str_pad((string) $item['booking_id'], 4, '0', STR_PAD_LEFT) ?></a></td>
                    <td><?= htmlspecialchars($item['stall_code']) ?></td>
                    <td><?= htmlspecialchars($item['business_name']) ?></td>
                    <td><?= htmlspecialchars($item['start_date'] . ' to ' . $item['end_date']) ?></td>
                    <td><?= htmlspecialchars(date('M j, Y', strtotime($item['created_at']))) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody></table></div>
        </section>
        <section class="data-card">
            <div class="panel-header"><h3>Payments needing review</h3></div>
            <div class="table-wrap"><table><thead><tr><th>Booking</th><th>Stall</th><th>Vendor</th><th>Amount</th><th>Method</th><th>Submitted</th></tr></thead><tbody>
            <?php if (!$notifications['pending_payments']): ?><tr><td colspan="6">No pending payments.</td></tr>
            <?php else: foreach ($notifications['pending_payments'] as $item): ?>
                <tr>
                    <td><a href="booking-view.php?id=<?= (int) $item['booking_id'] ?>">BK-<?= str_pad((string) $item['booking_id'], 4, '0', STR_PAD_LEFT) ?></a></td>
                    <td><?= htmlspecialchars($item['stall_code']) ?></td>
                    <td><?= htmlspecialchars($item['business_name']) ?></td>
                    <td>₱<?= number_format((float) $item['amount'], 2) ?></td>
                    <td><?= htmlspecialchars(ucfirst($item['payment_method'])) ?></td>
                    <td><?= htmlspecialchars(date('M j, Y', strtotime($item['created_at']))) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody></table></div>
        </section>
        <section class="data-card">
            <div class="panel-header"><h3>Five most recent booking and payment events</h3></div>
            <div class="table-wrap"><table><thead><tr><th>Type</th><th>Reference</th><th>Stall</th><th>Vendor</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
            <?php if (!$notifications['recent_events']): ?><tr><td colspan="7">No booking or payment activity yet.</td></tr>
            <?php else: foreach ($notifications['recent_events'] as $event): ?>
                <?php
                $eventType = $event['event_type'] === 'booking' ? 'Booking' : 'Payment';
                $eventStatus = $event['event_status'] === 'failed' ? 'Rejected' : ucfirst($event['event_status']);
                $eventHref = $event['event_type'] === 'booking'
                    ? 'booking-view.php?id=' . (int) $event['record_id']
                    : 'payments.php?' . http_build_query(['status' => $event['event_status'] === 'failed' ? 'rejected' : $event['event_status'], 'q' => $event['stall_code']]);
                ?>
                <tr>
                    <td><?= htmlspecialchars($eventType) ?></td>
                    <td><a href="<?= htmlspecialchars($eventHref) ?>"><?= $event['event_type'] === 'booking' ? 'BK-' . str_pad((string) $event['record_id'], 4, '0', STR_PAD_LEFT) : 'PAY-' . (int) $event['record_id'] ?></a></td>
                    <td><?= htmlspecialchars($event['stall_code']) ?></td>
                    <td><?= htmlspecialchars($event['business_name']) ?></td>
                    <td>₱<?= number_format((float) $event['amount'], 2) ?></td>
                    <td><?= htmlspecialchars($eventStatus) ?></td>
                    <td><?= htmlspecialchars(date('M j, Y', strtotime($event['event_at']))) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody></table></div>
        </section>
    <?php endif; ?>
    <?php
}

$links = [
    ['Dashboard', 'layout-dashboard', 'dashboard.php'],
    ['My Stalls', 'store', 'stalls.php'],
    ['Add Stall', 'plus', 'add-stall.php'],
    ['Booking Requests', 'calendar-days', 'bookings.php'],
    ['Payments', 'wallet', 'payments.php'],
    ['Booking Details', 'file-text', 'booking-view.php'],
    ['Notifications', 'bell', 'notifications.php'],
    ['Owner Profile', 'building-2', 'profile.php'],
];
dashboard_shell('Owner', 'Notifications', 'Notifications', 'Review pending bookings and payments, and recent activity.', $links);
