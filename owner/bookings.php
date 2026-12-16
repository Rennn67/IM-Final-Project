<?php
require_once '../includes/dashboard-shell.php';
require_once __DIR__ . '/includes/owner-helpers.php';

$user = require_role('owner');
$ownerId = owner_require_profile($user);
$error = '';
$notice = $_SESSION['owner_booking_notice'] ?? '';
unset($_SESSION['owner_booking_notice']);

$statuses = ['all', 'pending', 'approved', 'rejected', 'cancelled', 'completed'];
$selectedStatus = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : 'all';
if (!in_array($selectedStatus, $statuses, true)) {
    $selectedStatus = 'all';
}
$search = isset($_GET['q']) && is_string($_GET['q']) ? substr(trim($_GET['q']), 0, 100) : '';
$fromInput = isset($_GET['from']) && is_string($_GET['from']) ? $_GET['from'] : '';
$toInput = isset($_GET['to']) && is_string($_GET['to']) ? $_GET['to'] : '';
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$filterError = '';

$parseDate = static function (string $value): ?string {
    if ($value === '') {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (!$date || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        || $date->format('Y-m-d') !== $value) {
        return null;
    }
    return $value;
};
$fromDate = $parseDate($fromInput);
$toDate = $parseDate($toInput);
if (($fromInput !== '' && $fromDate === null) || ($toInput !== '' && $toDate === null)) {
    $filterError = 'Enter valid dates to apply the date range.';
}
if ($fromDate !== null && $toDate !== null && $fromDate > $toDate) {
    $filterError = 'The start of the date range must be on or before its end.';
    $fromDate = null;
    $toDate = null;
}

$queryFilters = ['status' => $selectedStatus];
if ($search !== '') {
    $queryFilters['q'] = $search;
}
if ($fromInput !== '') {
    $queryFilters['from'] = $fromInput;
}
if ($toInput !== '') {
    $queryFilters['to'] = $toInput;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
    $action = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : '';
    $rejectionReason = isset($_POST['rejection_reason']) && is_string($_POST['rejection_reason'])
        ? $_POST['rejection_reason']
        : null;
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;
    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$bookingId || $bookingId < 1 || !in_array($action, ['approved', 'rejected', 'cancelled', 'completed'], true)) {
        $error = 'Select a valid booking action.';
    } else {
        try {
            owner_update_booking_status(db(), $bookingId, $ownerId, (int) $user['id'], $action, $rejectionReason);
            $_SESSION['owner_booking_notice'] = 'The booking was ' . $action . '.';
            $redirectFilters = $queryFilters;
            $redirectFilters['page'] = $page;
            header('Location: bookings.php?' . http_build_query($redirectFilters));
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Owner booking update error: ' . $e->getMessage());
            $error = 'The booking could not be updated. Please try again.';
        }
    }
}

$bookings = [];
$statusCounts = array_fill_keys($statuses, 0);
$totalRows = 0;
$pageCount = 1;
$loadError = '';
$baseWhere = ['s.owner_id = ?'];
$baseParams = [$ownerId];
if ($search !== '') {
    $baseWhere[] = '(LOCATE(LOWER(?), LOWER(s.stall_code)) > 0 OR LOCATE(LOWER(?), LOWER(v.business_name)) > 0)';
    $baseParams[] = $search;
    $baseParams[] = $search;
}
if ($fromDate !== null) {
    $baseWhere[] = 'b.end_date >= ?';
    $baseParams[] = $fromDate;
}
if ($toDate !== null) {
    $baseWhere[] = 'b.start_date <= ?';
    $baseParams[] = $toDate;
}

try {
    $joins = ' FROM bookings b
               JOIN stalls s ON s.stall_id = b.stall_id
           JOIN vendors v ON v.vendor_id = b.vendor_id
           JOIN users u ON u.user_id = v.user_id ';
    $countStmt = db()->prepare(
        "SELECT COUNT(*) AS all_count,
                SUM(CASE WHEN b.status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN b.status = 'approved' THEN 1 ELSE 0 END) AS approved_count,
                SUM(CASE WHEN b.status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count,
                SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count,
                SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) AS completed_count
           {$joins}
          WHERE " . implode(' AND ', $baseWhere)
    );
    $countStmt->execute($baseParams);
    $counts = $countStmt->fetch();
    $statusCounts = [
        'all' => (int) ($counts['all_count'] ?? 0),
        'pending' => (int) ($counts['pending_count'] ?? 0),
        'approved' => (int) ($counts['approved_count'] ?? 0),
        'rejected' => (int) ($counts['rejected_count'] ?? 0),
        'cancelled' => (int) ($counts['cancelled_count'] ?? 0),
        'completed' => (int) ($counts['completed_count'] ?? 0),
    ];

    $where = $baseWhere;
    $params = $baseParams;
    if ($selectedStatus !== 'all') {
        $where[] = 'b.status = ?';
        $params[] = $selectedStatus;
    }
    $totalStmt = db()->prepare("SELECT COUNT(*) {$joins} WHERE " . implode(' AND ', $where));
    $totalStmt->execute($params);
    $totalRows = (int) $totalStmt->fetchColumn();
    $perPage = 15;
    $pageCount = max(1, (int) ceil($totalRows / $perPage));
    $page = min($page, $pageCount);
    $offset = ($page - 1) * $perPage;

    $listStmt = db()->prepare(
        "SELECT b.booking_id, b.status, b.start_date, b.end_date, b.total_amount,
                s.stall_code, s.location, v.business_name, v.contact_no, u.email,
                (SELECT GROUP_CONCAT(p.status ORDER BY p.created_at DESC SEPARATOR ', ')
                   FROM payments p
                  WHERE p.booking_id = b.booking_id) AS payment_statuses
           {$joins}
          WHERE " . implode(' AND ', $where) . '
          ORDER BY b.created_at DESC, b.booking_id DESC
          LIMIT ? OFFSET ?'
    );
    foreach ($params as $index => $value) {
        $listStmt->bindValue($index + 1, $value);
    }
    $listStmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
    $listStmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $bookings = $listStmt->fetchAll();
} catch (PDOException $e) {
    error_log('Owner bookings load error: ' . $e->getMessage());
    $loadError = 'Booking requests could not be loaded. Please try again later.';
}

function dashboard_content(): void
{
    global $bookings, $statusCounts, $selectedStatus, $search, $fromInput, $toInput;
    global $queryFilters, $page, $pageCount, $totalRows, $error, $notice, $filterError, $loadError;
    $tabLabels = [
        'all' => 'All',
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
        'completed' => 'Completed',
    ];
    ?>
    <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="badge badge-success" role="status"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php if ($filterError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($filterError) ?></div><?php endif; ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="data-card">
        <div class="panel-header"><h3>Booking requests</h3><span class="badge badge-info"><?= $totalRows ?> records</span></div>
        <nav aria-label="Booking status" style="display:flex;gap:10px;flex-wrap:wrap;padding:0 20px 16px">
            <?php foreach ($tabLabels as $value => $label): ?>
                <?php $tabQuery = $queryFilters; $tabQuery['status'] = $value; $tabQuery['page'] = 1; ?>
                <a class="btn <?= $selectedStatus === $value ? 'btn-primary' : 'btn-outline' ?>" href="bookings.php?<?= htmlspecialchars(http_build_query($tabQuery)) ?>"><?= htmlspecialchars($label) ?> (<?= $statusCounts[$value] ?>)</a>
            <?php endforeach; ?>
        </nav>
        <form method="get" action="bookings.php" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end;padding:0 20px 16px">
            <input type="hidden" name="status" value="<?= htmlspecialchars($selectedStatus) ?>">
            <div class="field"><label for="booking-search">Search stall or vendor</label><input id="booking-search" name="q" value="<?= htmlspecialchars($search) ?>" maxlength="100"></div>
            <div class="field"><label for="date-from">Date from</label><input id="date-from" type="date" name="from" value="<?= htmlspecialchars($fromInput) ?>"></div>
            <div class="field"><label for="date-to">Date to</label><input id="date-to" type="date" name="to" value="<?= htmlspecialchars($toInput) ?>"></div>
            <button class="btn btn-outline" type="submit">Apply filters</button>
        </form>
        <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Stall</th><th>Vendor</th><th>Dates</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        <?php if (!$bookings): ?>
            <tr><td colspan="7">No booking requests found.</td></tr>
        <?php else: foreach ($bookings as $booking): ?>
            <tr>
                <td><a href="booking-view.php?id=<?= (int) $booking['booking_id'] ?>"><strong>BK-<?= str_pad((string) $booking['booking_id'], 4, '0', STR_PAD_LEFT) ?></strong></a></td>
                <td><?= htmlspecialchars($booking['stall_code']) ?></td>
                <td><?= htmlspecialchars($booking['business_name']) ?></td>
                <td><?= htmlspecialchars($booking['start_date'] . ' to ' . $booking['end_date']) ?></td>
                <td>₱<?= number_format((float) $booking['total_amount'], 2) ?></td>
                <td><span class="badge <?= htmlspecialchars(owner_booking_status_class($booking['status'])) ?>"><?= htmlspecialchars(ucfirst($booking['status'])) ?></span></td>
                <td>
                    <button class="btn btn-outline" type="button" onclick="document.getElementById('booking-view-<?= (int) $booking['booking_id'] ?>').showModal()">View</button>
                    <dialog id="booking-view-<?= (int) $booking['booking_id'] ?>" aria-labelledby="booking-view-title-<?= (int) $booking['booking_id'] ?>" style="max-width:620px;width:calc(100% - 32px);border:0;border-radius:12px;padding:24px">
                        <div class="panel-header"><h3 id="booking-view-title-<?= (int) $booking['booking_id'] ?>">Booking BK-<?= str_pad((string) $booking['booking_id'], 4, '0', STR_PAD_LEFT) ?></h3></div>
                        <div class="activity-list">
                            <div class="activity-item"><div><strong>Stall</strong><small><?= htmlspecialchars($booking['stall_code']) ?><?= $booking['location'] ? ' · ' . htmlspecialchars($booking['location']) : '' ?></small></div></div>
                            <div class="activity-item"><div><strong>Vendor</strong><small><?= htmlspecialchars($booking['business_name']) ?></small></div></div>
                            <div class="activity-item"><div><strong>Vendor contact</strong><small><?= htmlspecialchars($booking['contact_no'] ?? 'Not provided') ?> · <?= htmlspecialchars($booking['email']) ?></small></div></div>
                            <div class="activity-item"><div><strong>Dates</strong><small><?= htmlspecialchars($booking['start_date'] . ' to ' . $booking['end_date']) ?></small></div></div>
                            <div class="activity-item"><div><strong>Total</strong><small>₱<?= number_format((float) $booking['total_amount'], 2) ?></small></div></div>
                            <div class="activity-item"><div><strong>Status</strong><small><?= htmlspecialchars(ucfirst($booking['status'])) ?></small></div></div>
                            <div class="activity-item"><div><strong>Payment status</strong><small><?= htmlspecialchars($booking['payment_statuses'] ?? 'No payments') ?></small></div></div>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px">
                            <a class="btn btn-outline" href="booking-view.php?id=<?= (int) $booking['booking_id'] ?>">Full details</a>
                            <form method="dialog"><button class="btn btn-primary" type="submit">Close</button></form>
                        </div>
                    </dialog>
                    <?php if ($booking['status'] === 'pending'): ?>
                        <?php $actionQuery = $queryFilters; $actionQuery['page'] = $page; ?>
                        <form method="post" action="bookings.php?<?= htmlspecialchars(http_build_query($actionQuery)) ?>">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                            <button class="btn btn-primary" name="status" value="approved" type="submit">Approve</button>
                        </form>
                        <form method="post" action="bookings.php?<?= htmlspecialchars(http_build_query($actionQuery)) ?>" style="display:grid;gap:6px;margin-top:8px;min-width:190px">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                            <label for="reason-<?= (int) $booking['booking_id'] ?>">Reason for rejection</label>
                            <textarea id="reason-<?= (int) $booking['booking_id'] ?>" name="rejection_reason" maxlength="500" required></textarea>
                            <button class="btn btn-outline" name="status" value="rejected" type="submit">Reject</button>
                        </form>
                    <?php elseif ($booking['status'] === 'approved' && $booking['start_date'] > date('Y-m-d')): ?>
                        <?php $actionQuery = $queryFilters; $actionQuery['page'] = $page; ?>
                        <form method="post" action="bookings.php?<?= htmlspecialchars(http_build_query($actionQuery)) ?>">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                            <button class="btn btn-outline" name="status" value="cancelled" type="submit">Cancel</button>
                        </form>
                    <?php elseif ($booking['status'] === 'approved' && $booking['end_date'] < date('Y-m-d')): ?>
                        <?php $actionQuery = $queryFilters; $actionQuery['page'] = $page; ?>
                        <form method="post" action="bookings.php?<?= htmlspecialchars(http_build_query($actionQuery)) ?>">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                            <button class="btn btn-outline" name="status" value="completed" type="submit">Mark completed</button>
                        </form>
                    <?php else: ?>—<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:16px 20px">
            <span>Page <?= $page ?> of <?= $pageCount ?> · <?= $totalRows ?> results</span>
            <div style="display:flex;gap:8px">
                <?php if ($page > 1): $previousQuery = $queryFilters; $previousQuery['page'] = $page - 1; ?>
                    <a class="btn btn-outline" href="bookings.php?<?= htmlspecialchars(http_build_query($previousQuery)) ?>">Previous</a>
                <?php endif; ?>
                <?php if ($page < $pageCount): $nextQuery = $queryFilters; $nextQuery['page'] = $page + 1; ?>
                    <a class="btn btn-outline" href="bookings.php?<?= htmlspecialchars(http_build_query($nextQuery)) ?>">Next</a>
                <?php endif; ?>
            </div>
        </div>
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
dashboard_shell('Owner', 'Booking Requests', 'Booking Requests', 'Review and decide on bookings for stalls you own.', $links);
