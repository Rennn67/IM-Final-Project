<?php
require_once '../includes/dashboard-shell.php';
require_once __DIR__ . '/includes/owner-helpers.php';

$user = require_role('owner');
$ownerId = owner_require_profile($user);
$bookingId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$booking = null;
$payments = [];
$loadError = '';

if ($bookingId && $bookingId > 0) {
    try {
        $stmt = db()->prepare(
            'SELECT b.booking_id, b.status, b.start_date, b.end_date, b.total_amount,
                    b.rejection_reason, s.stall_code, s.location, v.business_name,
                    v.contact_no, u.email
               FROM bookings b
               JOIN stalls s ON s.stall_id = b.stall_id
               JOIN vendors v ON v.vendor_id = b.vendor_id
               JOIN users u ON u.user_id = v.user_id
              WHERE b.booking_id = ? AND s.owner_id = ?
              LIMIT 1'
        );
        $stmt->execute([$bookingId, $ownerId]);
        $booking = $stmt->fetch() ?: null;
        if ($booking) {
            $paymentStmt = db()->prepare(
                'SELECT p.amount, p.payment_method, p.payment_type, p.reference_no,
                        p.status, p.created_at, p.paid_at
                   FROM payments p
                   JOIN bookings b ON b.booking_id = p.booking_id
                   JOIN stalls s ON s.stall_id = b.stall_id
                  WHERE p.booking_id = ? AND s.owner_id = ?
                  ORDER BY p.created_at DESC, p.payment_id DESC'
            );
            $paymentStmt->execute([$bookingId, $ownerId]);
            $payments = $paymentStmt->fetchAll();
        }
    } catch (PDOException $e) {
        error_log('Owner booking detail load error: ' . $e->getMessage());
        $loadError = 'Booking details could not be loaded. Please try again later.';
    }
}

function dashboard_content(): void
{
    global $booking, $payments, $bookingId, $loadError;
    ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php elseif (!$booking): ?>
        <section class="panel"><div style="padding:24px">
            <h3><?= $bookingId ? 'Booking not found' : 'Select a booking' ?></h3>
            <p><?= $bookingId ? 'This booking could not be found for your stalls.' : 'Open a booking from the Booking Requests page to view its details.' ?></p>
            <a class="btn btn-primary" href="bookings.php">View booking requests</a>
        </div></section>
    <?php else: ?>
        <section class="dashboard-grid">
            <article class="panel">
                <div class="panel-header"><h3>Booking BK-<?= str_pad((string) $booking['booking_id'], 4, '0', STR_PAD_LEFT) ?></h3><span class="badge <?= owner_booking_status_class($booking['status']) ?>"><?= htmlspecialchars(ucfirst($booking['status'])) ?></span></div>
                <div class="activity-list">
                    <div class="activity-item"><div><strong>Stall</strong><small><?= htmlspecialchars($booking['stall_code']) ?><?= $booking['location'] ? ' · ' . htmlspecialchars($booking['location']) : '' ?></small></div></div>
                    <div class="activity-item"><div><strong>Dates</strong><small><?= htmlspecialchars($booking['start_date'] . ' to ' . $booking['end_date']) ?></small></div></div>
                    <div class="activity-item"><div><strong>Total</strong><small>₱<?= number_format((float) $booking['total_amount'], 2) ?></small></div></div>
                    <?php if ($booking['rejection_reason'] !== null && $booking['rejection_reason'] !== ''): ?>
                        <div class="activity-item"><div><strong>Rejection reason</strong><small><?= nl2br(htmlspecialchars($booking['rejection_reason'])) ?></small></div></div>
                    <?php endif; ?>
                </div>
            </article>
            <article class="panel">
                <div class="panel-header"><h3>Vendor contact</h3></div>
                <div class="activity-list">
                    <div class="activity-item"><div><strong><?= htmlspecialchars($booking['business_name']) ?></strong><small>Business</small></div></div>
                    <div class="activity-item"><div><strong><?= htmlspecialchars($booking['contact_no'] ?? 'Not provided') ?></strong><small>Phone</small></div></div>
                    <div class="activity-item"><div><strong><?= htmlspecialchars($booking['email']) ?></strong><small>Email</small></div></div>
                </div>
            </article>
        </section>
        <section class="data-card">
            <div class="panel-header"><h3>Payment history</h3></div>
            <div class="table-wrap"><table><thead><tr><th>Date</th><th>Type</th><th>Reference</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead><tbody>
            <?php if (!$payments): ?>
                <tr><td colspan="6">No payment history for this booking.</td></tr>
            <?php else: foreach ($payments as $payment): ?>
                <?php $paymentStatus = $payment['status'] === 'failed' ? 'Rejected' : ucfirst($payment['status']); ?>
                <tr>
                    <td><?= htmlspecialchars(date('M j, Y', strtotime($payment['created_at']))) ?></td>
                    <td><?= htmlspecialchars(ucfirst($payment['payment_type'])) ?></td>
                    <td><?= htmlspecialchars($payment['reference_no'] ?? '—') ?></td>
                    <td><?= htmlspecialchars(ucfirst($payment['payment_method'])) ?></td>
                    <td>₱<?= number_format((float) $payment['amount'], 2) ?></td>
                    <td><span class="badge <?= $payment['status'] === 'paid' ? 'badge-success' : ($payment['status'] === 'pending' ? 'badge-warning' : ($payment['status'] === 'failed' ? 'badge-danger' : 'badge-info')) ?>"><?= htmlspecialchars($paymentStatus) ?></span></td>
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
dashboard_shell('Owner', 'Booking Details', 'Booking Details', 'Review booking, vendor, and payment details.', $links);
