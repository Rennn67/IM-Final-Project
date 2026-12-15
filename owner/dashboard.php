<?php
require_once '../includes/dashboard-shell.php';

$user = require_role('owner');
$pdo = db();
$ownerIdStatement = $pdo->prepare('SELECT owner_id FROM stall_owners WHERE user_id = ?');
$ownerIdStatement->execute([(int) $user['id']]);
$ownerId = (int) $ownerIdStatement->fetchColumn();

$stallCount = 0;
$activeBookings = 0;
$pendingBookings = 0;
$stalls = [];
$bookings = [];

try {
    $stmt = $pdo->prepare(
        'SELECT s.stall_id, s.stall_code, s.location, s.size, s.status,
                t.type_name, t.daily_rate
           FROM stalls s
           JOIN stall_types t ON t.type_id = s.type_id
          WHERE s.owner_id = ?
          ORDER BY s.stall_code'
    );
    $stmt->execute([$ownerId]);
    $stalls = $stmt->fetchAll();
    $stallCount = count($stalls);

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM bookings b
         JOIN stalls s ON s.stall_id = b.stall_id
         WHERE s.owner_id = ? AND b.status = 'approved'"
    );
    $stmt->execute([$ownerId]);
    $activeBookings = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM bookings b
         JOIN stalls s ON s.stall_id = b.stall_id
         WHERE s.owner_id = ? AND b.status = 'pending'"
    );
    $stmt->execute([$ownerId]);
    $pendingBookings = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT b.booking_id, b.status, b.start_date, b.end_date, b.total_amount,
                s.stall_code, v.business_name
           FROM bookings b
           JOIN stalls s ON s.stall_id = b.stall_id
           JOIN vendors v ON v.vendor_id = b.vendor_id
          WHERE s.owner_id = ?
          ORDER BY b.created_at DESC
          LIMIT 5"
    );
    $stmt->execute([$ownerId]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Owner dashboard query error: ' . $e->getMessage());
}

function dashboard_content(): void
{
    global $stallCount, $activeBookings, $pendingBookings, $stalls, $bookings;
    ?>
    <section class="stats-grid">
        <article class="stat-card"><div class="stat-card-head"><span>My stalls</span><div class="stat-icon-box"><i data-lucide="store"></i></div></div><h2><?= $stallCount ?></h2><small>Stalls you own</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Active bookings</span><div class="stat-icon-box"><i data-lucide="calendar-check"></i></div></div><h2><?= $activeBookings ?></h2><small>Currently approved</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Pending requests</span><div class="stat-icon-box"><i data-lucide="clock-3"></i></div></div><h2><?= $pendingBookings ?></h2><small>Need review</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Available stalls</span><div class="stat-icon-box"><i data-lucide="circle-check"></i></div></div><h2><?= count(array_filter($stalls, static fn($stall) => $stall['status'] === 'active')) ?></h2><small>Ready for rent</small></article>
    </section>

    <section class="dashboard-grid">
        <article class="panel">
            <div class="panel-header"><h3>My stalls</h3><a href="stalls.php">View all</a></div>
            <div class="table-wrap"><table><thead><tr><th>Code</th><th>Location</th><th>Type</th><th>Rate</th><th>Status</th></tr></thead><tbody>
            <?php if (!$stalls): ?>
                <tr><td colspan="5">No stalls are currently assigned to your account.</td></tr>
            <?php else: foreach ($stalls as $stall): ?>
                <tr><td><strong><?= htmlspecialchars($stall['stall_code']) ?></strong></td><td><?= htmlspecialchars($stall['location'] ?? '-') ?></td><td><?= htmlspecialchars($stall['type_name']) ?></td><td>₱<?= number_format((float) $stall['daily_rate'], 2) ?></td><td><span class="badge <?= $stall['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars(ucfirst($stall['status'])) ?></span></td></tr>
            <?php endforeach; endif; ?>
            </tbody></table></div>
        </article>
        <article class="panel">
            <div class="panel-header"><h3>Recent booking requests</h3><a href="bookings.php">View all</a></div>
            <div class="table-wrap"><table><thead><tr><th>Stall</th><th>Vendor</th><th>Dates</th><th>Status</th></tr></thead><tbody>
            <?php if (!$bookings): ?>
                <tr><td colspan="4">No booking requests found.</td></tr>
            <?php else: foreach ($bookings as $booking): ?>
                <tr><td><strong><?= htmlspecialchars($booking['stall_code']) ?></strong></td><td><?= htmlspecialchars($booking['business_name']) ?></td><td><?= htmlspecialchars($booking['start_date'] . ' to ' . $booking['end_date']) ?></td><td><span class="badge badge-info"><?= htmlspecialchars(ucfirst($booking['status'])) ?></span></td></tr>
            <?php endforeach; endif; ?>
            </tbody></table></div>
        </article>
    </section>
<?php }

$links = [
    ['Dashboard', 'layout-dashboard', 'dashboard.php'],
    ['My Stalls', 'store', 'stalls.php'],
    ['Booking Requests', 'calendar-days', 'bookings.php'],
    ['Owner Profile', 'building-2', 'profile.php'],
];
dashboard_shell('Owner', 'Dashboard', 'Owner Dashboard', 'Manage your stalls and rental activity.', $links);
