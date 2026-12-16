<?php
require_once '../includes/dashboard-shell.php';

$user = require_role('vendor');
$bookings = [];
$bookingsError = '';
$submittedBookingId = $_SESSION['booking_submitted_id'] ?? null;
unset($_SESSION['booking_submitted_id']);

try {
    $stmt = db()->prepare(
        'SELECT b.booking_id, s.stall_code, s.location, b.start_date, b.end_date,
                b.total_amount, b.status, p.status AS payment_status
           FROM bookings b
           JOIN vendors v ON v.vendor_id = b.vendor_id
           JOIN stalls s ON s.stall_id = b.stall_id
           LEFT JOIN (
               SELECT booking_id, MAX(payment_id) AS payment_id
                 FROM payments
                GROUP BY booking_id
           ) latest_payment ON latest_payment.booking_id = b.booking_id
           LEFT JOIN payments p ON p.payment_id = latest_payment.payment_id
          WHERE v.user_id = ?
          ORDER BY b.created_at DESC, b.booking_id DESC'
    );
    $stmt->execute([(int) $user['id']]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Vendor bookings query error: ' . $e->getMessage());
    $bookingsError = 'Bookings could not be loaded. Please try again later.';
}

function dashboard_content(): void {
    global $bookings, $bookingsError, $submittedBookingId;
    $statusClasses = [
        'pending' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        'cancelled' => 'danger',
        'completed' => 'info',
    ];
    $statusLabels = [
        'pending' => 'Pending approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
        'completed' => 'Completed',
    ];
    $paymentClasses = [
        'pending' => 'warning',
        'paid' => 'success',
        'failed' => 'danger',
        'refunded' => 'info',
    ];
    $paymentLabels = [
        'pending' => 'Pending verification',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ];
?>
<section class="data-card">
    <div class="tabs">
        <button class="tab active" type="button">All bookings</button>
        <button class="tab" type="button">Pending</button>
        <button class="tab" type="button">Upcoming</button>
        <button class="tab" type="button">Completed</button>
        <button class="tab" type="button">Cancelled</button>
    </div>
    <?php if ($submittedBookingId !== null): ?>
        <div class="badge badge-success" role="status">
            Booking request BK-<?= str_pad((string) (int) $submittedBookingId, 4, '0', STR_PAD_LEFT) ?> was submitted.
        </div>
    <?php endif; ?>
    <?php if ($bookingsError !== ''): ?>
        <div class="badge badge-danger" role="alert"><?= htmlspecialchars($bookingsError) ?></div>
    <?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Reference</th><th>Stall</th><th>Venue</th><th>Rental period</th>
                    <th>Amount</th><th>Payment</th><th>Booking status</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($bookings === []): ?>
                    <tr><td colspan="8">No bookings yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($bookings as $booking): ?>
                        <?php
                        $status = (string) $booking['status'];
                        $paymentStatus = $booking['payment_status'] !== null
                            ? (string) $booking['payment_status']
                            : null;
                        $startDate = new DateTimeImmutable($booking['start_date']);
                        $endDate = new DateTimeImmutable($booking['end_date']);
                        ?>
                        <tr>
                            <td><strong>BK-<?= str_pad((string) (int) $booking['booking_id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                            <td><?= htmlspecialchars($booking['stall_code']) ?></td>
                            <td><?= htmlspecialchars($booking['location'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($startDate->format('M j, Y') . ' – ' . $endDate->format('M j, Y')) ?></td>
                            <td>₱<?= number_format((float) $booking['total_amount'], 2) ?></td>
                            <td>
                                <?php if ($paymentStatus === null): ?>
                                    <span class="badge badge-warning">Not paid</span>
                                <?php else: ?>
                                    <span class="badge badge-<?= $paymentClasses[$paymentStatus] ?? 'info' ?>">
                                        <?= htmlspecialchars($paymentLabels[$paymentStatus] ?? ucfirst($paymentStatus)) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?= $statusClasses[$status] ?? 'info' ?>">
                                    <?= htmlspecialchars($statusLabels[$status] ?? ucfirst($status)) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($status === 'approved' && !in_array($paymentStatus, ['pending', 'paid'], true)): ?>
                                    <a class="btn btn-primary" href="payments.php?booking_id=<?= (int) $booking['booking_id'] ?>#booking-<?= (int) $booking['booking_id'] ?>">Pay now</a>
                                <?php elseif ($status === 'approved'): ?>
                                    <a class="btn btn-outline" href="payments.php?booking_id=<?= (int) $booking['booking_id'] ?>">View payment</a>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php }

$GLOBALS['page_action'] = ['New booking', 'available-stalls.php'];
$links = [
    ['Dashboard', 'layout-dashboard', 'dashboard.php'],
    ['Browse Stalls', 'store', 'available-stalls.php'],
    ['My Bookings', 'calendar-days', 'my-bookings.php'],
    ['Calendar', 'calendar', 'calendar.php'],
    ['Payments', 'wallet', 'payments.php'],
    ['Receipts & Documents', 'file-text', 'documents.php'],
    ['Notifications', 'bell', 'notifications.php'],
    ['Messages / Support', 'messages-square', 'support.php'],
    ['Business Profile', 'building-2', 'profile.php'],
    ['Settings', 'settings', 'settings.php'],
];
dashboard_shell('Vendor', 'My Bookings', 'My Bookings', 'Search, monitor, and manage all of your stall reservations', $links);
