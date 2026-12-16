<?php
require_once '../includes/dashboard-shell.php';

$user = require_role('vendor');
$pdo = db();
$vendorId = 0;
$error = '';
$notice = $_SESSION['vendor_payment_notice'] ?? '';
unset($_SESSION['vendor_payment_notice']);
$loadError = '';
$readyBookings = [];
$paymentHistory = [];
$formBookingId = filter_var($_POST['booking_id'] ?? $_GET['booking_id'] ?? null, FILTER_VALIDATE_INT);
$formMethod = isset($_POST['payment_method']) && is_string($_POST['payment_method'])
    ? $_POST['payment_method']
    : 'gcash';
$formReference = isset($_POST['reference_no']) && is_string($_POST['reference_no'])
    ? trim($_POST['reference_no'])
    : '';

try {
    $vendorStmt = $pdo->prepare('SELECT vendor_id FROM vendors WHERE user_id = ? LIMIT 1');
    $vendorStmt->execute([(int) $user['id']]);
    $vendorId = (int) $vendorStmt->fetchColumn();
    if ($vendorId < 1) {
        $loadError = 'Your vendor profile could not be found. Please contact support.';
    }
} catch (PDOException $e) {
    error_log('Vendor payment profile lookup error: ' . $e->getMessage());
    $loadError = 'Payments could not be loaded. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $loadError === '') {
    $bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
    $paymentMethod = isset($_POST['payment_method']) && is_string($_POST['payment_method'])
        ? $_POST['payment_method']
        : '';
    $referenceNo = isset($_POST['reference_no']) && is_string($_POST['reference_no'])
        ? trim($_POST['reference_no'])
        : '';
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;
    $allowedMethods = ['cash', 'gcash', 'bank'];

    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$bookingId || $bookingId < 1 || !in_array($paymentMethod, $allowedMethods, true)
        || strlen($referenceNo) > 50
        || ($paymentMethod !== 'cash' && $referenceNo === '')) {
        $error = 'Choose a valid payment method and provide its transaction reference when required.';
    } else {
        try {
            $pdo->beginTransaction();
            $bookingStmt = $pdo->prepare(
                'SELECT b.booking_id, b.status, b.total_amount
                   FROM bookings b
                   JOIN vendors v ON v.vendor_id = b.vendor_id
                  WHERE b.booking_id = ? AND v.user_id = ?
                  FOR UPDATE'
            );
            $bookingStmt->execute([$bookingId, (int) $user['id']]);
            $booking = $bookingStmt->fetch();
            if (!$booking) {
                throw new RuntimeException('That booking could not be found for your account.');
            }
            if ($booking['status'] !== 'approved') {
                throw new RuntimeException('Payment can only be submitted for an approved booking.');
            }

            $existingPaymentStmt = $pdo->prepare(
                "SELECT payment_id, status
                   FROM payments
                  WHERE booking_id = ? AND status IN ('pending', 'paid')
                  ORDER BY payment_id DESC
                  LIMIT 1
                  FOR UPDATE"
            );
            $existingPaymentStmt->execute([$bookingId]);
            $existingPayment = $existingPaymentStmt->fetch();
            if ($existingPayment) {
                throw new RuntimeException(
                    $existingPayment['status'] === 'paid'
                        ? 'This booking has already been paid.'
                        : 'A payment for this booking is already awaiting owner verification.'
                );
            }

            $paymentStmt = $pdo->prepare(
                "INSERT INTO payments (booking_id, amount, payment_method, payment_type, reference_no, status)
                 VALUES (?, ?, ?, 'full', ?, 'pending')"
            );
            $paymentStmt->execute([
                $bookingId,
                $booking['total_amount'],
                $paymentMethod,
                $referenceNo !== '' ? $referenceNo : null,
            ]);
            $pdo->commit();

            $_SESSION['vendor_payment_notice'] = 'Your payment submission was sent to the stall owner for verification.';
            header('Location: payments.php');
            exit;
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Vendor payment submission error: ' . $e->getMessage());
            $error = 'Your payment submission could not be saved. Please try again later.';
        }
    }
}

if ($vendorId > 0) {
    try {
        $readyStmt = $pdo->prepare(
            "SELECT b.booking_id, b.start_date, b.end_date, b.total_amount,
                    s.stall_code, s.location, o.owner_name, o.contact_no, owner_user.email AS owner_email,
                    p.status AS latest_payment_status
               FROM bookings b
               JOIN stalls s ON s.stall_id = b.stall_id
               LEFT JOIN stall_owners o ON o.owner_id = s.owner_id
               LEFT JOIN users owner_user ON owner_user.user_id = o.user_id
               LEFT JOIN (
                    SELECT booking_id, MAX(payment_id) AS payment_id
                      FROM payments
                     GROUP BY booking_id
               ) latest_payment ON latest_payment.booking_id = b.booking_id
               LEFT JOIN payments p ON p.payment_id = latest_payment.payment_id
              WHERE b.vendor_id = ?
                AND b.status = 'approved'
                AND (p.payment_id IS NULL OR p.status IN ('failed', 'refunded'))
              ORDER BY b.start_date, b.booking_id"
        );
        $readyStmt->execute([$vendorId]);
        $readyBookings = $readyStmt->fetchAll();

        $historyStmt = $pdo->prepare(
            'SELECT p.payment_id, p.amount, p.payment_method, p.payment_type,
                    p.reference_no, p.status, p.created_at, p.paid_at,
                    b.booking_id, s.stall_code
               FROM payments p
               JOIN bookings b ON b.booking_id = p.booking_id
               JOIN stalls s ON s.stall_id = b.stall_id
              WHERE b.vendor_id = ?
              ORDER BY p.created_at DESC, p.payment_id DESC'
        );
        $historyStmt->execute([$vendorId]);
        $paymentHistory = $historyStmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Vendor payment records query error: ' . $e->getMessage());
        $loadError = 'Payments could not be loaded. Please try again later.';
    }
}

function dashboard_content(): void
{
    global $readyBookings, $paymentHistory, $error, $notice, $loadError;
    global $formBookingId, $formMethod, $formReference;
    $paymentLabels = [
        'pending' => 'Awaiting owner verification',
        'paid' => 'Paid',
        'failed' => 'Rejected',
        'refunded' => 'Refunded',
    ];
    ?>
    <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="badge badge-success" role="status"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="panel">
        <div class="panel-header"><h3>Approved bookings ready for payment</h3></div>
        <p style="padding:0 20px">Pay the stall owner using an agreed method, then submit your transaction reference. This portal records the payment for owner verification; it does not process GCash, bank, or card transactions.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Booking</th><th>Stall owner</th><th>Rental period</th><th>Amount due</th><th>Payment submission</th></tr></thead>
                <tbody>
                <?php if (!$readyBookings): ?>
                    <tr><td colspan="5">No approved bookings are currently awaiting payment.</td></tr>
                <?php else: foreach ($readyBookings as $booking): ?>
                    <tr id="booking-<?= (int) $booking['booking_id'] ?>">
                        <td><strong>BK-<?= str_pad((string) $booking['booking_id'], 4, '0', STR_PAD_LEFT) ?></strong><br><?= htmlspecialchars($booking['stall_code']) ?><?= $booking['location'] ? ' · ' . htmlspecialchars($booking['location']) : '' ?></td>
                        <td><?= htmlspecialchars($booking['owner_name'] ?? 'Stall owner') ?><br><small><?= htmlspecialchars($booking['contact_no'] ?? $booking['owner_email'] ?? 'Contact the stall owner for payment instructions') ?></small></td>
                        <td><?= htmlspecialchars($booking['start_date'] . ' to ' . $booking['end_date']) ?></td>
                        <td>₱<?= number_format((float) $booking['total_amount'], 2) ?></td>
                        <td>
                            <form method="post" action="payments.php" style="display:grid;gap:8px;min-width:220px">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                                <label>
                                    Payment method
                                    <select name="payment_method" required>
                                        <option value="gcash" <?= (int) $formBookingId === (int) $booking['booking_id'] && $formMethod === 'gcash' ? 'selected' : '' ?>>GCash</option>
                                        <option value="bank" <?= (int) $formBookingId === (int) $booking['booking_id'] && $formMethod === 'bank' ? 'selected' : '' ?>>Bank transfer</option>
                                        <option value="cash" <?= (int) $formBookingId === (int) $booking['booking_id'] && $formMethod === 'cash' ? 'selected' : '' ?>>Cash</option>
                                    </select>
                                </label>
                                <label>
                                    Transaction reference
                                    <input name="reference_no" maxlength="50" value="<?= (int) $formBookingId === (int) $booking['booking_id'] ? htmlspecialchars($formReference) : '' ?>" placeholder="Required for transfers">
                                </label>
                                <small>For cash, submit this form when you pay the owner in person. For transfers, enter the transaction reference.</small>
                                <button class="btn btn-primary" type="submit">Submit payment</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="data-card">
        <div class="panel-header"><h3>Payment history</h3></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Payment</th><th>Booking</th><th>Amount</th><th>Method</th><th>Reference</th><th>Status</th><th>Date</th><th>Receipt</th></tr></thead>
                <tbody>
                <?php if (!$paymentHistory): ?>
                    <tr><td colspan="8">No payment submissions yet.</td></tr>
                <?php else: foreach ($paymentHistory as $payment): ?>
                    <?php
                    $status = (string) $payment['status'];
                    $badgeClass = match ($status) {
                        'paid' => 'badge-success',
                        'pending' => 'badge-warning',
                        'failed' => 'badge-danger',
                        default => 'badge-info',
                    };
                    ?>
                    <tr>
                        <td>PAY-<?= str_pad((string) $payment['payment_id'], 4, '0', STR_PAD_LEFT) ?></td>
                        <td>BK-<?= str_pad((string) $payment['booking_id'], 4, '0', STR_PAD_LEFT) ?> · <?= htmlspecialchars($payment['stall_code']) ?></td>
                        <td>₱<?= number_format((float) $payment['amount'], 2) ?></td>
                        <td><?= htmlspecialchars(match ($payment['payment_method']) {
                            'gcash' => 'GCash',
                            'bank' => 'Bank transfer',
                            default => ucfirst($payment['payment_method']),
                        }) ?></td>
                        <td><?= htmlspecialchars($payment['reference_no'] ?? '—') ?></td>
                        <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($paymentLabels[$status] ?? ucfirst($status)) ?></span></td>
                        <td><?= htmlspecialchars(date('M j, Y', strtotime($payment['created_at']))) ?></td>
                        <td>
                            <?php if ($status === 'paid'): ?>
                                <a class="btn btn-outline" href="../owner/payment-receipt.php?payment_id=<?= (int) $payment['payment_id'] ?>" target="_blank" rel="noopener">Download / print</a>
                            <?php else: ?>Available after owner verification<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php
}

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
dashboard_shell('Vendor', 'Payments', 'Payments', 'Submit payments for approved bookings and track verification.', $links);
