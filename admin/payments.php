<?php
require_once '../includes/dashboard-shell.php';
require_once '../includes/admin-links.php';

$admin = require_role('admin');
$error = '';
$notice = $_SESSION['admin_payment_notice'] ?? '';
unset($_SESSION['admin_payment_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentId = filter_var($_POST['payment_id'] ?? null, FILTER_VALIDATE_INT);
    $status = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : '';
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;
    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$paymentId || $paymentId < 1 || !in_array($status, ['paid', 'failed'], true)) {
        $error = 'Select a valid payment decision.';
    } else {
        try {
            $stmt = db()->prepare(
                "UPDATE payments
                    SET status = ?,
                        paid_at = CASE WHEN ? = 'paid' THEN NOW() ELSE paid_at END,
                        recorded_by = ?
                  WHERE payment_id = ? AND status = 'pending'"
            );
            $stmt->execute([$status, $status, (int) $admin['id'], $paymentId]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('That payment is no longer pending or could not be found.');
            }
            $_SESSION['admin_payment_notice'] = 'Payment marked as ' . $status . '.';
            header('Location: payments.php');
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Admin payment update error: ' . $e->getMessage());
            $error = 'The payment could not be updated.';
        }
    }
}

$payments = [];
$loadError = '';
try {
    $payments = db()->query(
        "SELECT p.payment_id, p.amount, p.payment_method, p.payment_type, p.reference_no,
                p.status, p.created_at, b.booking_id, s.stall_code, v.business_name
           FROM payments p
           JOIN bookings b ON b.booking_id = p.booking_id
           JOIN stalls s ON s.stall_id = b.stall_id
           JOIN vendors v ON v.vendor_id = b.vendor_id
          ORDER BY (p.status = 'pending') DESC, p.created_at DESC"
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Admin payments load error: ' . $e->getMessage());
    $loadError = 'Payments could not be loaded.';
}

function dashboard_content(): void
{
    global $payments, $error, $notice, $loadError;
    ?>
    <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="badge badge-success" role="status"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="data-card">
        <div class="panel-header"><h3>Payment review</h3><span class="badge badge-info"><?= count($payments) ?> records</span></div>
        <div class="table-wrap"><table><thead><tr><th>Booking</th><th>Vendor</th><th>Stall</th><th>Method / reference</th><th>Type</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php if (!$payments): ?><tr><td colspan="8">No payments found.</td></tr>
        <?php else: foreach ($payments as $payment): ?>
            <tr>
                <td>BK-<?= str_pad((string) $payment['booking_id'], 4, '0', STR_PAD_LEFT) ?></td>
                <td><?= htmlspecialchars($payment['business_name']) ?></td>
                <td><?= htmlspecialchars($payment['stall_code']) ?></td>
                <td><?= htmlspecialchars(ucfirst($payment['payment_method']) . ' · ' . ($payment['reference_no'] ?: 'No reference')) ?></td>
                <td><?= htmlspecialchars(ucfirst($payment['payment_type'])) ?></td>
                <td>₱<?= number_format((float) $payment['amount'], 2) ?></td>
                <td><?= htmlspecialchars(ucfirst($payment['status'])) ?></td>
                <td>
                    <?php if ($payment['status'] === 'pending'): ?>
                        <form method="post" action="payments.php" style="display:flex;gap:6px">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <input type="hidden" name="payment_id" value="<?= (int) $payment['payment_id'] ?>">
                            <button class="btn btn-primary" type="submit" name="status" value="paid">Verify paid</button>
                            <button class="btn btn-outline" type="submit" name="status" value="failed">Mark failed</button>
                        </form>
                    <?php else: ?>—<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
    <?php
}

dashboard_shell('Admin', 'Payments', 'Payment Management', 'Review pending payments and record verification decisions.', admin_navigation_links());
