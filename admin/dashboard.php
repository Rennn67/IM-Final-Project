<?php
require_once '../includes/dashboard-shell.php';
require_once '../includes/admin-links.php';

$user = require_role('admin');
$pdo = db();
$metrics = [];
$recentBookings = [];
$loadError = '';

try {
    $metrics['vendors'] = (int) $pdo->query('SELECT COUNT(*) FROM vendors')->fetchColumn();
    $metrics['pending_vendors'] = (int) $pdo->query("SELECT COUNT(*) FROM vendors WHERE status = 'pending'")->fetchColumn();
    $metrics['active_stalls'] = (int) $pdo->query("SELECT COUNT(*) FROM stalls WHERE status = 'active'")->fetchColumn();
    $metrics['pending_bookings'] = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
    $metrics['pending_payments'] = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'pending'")->fetchColumn();
    $metrics['collected'] = (float) $pdo->query(
        "SELECT COALESCE(SUM(CASE WHEN status = 'paid' THEN amount WHEN status = 'refunded' THEN -amount ELSE 0 END), 0)
           FROM payments"
    )->fetchColumn();
    $recentBookings = $pdo->query(
        'SELECT b.booking_id, b.status, b.start_date, b.end_date, b.total_amount,
                s.stall_code, v.business_name
           FROM bookings b
           JOIN stalls s ON s.stall_id = b.stall_id
           JOIN vendors v ON v.vendor_id = b.vendor_id
          ORDER BY b.created_at DESC
          LIMIT 8'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Admin dashboard load error: ' . $e->getMessage());
    $loadError = 'Dashboard data could not be loaded. Please try again later.';
}

function dashboard_content(): void
{
    global $metrics, $recentBookings, $loadError;
    ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="stats-grid">
        <article class="stat-card"><div class="stat-card-head"><span>Vendors</span><div class="stat-icon-box"><i data-lucide="users"></i></div></div><h2><?= (int) ($metrics['vendors'] ?? 0) ?></h2><small><?= (int) ($metrics['pending_vendors'] ?? 0) ?> awaiting approval</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Active stalls</span><div class="stat-icon-box"><i data-lucide="store"></i></div></div><h2><?= (int) ($metrics['active_stalls'] ?? 0) ?></h2><small><a href="stalls.php">Manage inventory</a></small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Pending bookings</span><div class="stat-icon-box"><i data-lucide="calendar-clock"></i></div></div><h2><?= (int) ($metrics['pending_bookings'] ?? 0) ?></h2><small><a href="bookings.php">Review requests</a></small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Payments awaiting review</span><div class="stat-icon-box"><i data-lucide="wallet"></i></div></div><h2>₱<?= number_format((float) ($metrics['pending_payments'] ?? 0), 2) ?></h2><small>Collected: ₱<?= number_format((float) ($metrics['collected'] ?? 0), 2) ?></small></article>
    </section>
    <section class="data-card" style="margin-top:18px">
        <div class="panel-header"><h3>Recent bookings</h3><a href="bookings.php">Manage bookings</a></div>
        <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Vendor</th><th>Stall</th><th>Dates</th><th>Total</th><th>Status</th></tr></thead><tbody>
        <?php if (!$recentBookings): ?><tr><td colspan="6">No bookings found.</td></tr>
        <?php else: foreach ($recentBookings as $booking): ?>
            <tr><td><strong>BK-<?= str_pad((string) $booking['booking_id'], 4, '0', STR_PAD_LEFT) ?></strong></td><td><?= htmlspecialchars($booking['business_name']) ?></td><td><?= htmlspecialchars($booking['stall_code']) ?></td><td><?= htmlspecialchars($booking['start_date'] . ' to ' . $booking['end_date']) ?></td><td>₱<?= number_format((float) $booking['total_amount'], 2) ?></td><td><?= htmlspecialchars(ucfirst($booking['status'])) ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
    <?php
}

dashboard_shell('Admin', 'Dashboard', 'Admin Dashboard', 'Manage vendors, inventory, bookings, payments, and reports.', admin_navigation_links());
