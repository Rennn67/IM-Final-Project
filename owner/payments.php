<?php
require_once '../includes/dashboard-shell.php';
require_once __DIR__ . '/includes/owner-helpers.php';

$user = require_role('owner');
$ownerId = owner_require_profile($user);
$pdo = db();
$error = '';
$notice = $_SESSION['owner_payment_notice'] ?? '';
unset($_SESSION['owner_payment_notice']);

$status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : 'all';
$allowedStatuses = ['all', 'pending', 'paid', 'rejected', 'refunded'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$search = substr($search, 0, 100);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentId = filter_var($_POST['payment_id'] ?? null, FILTER_VALIDATE_INT);
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;
    $transitions = [
        'verify' => ['pending', 'paid'],
        'reject' => ['pending', 'failed'],
        'refund' => ['paid', 'refunded'],
    ];

    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$paymentId || $paymentId < 1 || (!isset($transitions[$action]) && $action !== 'send_receipt')) {
        $error = 'Select a valid payment action.';
    } elseif ($ownerId < 1) {
        $error = 'Complete your owner profile before managing payments.';
    } elseif ($action === 'send_receipt') {
        try {
            owner_send_payment_receipt($pdo, $ownerId, $paymentId);
            $_SESSION['owner_payment_notice'] = 'The receipt email was handed to the configured mail transport.';
            header('Location: payments.php?' . http_build_query(['status' => $status, 'q' => $search]));
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Owner payment receipt lookup error: ' . $e->getMessage());
            $error = 'The receipt could not be sent. Please try again.';
        }
    } else {
        [$fromStatus, $toStatus] = $transitions[$action];
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare(
                'SELECT p.status
                   FROM payments p
                   JOIN bookings b ON b.booking_id = p.booking_id
                   JOIN stalls s ON s.stall_id = b.stall_id
                  WHERE p.payment_id = ? AND s.owner_id = ?
                  FOR UPDATE'
            );
            $lock->execute([$paymentId, $ownerId]);
            $currentStatus = $lock->fetchColumn();
            if ($currentStatus === false) {
                throw new RuntimeException('That payment could not be found for your stalls.');
            }
            if ($currentStatus !== $fromStatus) {
                throw new RuntimeException('This payment can no longer be changed using that action.');
            }

            $update = $pdo->prepare(
                'UPDATE payments
                    SET status = ?,
                        paid_at = CASE WHEN ? = \'paid\' THEN CURRENT_TIMESTAMP ELSE paid_at END,
                        recorded_by = ?
                  WHERE payment_id = ? AND status = ?'
            );
            $update->execute([$toStatus, $toStatus, (int) $user['id'], $paymentId, $fromStatus]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('This payment could not be updated.');
            }
            $pdo->commit();

            $_SESSION['owner_payment_notice'] = $action === 'reject'
                ? 'The payment was rejected.'
                : 'The payment was ' . ($action === 'verify' ? 'verified.' : 'refunded.');
            $query = http_build_query(['status' => $status, 'q' => $search]);
            header('Location: payments.php?' . $query);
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
            error_log('Owner payment update error: ' . $e->getMessage());
            $error = 'The payment could not be updated. Please try again.';
        }
    }
}

$summary = ['collected' => 0.0, 'pending' => 0.0, 'refunded' => 0.0];
$payments = [];
$loadError = '';
if ($ownerId > 0) {
    try {
        $summaryStmt = $pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN p.status = 'paid' THEN p.amount
                                  WHEN p.status = 'refunded' THEN -p.amount ELSE 0 END), 0) AS collected,
                COALESCE(SUM(CASE WHEN p.status = 'pending' THEN p.amount ELSE 0 END), 0) AS pending,
                COALESCE(SUM(CASE WHEN p.status = 'refunded' THEN p.amount ELSE 0 END), 0) AS refunded
               FROM payments p
               JOIN bookings b ON b.booking_id = p.booking_id
               JOIN stalls s ON s.stall_id = b.stall_id
              WHERE s.owner_id = ?"
        );
        $summaryStmt->execute([$ownerId]);
        $summary = array_map('floatval', $summaryStmt->fetch());

        $where = ['s.owner_id = ?'];
        $params = [$ownerId];
        if ($status !== 'all') {
            $where[] = 'p.status = ?';
            $params[] = $status === 'rejected' ? 'failed' : $status;
        }
        if ($search !== '') {
            $where[] = '(LOCATE(LOWER(?), LOWER(v.business_name)) > 0 OR LOCATE(LOWER(?), LOWER(s.stall_code)) > 0)';
            $params[] = $search;
            $params[] = $search;
        }

        $paymentsStmt = $pdo->prepare(
            'SELECT p.payment_id, p.amount, p.payment_method, p.status, p.created_at,
                    p.payment_type, p.reference_no, p.paid_at,
                    b.booking_id, b.start_date, b.end_date, b.total_amount,
                    s.stall_code, s.location, v.business_name, v.contact_no, u.email
               FROM payments p
               JOIN bookings b ON b.booking_id = p.booking_id
               JOIN stalls s ON s.stall_id = b.stall_id
               JOIN vendors v ON v.vendor_id = b.vendor_id
               JOIN users u ON u.user_id = v.user_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY p.created_at DESC, p.payment_id DESC'
        );
        $paymentsStmt->execute($params);
        $payments = $paymentsStmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Owner payments load error: ' . $e->getMessage());
        $loadError = 'Payments could not be loaded. Please try again later.';
    }
}

function dashboard_content(): void
{
    global $summary, $payments, $status, $search, $error, $notice, $loadError;
    $tabs = ['all' => 'All', 'pending' => 'Pending', 'paid' => 'Paid', 'rejected' => 'Rejected', 'refunded' => 'Refunded'];
    ?>
    <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="badge badge-success" role="status"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="stats-grid">
        <article class="stat-card"><div class="stat-card-head"><span>Collected</span><div class="stat-icon-box"><i data-lucide="wallet"></i></div></div><h2>₱<?= number_format($summary['collected'], 2) ?></h2><small>Paid, less refunds</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Pending</span><div class="stat-icon-box"><i data-lucide="clock-3"></i></div></div><h2>₱<?= number_format($summary['pending'], 2) ?></h2><small>Awaiting verification</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Refunded</span><div class="stat-icon-box"><i data-lucide="rotate-ccw"></i></div></div><h2>₱<?= number_format($summary['refunded'], 2) ?></h2><small>Payments returned</small></article>
    </section>
    <section class="data-card">
        <div class="panel-header"><h3>Payments</h3></div>
        <nav aria-label="Payment status" style="display:flex;gap:12px;flex-wrap:wrap;padding:0 20px 16px">
            <?php foreach ($tabs as $value => $label): ?>
                <a class="btn <?= $status === $value ? 'btn-primary' : 'btn-outline' ?>" href="payments.php?<?= htmlspecialchars(http_build_query(['status' => $value, 'q' => $search])) ?>"><?= htmlspecialchars($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <form method="get" action="payments.php" style="display:flex;gap:10px;flex-wrap:wrap;padding:0 20px 16px">
            <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
            <label for="payment-search">Search vendor or stall code</label>
            <input id="payment-search" name="q" value="<?= htmlspecialchars($search) ?>" maxlength="100">
            <button class="btn btn-outline" type="submit">Search</button>
        </form>
        <div class="table-wrap"><table><thead><tr><th>Booking ref</th><th>Stall</th><th>Vendor</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead><tbody>
        <?php if (!$payments): ?>
            <tr><td colspan="8">No payments found.</td></tr>
        <?php else: foreach ($payments as $payment): ?>
            <?php $displayStatus = $payment['status'] === 'failed' ? 'Rejected' : ucfirst($payment['status']); ?>
            <tr>
                <td><strong>BK-<?= str_pad((string) $payment['booking_id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                <td><?= htmlspecialchars($payment['stall_code']) ?></td>
                <td><?= htmlspecialchars($payment['business_name']) ?></td>
                <td>₱<?= number_format((float) $payment['amount'], 2) ?></td>
                <td><?= htmlspecialchars(ucfirst($payment['payment_method'])) ?></td>
                <td><span class="badge <?= $payment['status'] === 'paid' ? 'badge-success' : ($payment['status'] === 'pending' ? 'badge-warning' : ($payment['status'] === 'failed' ? 'badge-danger' : 'badge-info')) ?>"><?= htmlspecialchars($displayStatus) ?></span></td>
                <td><?= htmlspecialchars(date('M j, Y', strtotime($payment['created_at']))) ?></td>
                <td>
                    <button class="btn btn-outline" type="button" onclick="document.getElementById('payment-view-<?= (int) $payment['payment_id'] ?>').showModal()">View</button>
                    <dialog id="payment-view-<?= (int) $payment['payment_id'] ?>" aria-labelledby="payment-view-title-<?= (int) $payment['payment_id'] ?>" style="max-width:620px;width:calc(100% - 32px);border:0;border-radius:12px;padding:24px">
                        <div class="panel-header"><h3 id="payment-view-title-<?= (int) $payment['payment_id'] ?>">Payment PAY-<?= str_pad((string) $payment['payment_id'], 4, '0', STR_PAD_LEFT) ?></h3></div>
                        <div class="activity-list">
                            <div class="activity-item"><div><strong>Booking</strong><small>BK-<?= str_pad((string) $payment['booking_id'], 4, '0', STR_PAD_LEFT) ?> · <?= htmlspecialchars($payment['start_date'] . ' to ' . $payment['end_date']) ?></small></div></div>
                            <div class="activity-item"><div><strong>Stall</strong><small><?= htmlspecialchars($payment['stall_code']) ?><?= $payment['location'] ? ' · ' . htmlspecialchars($payment['location']) : '' ?></small></div></div>
                            <div class="activity-item"><div><strong>Vendor</strong><small><?= htmlspecialchars($payment['business_name']) ?> · <?= htmlspecialchars($payment['contact_no'] ?? 'Not provided') ?> · <?= htmlspecialchars($payment['email']) ?></small></div></div>
                            <div class="activity-item"><div><strong>Amount and type</strong><small>₱<?= number_format((float) $payment['amount'], 2) ?> · <?= htmlspecialchars(ucfirst($payment['payment_type'])) ?></small></div></div>
                            <div class="activity-item"><div><strong>Method and reference</strong><small><?= htmlspecialchars(ucfirst($payment['payment_method'])) ?> · <?= htmlspecialchars($payment['reference_no'] ?? 'Not provided') ?></small></div></div>
                            <div class="activity-item"><div><strong>Status</strong><small><?= htmlspecialchars($displayStatus) ?></small></div></div>
                            <div class="activity-item"><div><strong>Paid at</strong><small><?= htmlspecialchars($payment['paid_at'] ?? 'Not paid') ?></small></div></div>
                        </div>
                        <form method="dialog" style="display:flex;justify-content:flex-end;margin-top:16px"><button class="btn btn-primary" type="submit">Close</button></form>
                    </dialog>
                    <?php if (in_array($payment['status'], ['pending', 'paid'], true)): ?>
                        <form method="post" action="payments.php?<?= htmlspecialchars(http_build_query(['status' => $status, 'q' => $search])) ?>" style="display:flex;gap:6px;flex-wrap:wrap">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <input type="hidden" name="payment_id" value="<?= (int) $payment['payment_id'] ?>">
                            <?php if ($payment['status'] === 'pending'): ?>
                                <button class="btn btn-primary" name="action" value="verify" type="submit">Verify</button>
                                <button class="btn btn-outline" name="action" value="reject" type="submit">Reject</button>
                            <?php else: ?>
                                <button class="btn btn-outline" name="action" value="refund" type="submit">Refund</button>
                                <button class="btn btn-primary" name="action" value="send_receipt" type="submit">Send receipt</button>
                            <?php endif; ?>
                        </form>
                    <?php else: ?>—<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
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
dashboard_shell('Owner', 'Payments', 'Payments', 'Review, verify, and manage payments for your stalls.', $links);
