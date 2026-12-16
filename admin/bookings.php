<?php
require_once '../includes/dashboard-shell.php';
require_once '../includes/admin-links.php';
require_once '../includes/booking-workflows.php';

$admin = require_role('admin');
$error = '';
$notice = $_SESSION['admin_booking_notice'] ?? '';
unset($_SESSION['admin_booking_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
    $status = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : '';
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;
    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$bookingId || $bookingId < 1 || !in_array($status, ['approved', 'rejected', 'cancelled', 'completed'], true)) {
        $error = 'Select a valid booking action.';
    } else {
        try {
            update_booking_status(db(), $bookingId, $status, (int) $admin['id']);
            $_SESSION['admin_booking_notice'] = 'Booking status updated to ' . $status . '.';
            header('Location: bookings.php');
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Admin booking update error: ' . $e->getMessage());
            $error = 'The booking could not be updated. Please try again.';
        }
    }
}

$bookings = [];
$loadError = '';
try {
    $bookings = db()->query(
        'SELECT b.booking_id, b.status, b.start_date, b.end_date, b.total_amount, b.created_at,
                s.stall_code, v.business_name
           FROM bookings b
           JOIN stalls s ON s.stall_id = b.stall_id
           JOIN vendors v ON v.vendor_id = b.vendor_id
          ORDER BY b.created_at DESC'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Admin bookings load error: ' . $e->getMessage());
    $loadError = 'Bookings could not be loaded.';
}

function dashboard_content(): void
{
    global $bookings, $error, $notice, $loadError;
    ?>
    <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="badge badge-success" role="status"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="data-card">
        <div class="panel-header"><h3>All bookings</h3><span class="badge badge-info"><?= count($bookings) ?> records</span></div>
        <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Vendor</th><th>Stall</th><th>Dates</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        <?php if (!$bookings): ?><tr><td colspan="7">No bookings found.</td></tr>
        <?php else: foreach ($bookings as $booking): ?>
            <?php
            $actions = match ($booking['status']) {
                'pending' => ['approved' => 'Approve', 'rejected' => 'Reject', 'cancelled' => 'Cancel'],
                'approved' => ($booking['end_date'] < date('Y-m-d')
                    ? ['completed' => 'Mark completed', 'cancelled' => 'Cancel']
                    : ['cancelled' => 'Cancel']),
                default => [],
            };
            ?>
            <tr>
                <td><strong>BK-<?= str_pad((string) $booking['booking_id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                <td><?= htmlspecialchars($booking['business_name']) ?></td>
                <td><?= htmlspecialchars($booking['stall_code']) ?></td>
                <td><?= htmlspecialchars($booking['start_date'] . ' to ' . $booking['end_date']) ?></td>
                <td>₱<?= number_format((float) $booking['total_amount'], 2) ?></td>
                <td><?= htmlspecialchars(ucfirst($booking['status'])) ?></td>
                <td>
                    <?php if ($actions): ?>
                        <?php foreach ($actions as $status => $label): ?>
                            <form method="post" action="bookings.php" style="display:inline-block">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                                <button class="btn <?= $status === 'approved' || $status === 'completed' ? 'btn-primary' : 'btn-outline' ?>" type="submit" name="status" value="<?= htmlspecialchars($status) ?>"><?= htmlspecialchars($label) ?></button>
                            </form>
                        <?php endforeach; ?>
                    <?php else: ?>—<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
    <?php
}

dashboard_shell('Admin', 'Bookings', 'Booking Management', 'Review requests and update booking statuses.', admin_navigation_links());
