<?php
require_once '../includes/dashboard-shell.php';

function dashboard_content(): void
{
    $owner = require_role('owner');
    $stmt = db()->prepare(
        "SELECT b.booking_id, b.status, b.start_date, b.end_date, b.total_amount, s.stall_code, v.business_name
           FROM bookings b
           JOIN stalls s ON s.stall_id = b.stall_id
           JOIN stall_owners o ON o.owner_id = s.owner_id
           JOIN vendors v ON v.vendor_id = b.vendor_id
          WHERE o.user_id = ?
          ORDER BY b.created_at DESC"
    );
    $stmt->execute([(int) $owner['id']]);
    $bookings = $stmt->fetchAll();
    ?>
    <section class="data-card">
        <div class="panel-header"><h3>Booking requests</h3><span class="badge badge-info"><?= count($bookings) ?> records</span></div>
        <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Stall</th><th>Vendor</th><th>Dates</th><th>Total</th><th>Status</th></tr></thead><tbody>
        <?php if (!$bookings): ?>
            <tr><td colspan="6">No booking requests found.</td></tr>
        <?php else: foreach ($bookings as $booking): ?>
            <tr><td><strong>BK-<?= str_pad((string) $booking['booking_id'], 4, '0', STR_PAD_LEFT) ?></strong></td><td><?= htmlspecialchars($booking['stall_code']) ?></td><td><?= htmlspecialchars($booking['business_name']) ?></td><td><?= htmlspecialchars($booking['start_date'] . ' to ' . $booking['end_date']) ?></td><td>₱<?= number_format((float) $booking['total_amount'], 2) ?></td><td><span class="badge badge-info"><?= htmlspecialchars(ucfirst($booking['status'])) ?></span></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
<?php }
$links = [['Dashboard','layout-dashboard','dashboard.php'],['My Stalls','store','stalls.php'],['Booking Requests','calendar-days','bookings.php'],['Owner Profile','building-2','profile.php']];
dashboard_shell('Owner', 'Booking Requests', 'Booking Requests', 'Review rental activity for stalls you own.', $links);
