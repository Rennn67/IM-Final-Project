<?php
require_once '../includes/dashboard-shell.php';

$user = require_role('vendor');
$monthValue = isset($_GET['month']) && is_string($_GET['month']) ? $_GET['month'] : '';
$monthStart = null;
if (preg_match('/^\d{4}-\d{2}$/D', $monthValue) === 1 && (int) substr($monthValue, 0, 4) >= 1000) {
    $parsedMonth = DateTimeImmutable::createFromFormat('!Y-m-d', $monthValue . '-01');
    if ($parsedMonth && $parsedMonth->format('Y-m') === $monthValue) {
        $monthStart = $parsedMonth;
    }
}
$monthStart = $monthStart ?? new DateTimeImmutable('first day of this month');
$monthEnd = $monthStart->modify('last day of this month');
$bookings = [];
$calendarError = '';

try {
    $stmt = db()->prepare(
        'SELECT b.booking_id, b.start_date, b.end_date, b.status, s.stall_code
           FROM bookings b
           JOIN vendors v ON v.vendor_id = b.vendor_id
           JOIN stalls s ON s.stall_id = b.stall_id
          WHERE v.user_id = ? AND b.start_date <= ? AND b.end_date >= ?
          ORDER BY b.start_date, b.booking_id'
    );
    $stmt->execute([
        (int) $user['id'],
        $monthEnd->format('Y-m-d'),
        $monthStart->format('Y-m-d'),
    ]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Vendor calendar query error: ' . $e->getMessage());
    $calendarError = 'Your bookings could not be loaded. Please try again later.';
}

$bookingsByDay = [];
foreach ($bookings as $booking) {
    $bookingStart = new DateTimeImmutable($booking['start_date']);
    $bookingEnd = new DateTimeImmutable($booking['end_date']);
    $day = $bookingStart < $monthStart ? $monthStart : $bookingStart;
    $lastDay = $bookingEnd > $monthEnd ? $monthEnd : $bookingEnd;

    for (; $day <= $lastDay; $day = $day->modify('+1 day')) {
        $bookingsByDay[$day->format('Y-m-d')][] = $booking;
    }
}

function dashboard_content(): void {
    global $monthStart, $monthEnd, $bookings, $bookingsByDay, $calendarError;
    $previousMonth = $monthStart->modify('-1 month')->format('Y-m');
    $nextMonth = $monthStart->modify('+1 month')->format('Y-m');
    $leadingDays = (int) $monthStart->format('N') - 1;
    $daysInMonth = (int) $monthEnd->format('j');
    $today = date('Y-m-d');
    $statusLabels = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
        'completed' => 'Completed',
    ];
?>
<?php if ($calendarError !== ''): ?>
    <div class="badge badge-danger" role="alert"><?= htmlspecialchars($calendarError) ?></div>
<?php endif; ?>

<section class="booking-calendar" aria-label="Booking calendar">
    <div class="booking-calendar-toolbar">
        <a class="btn btn-outline" href="calendar.php?month=<?= htmlspecialchars($previousMonth) ?>" aria-label="Previous month">‹</a>
        <h2><?= htmlspecialchars($monthStart->format('F Y')) ?></h2>
        <a class="btn btn-outline" href="calendar.php?month=<?= htmlspecialchars($nextMonth) ?>" aria-label="Next month">›</a>
    </div>

    <div class="booking-calendar-grid">
        <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday): ?>
            <div class="booking-calendar-weekday"><?= $weekday ?></div>
        <?php endforeach; ?>

        <?php for ($blank = 0; $blank < $leadingDays; $blank++): ?>
            <div class="booking-calendar-day booking-calendar-empty" aria-hidden="true"></div>
        <?php endfor; ?>

        <?php for ($dayNumber = 1; $dayNumber <= $daysInMonth; $dayNumber++): ?>
            <?php
            $date = $monthStart->setDate(
                (int) $monthStart->format('Y'),
                (int) $monthStart->format('m'),
                $dayNumber
            );
            $dateKey = $date->format('Y-m-d');
            $dayBookings = $bookingsByDay[$dateKey] ?? [];
            $dayClasses = ['booking-calendar-day'];
            if ($dateKey === $today) $dayClasses[] = 'booking-calendar-today';
            if ($dayBookings !== []) $dayClasses[] = 'booking-calendar-booked';
            ?>
            <article class="<?= implode(' ', $dayClasses) ?>"<?= $dayBookings !== [] ? ' aria-label="' . htmlspecialchars($date->format('F j, Y') . ', booked') . '"' : '' ?>>
                <span class="booking-calendar-date"><?= $dayNumber ?></span>
                <?php foreach ($dayBookings as $booking): ?>
                    <span class="booking-calendar-tag">
                        <?= htmlspecialchars($booking['stall_code']) ?> · <?= htmlspecialchars($statusLabels[$booking['status']] ?? ucfirst($booking['status'])) ?>
                    </span>
                <?php endforeach; ?>
            </article>
        <?php endfor; ?>
    </div>

    <div class="booking-calendar-legend">
        <span class="booking-calendar-legend-dot"></span>
        <span>Booked dates</span>
    </div>
</section>

<section class="booking-calendar-list">
    <h2>Bookings this month</h2>
    <?php if ($bookings === []): ?>
        <p>No bookings for this month.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Stall</th><th>Dates</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <?php
                        $start = new DateTimeImmutable($booking['start_date']);
                        $end = new DateTimeImmutable($booking['end_date']);
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($booking['stall_code']) ?></td>
                            <td><?= htmlspecialchars($start->format('M j, Y') . ' – ' . $end->format('M j, Y')) ?></td>
                            <td><?= htmlspecialchars($statusLabels[$booking['status']] ?? ucfirst($booking['status'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php }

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
dashboard_shell('Vendor', 'Calendar', 'Booking Calendar', 'See the dates covered by your stall bookings', $links);
